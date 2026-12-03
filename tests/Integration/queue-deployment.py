"""Exercise real Laravel scheduler and worker processes on disposable SQLite and array mail."""

import base64
import fcntl
import json
import os
from pathlib import Path
import signal
import sqlite3
import subprocess
import tempfile
import time

REPO = Path(__file__).resolve().parents[2]
ARTISAN = REPO / "tests/Support/queue-deployment-artisan.php"
RECOVERY = "password-recovery"
DEFAULT = "site-deliveries"


def wait_for(predicate, timeout, description):
    deadline = time.monotonic() + timeout
    while time.monotonic() < deadline:
        answer = predicate()
        if answer:
            return answer
        time.sleep(0.10)
    raise AssertionError(f"Timed out waiting for {description}")


def validate(root):
    for place in ("worker-locks", "storage/app/private", "storage/framework/cache/data",
                  "storage/framework/sessions", "storage/framework/views", "storage/logs"):
        (root / place).mkdir(parents=True, exist_ok=True)
    database = root / "site.sqlite"
    database.touch()
    trace = root / "events.jsonl"
    trace.touch()
    mail = root / "mail-mode"
    mail.write_text("delay")
    env = os.environ.copy()
    for key in ("DB_URL", "MAIL_URL", "DB_QUEUE_CONNECTION", "DB_CACHE_CONNECTION",
                "DB_CACHE_LOCK_CONNECTION", "DB_CACHE_LOCK_TABLE", "ASSET_URL"):
        env.pop(key, None)
    env.update(APP_ENV="testing", APP_DEBUG="false", APP_URL="http://127.0.0.1",
               APP_KEY="base64:" + base64.b64encode(os.urandom(32)).decode(),
               QUEUE_DEPLOY_FIXTURE=str(root), DB_CONNECTION="sqlite", DB_DATABASE=str(database),
               CACHE_STORE="database", QUEUE_CONNECTION="database", DB_QUEUE=DEFAULT,
               DB_QUEUE_RETRY_AFTER="90", QUEUE_FAILED_DRIVER="database-uuids", DB_QUEUE_TABLE="jobs",
               QUEUE_WORKER_MODE="scheduler", QUEUE_WORKER_LOCK_DIRECTORY=str(root / "worker-locks"),
               MAIL_MAILER="array", SESSION_DRIVER="array", LOG_CHANNEL="single", BCRYPT_ROUNDS="4",
               LARAVEL_STORAGE_PATH=str(root / "storage"), APP_CONFIG_CACHE=str(root / "config.php"),
               APP_SERVICES_CACHE=str(root / "services.php"), APP_PACKAGES_CACHE=str(root / "packages.php"))
    devnull = subprocess.DEVNULL
    sessions = []

    def run(*args, mode="scheduler", code=0, timeout=12):
        result = subprocess.run(["php", str(ARTISAN), *args], cwd=REPO,
                                env=env | {"QUEUE_WORKER_MODE": mode},
                                capture_output=True, text=True, timeout=timeout)
        assert result.returncode == code, f"{args[0]} returned {result.returncode}: {result.stdout[-350:]}"
        return result.stdout

    def start(*args, mode="scheduler"):
        process = subprocess.Popen(["php", str(ARTISAN), *args], cwd=REPO,
                                   env=env | {"QUEUE_WORKER_MODE": mode}, start_new_session=True,
                                   stdout=devnull, stderr=devnull)
        sessions.append(process)
        return process

    def events(phase, job=None):
        return [item for item in (json.loads(line) for line in trace.read_text().splitlines(keepends=True) if line.endswith("\n"))
                if item["phase"] == phase and (job is None or item["job"] == job)]

    def query(statement, bindings=()):
        with sqlite3.connect(database, timeout=2) as connection:
            return connection.execute(statement, bindings).fetchall()

    def idle(lane):
        path = root / "worker-locks" / f"gc-queue-{lane}.lock"
        if not path.exists():
            return False
        with path.open("rb") as handle:
            try:
                fcntl.flock(handle, fcntl.LOCK_EX | fcntl.LOCK_NB)
                return True
            except BlockingIOError:
                return False

    def recover(cohort):
        return json.loads(run("fixture:admit", cohort))

    def enqueue(kind):
        return int(run("fixture:enqueue", kind))

    def work(lane):
        return run("queues:work", lane, "--mode=scheduler")

    try:
        run("migrate", "--force")
        supervisor = json.loads(run("schedule:list", "--json", mode="supervisor"))
        scheduled = json.loads(run("schedule:list", "--json"))
        maintenance = ["staff:expire-invitations", "staff:expire-email-reservations", "security:prune-auth-activity --days=90"]
        assert len(supervisor) == 3 and len(scheduled) == 5
        assert all(sum(item["command"].endswith(command) for item in supervisor) == 1 for command in maintenance)
        assert all(sum(item["command"].endswith(command) for item in scheduled) == 1 for command in maintenance)
        for lane in ("default", RECOVERY):
            assert any(item["command"].endswith(f"queues:work {lane} --mode=scheduler") and item["repeat_seconds"] == 15
                       for item in scheduled)
        run("config:cache")
        cached = json.loads(run("schedule:list", "--json", mode="supervisor"))
        declarations = ("command", "expression", "repeat_seconds")
        assert [tuple(event[key] for key in declarations) for event in cached] == [
            tuple(event[key] for key in declarations) for event in scheduled
        ]
        run("queues:work", "default", "--mode=supervisor", mode="supervisor", code=2)
        run("config:clear")

        hold = enqueue("hold")
        invite = enqueue("invite")
        # Start a real cron-equivalent Scheduler with time for at least two repeats.
        # Use wall clock only for alignment, then wait for actual queue worker events.
        wait_for(lambda: int(time.time()) % 60 <= 14, 51, "a scheduler window")
        before = recover("before")[0]
        cron_invoked = time.time()
        cron = start("schedule:run")
        wait_for(lambda: events("start", hold) and events("complete", before), 10, "independent default and recovery dispatch")
        before_completed = events("complete", before)[0]["at"]
        work("default")
        run("queues:work", "default", "--mode=supervisor", mode="supervisor", code=1)
        assert len(events("start", hold)) == 1 and not events("start", invite)
        after = recover("after")
        expired = recover("expired")[0]
        wait_for(lambda: all(events("complete", job) for job in after) and events("complete", expired),
                 31, "recovery batch and expired request while default worker is congested")
        assert query("select count(*) from password_reset_tokens")[0][0] == 7
        wait_for(lambda: events("complete", invite), 35, "later default worker delivery")
        assert query("select count(*) from staff_invitations where last_sent_at is not null")[0][0] == 1
        assert events("start", before)[0]["at"] < events("complete", hold)[0]["at"]
        assert events("start", after[0])[0]["at"] < events("complete", hold)[0]["at"]
        run("schedule:interrupt")
        assert cron.wait(timeout=8) == 0
        wait_for(lambda: idle("default") and idle(RECOVERY), 8, "both scheduled wrappers to release their process locks")

        mail.write_text("fail")
        failure = recover("failed")[0]
        work(RECOVERY)
        assert events("failed", failure) and len(events("start", failure)) == 1
        assert query("select count(*) from password_reset_tokens")[0][0] == 8
        failed = query("select exception from failed_jobs where queue=?", (RECOVERY,))
        assert len(failed) == 1 and "Password recovery processing failed." in failed[0][0]
        assert "Synthetic private transport detail" not in failed[0][0]
        assert query("select count(*) from jobs")[0][0] == 0

        alarm_job = enqueue("timeout")
        alarm_start = time.monotonic()
        timed_out = start("queues:work", "default", "--mode=scheduler")
        assert timed_out.wait(timeout=8) != 0
        alarm_duration = time.monotonic() - alarm_start
        assert 1.6 < alarm_duration < 8 and events("timeout", alarm_job) and not events("complete", alarm_job)
        assert idle("default")

        crash_job = enqueue("crash")
        crashed = start("queues:work", "default", "--mode=scheduler")
        wait_for(lambda: events("start", crash_job), 6, "the reserved crash fixture")
        assert not idle("default")
        crashed.kill()
        assert crashed.wait(timeout=5) == -signal.SIGKILL and idle("default")
        assert query("select attempts from jobs where id=? and reserved_at is not null", (crash_job,)) == [(1,)]
        quick = enqueue("quick")
        restarted = start("queues:work", "default", "--mode=supervisor", mode="supervisor")
        wait_for(lambda: events("complete", quick), 6, "supervised replacement to drain independent work")
        run("queue:restart", mode="supervisor")
        assert restarted.wait(timeout=8) == 0 and idle("default")
        assert len(events("start", crash_job)) == 1 and query("select attempts from jobs where id=?", (crash_job,)) == [(1,)]

        # Advance the disposable reservation timestamp only after proving the live reservation survives restart.
        query("update jobs set reserved_at=? where id=?", (int(time.time()) - 91, crash_job))
        work("default")
        assert events("failed", crash_job) and not events("complete", crash_job)
        assert query("select count(*) from jobs")[0][0] == 0

        result = {
            "profile": "experimental scheduler",
            "interval_seconds": 15,
            "before_cron_start_delay_seconds": round(events("start", before)[0]["at"] - cron_invoked, 2),
            "first_recovery_completed_after_cron_seconds": round(before_completed - cron_invoked, 2),
            "job_start_ages_seconds": [round(events("start", job)[0]["at"] - events("start", job)[0]["created"], 2)
                                       for job in [before, *after]],
            "completion_since_admission_seconds": [round(events("complete", job)[0]["at"] - events("start", job)[0]["created"], 2)
                                                    for job in [before, *after]],
            "simulated_mail_seconds": 1,
            "default_congestion_seconds": 25,
            "expiry_skipped": 1,
            "smtp_failure_kept_token_without_retry": True,
            "pcntl_alarm_process_seconds": round(alarm_duration, 2),
            "crash_lock_released_and_reservation_retained": True,
            "graceful_profile_switch": True,
        }
        assert max(result["job_start_ages_seconds"]) < 35 and max(result["completion_since_admission_seconds"]) < 40
        return result
    finally:
        # Stop any fixture process groups on failure, including Laravel's background children.
        for process in sessions:
            try:
                os.killpg(process.pid, signal.SIGKILL)
            except ProcessLookupError:
                pass
            process.wait(timeout=5)


if __name__ == "__main__":
    with tempfile.TemporaryDirectory(prefix="gc-queue-profile-", dir="/tmp") as path:
        summary = validate(Path(path))
    print(json.dumps(summary, indent=2))
