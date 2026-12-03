# Gold-Cheers queue deployment profiles

Both profiles use Laravel's database queue on the same application database connection. The database queue table, failed UUID job store, application key and separate password-recovery lane are part of the existing release. The application only registers and validates CLI commands. A host Supervisor service or a cron-triggered Laravel Scheduler must start the processes.

| Profile | Suitability | Required host mechanism |
| --- | --- | --- |
| Supervisor, default | Preferred for production staging and supported VPS or managed Linux deployments after host acceptance. | Two independently supervised worker processes, automatically restarted. Keep the existing maintenance Scheduler trigger. |
| Scheduler, explicit opt-in | Experimental shared-hosting compatibility. Broad workloads and any specific Hostinger plan remain unverified. Use Supervisor for production until the scheduler workload and operating gates receive separate approval. | One persistent cron entry per minute on one nominated Linux host. The sub-minute Scheduler must run throughout the minute and launch background subprocesses. |

## Release dependency

The inherited Laravel 12.72.0 lock failed two newly published advisories during validation. The lockfile now selects 12.74.0, the lowest release on the existing major line that clears both advisories. The audit gate and all other packages are preserved. [Medium advisory](https://github.com/advisories/GHSA-cq3g-fj94-c8p3) · [High advisory](https://github.com/advisories/GHSA-8h64-cpq2-9h2g)

## Existing routing and worker bounds

| Delivery | Lane | Job timeout and attempts |
| --- | --- | --- |
| Staff invitation and resend | Configured `DB_QUEUE`, default `default` | 30 seconds, three attempts. PR #32's state and stale acknowledgement checks are retained. |
| Account security and email verification | Configured default | Worker fallback of 60 seconds, three attempts. |
| Contact enquiries and service quotations | Configured default | 60 seconds, one attempt. Existing receipt-backed uncertainty handling remains. |
| Custom Form delivery | Configured default | 60 seconds, one attempt. Its existing privacy transaction can hold the shared RBAC lock during the actual send. Exercise contention with recovery on staging. |
| Password recovery | Fixed `password-recovery` | 30 seconds, one attempt with timeout failure. Admissions expire after 120 seconds, cap at 250 jobs and are limited to eight requests per minute per IP. |

All these job payloads remain encrypted. A custom `DB_QUEUE` name changes the physical default lane. The `queues:work default` command follows that name. Use a simple distinct name and inventory old queue rows before renaming. An unrelated worker must never drain either lane via a combined comma-delimited queue argument.

The Supervisor profile uses `queue:work database` internally with `--sleep=1 --max-time=3600`. For the default lane it supplies `--tries=3 --timeout=60`. Recovery uses `--tries=1 --timeout=30`. Laravel uses an individual job's declared timeout and tries when provided. Set the database reservation timeout above the longest effective timeout. The example is 90 seconds.

Scheduler launches each lane in the background every 15 seconds. Each launch uses the same job deadlines and retry policy, exits when the queue is empty, and stops taking new work after 12 seconds or 16 jobs. In Laravel 12, max-time and max-jobs are checked between work cycles. A last job can run past the 12-second budget. An ordinary upper planning limit is roughly 72 seconds for default and 42 seconds for recovery, plus process startup, database reservation, signal-handler and framework shutdown time. PCNTL enforces the per-job deadline in Linux. Limit database/provider waits as part of host acceptance. The database reservation remains in force after an abrupt process death and guards subsequent attempts.

The two wrappers acquire separate nonblocking kernel file locks and hold their descriptors in the PHP processes running the actual workers. Laravel's `runInBackground()` lets both lanes start independently. An invocation with an already-running scheduled worker leaves that worker in place. A conflicting supervised invocation reports an error. A wrapper neither starts a detached worker of its own nor uses an expiring scheduler mutex. An expiring `withoutOverlapping()` lease could expire during an unbounded host stall. A scheduler parent ending or `schedule:interrupt` does not release the running PHP process's lock. The OS releases it when its descriptor closes or the process exits. Never delete or replace a lock file to recover work.

The lock design requires all start mechanisms to use the same persistent, private, local directory for this application, including across release symlinks. Use one nominated worker host for the templates in this repository. A shared cache does not make this local lock valid across a host cluster. Multi-host worker deployment or cron load balancing needs separate design and acceptance. Use a persistent Laravel cache with identical namespace and storage across CLI invocations for `schedule:interrupt`, `queue:restart` and existing rate limits. A process-local array cache and a nonpersistent failover cache are unsuitable for deployment.

## Recovery workload and monitoring

Even with no SMTP delay, the configured cap of 250 jobs is an abuse boundary. Sixteen jobs per 15-second launch allows at most 128 starts in 120 seconds under ideal continuous cadence and zero per-job work. SMTP latency and gaps reduce that number substantially. A once-per-minute worker would also consume a large part of the recovery lifetime before subsequent work begins.

The controlled local/CI rehearsal uses real Laravel Scheduler and database workers, one recovery request just before invocation, six just after initiation, one expired fixture, one-second synthetic mail delay and an independent 25-second default job. The assertions bound recovery start age below 35 seconds and completion below 40 seconds in that fixture. One local run observed a 0.64-second first start, a maximum start age of 18.89 seconds and a maximum completion age of 19.91 seconds. The evidence JSON records observed waits and completion ages, the expired request, a failed transport that retains the broker token, PCNTL timeout, and crash/reservation semantics. This is the verified test envelope, not an approved peak traffic limit. Start staging acceptance with small bursts of at most six requests and measured provider latency around one second. Rehearse queue outages, contention from Custom Form delivery, concurrent admissions, delayed SMTP and traffic representative of the expected peak. Use Supervisor if processing delay or expiry breaches the target.

Run these from the approved CLI account and keep their output private.

```bash
php artisan deploy:preflight
php artisan queues:health
```

Preflight reads platform requirements and database metadata, validates routing, thresholds, HTTPS in production, encryption key availability, non-logging mail and SMTP timeout, writable private storage, cache, migrations and the Vite build. An unmet requirement returns 1. WARN and UNVERIFIED rows are informational for exit status and still need disposition. Composer enforces the installed PHP platform check at bootstrap. Also record `composer check-platform-reqs --no-dev` on the built release before promotion. Health exits 0 for quiet aggregates, 2 for warnings and 1 for critical status or an unreadable store. Neither command processes jobs, mails users or reports worker liveness as established.

| Signal | Warning | Critical |
| --- | --- | --- |
| Recovery oldest eligible pending job | 60 seconds | 90 seconds, with expiry at 120 |
| Recovery queued total, including delayed and reserved | 200 | 250, where admission is unavailable |
| Default oldest eligible pending job | 5 minutes | 15 minutes |
| Failed rows and reservations older than retry-after | Investigate nonzero values and trends | Treat correlated delivery outage or saturation as an incident |

Health exposes disjoint pending, delayed and reserved counts, oldest eligible pending age, failed totals, reservations past retry-after and inferred expired pending recovery. It never reads or emits queue payloads or failed-job exception text. Old failures stay visible until the owner handles their retention. Independently monitor process liveness and successive scheduler invocations and test an approved synthetic end-to-end delivery on staging. An empty queue alone proves no worker is running or healthy.

## Deployment

**Windows development.** Build and run the web app with the locked dependencies. Configure a disposable local database and `MAIL_MAILER=array`; bootstrap the schema with forward migrations. Run automated queue tests as documented in the repo. For local manual development only, use `php artisan queue:work database --queue=default --once` or the corresponding recovery queue if the application uses the default DB queue name. Windows and `--once` do not provide the Linux worker timeout guarantees. Exercise the managed wrappers and Scheduler via a compatible non-root Linux development environment or WSL with local files. Do not use the manual development worker in a deployment.

**First release on a compatible host.** Choose the profile deliberately. Set `QUEUE_CONNECTION=database`, `QUEUE_WORKER_MODE=supervisor` by default, `DB_QUEUE_RETRY_AFTER=90`, `MAIL_SMTP_TIMEOUT=15` for SMTP, approved `APP_URL`, and an independent non-logging mail transport. Preserve the existing `APP_KEY` and permission boundaries. Use the application database for queue admission and UUID failures. Provision the shared local lock directory and private rotated logs outside the document root, owned by the non-root app user. Install Composer production dependencies, then build Vite with the lockfile and before compiling Blade. Run reviewed migrations on staging, cache configuration/routes/views, then run preflight. Use supported PHP 8.2–8.4 with lockfile platform extensions, GD, DOM/libxml, mbstring, ZIP, cURL, PDO driver, PCNTL and POSIX.

**VPS or managed Supervisor.** Review both templates in [deploy/supervisor](../../deploy/supervisor/) with the operator. Use the stable current release path, absolute PHP CLI, actual non-root application user, stable storage and private log paths. Let the operator install them and start both programs once. Autostart covers host restart and autorestart covers worker exits and lifetime limits. Send a graceful restart through the supervisor on each rollout, or use `php artisan queue:restart` with the shared cache and verify both PIDs actually rotate. The stop grace period should exceed the applicable timeout. Keep one Scheduler maintenance cron, which registers no queue workers in this mode.

**Compatible shared hosting.** After owner approval for a synthetic staging test only, set `QUEUE_WORKER_MODE=scheduler`, refresh config cache, and install one minute cron entry through the host. Replace placeholders and preserve exit output in a private file. Rotate the cron log and `storage/logs/queue-scheduler-*.log` using your approved service. Configure cron failure alerts and check health separately.

```cron
* * * * * cd /absolute/project/current && /absolute/php/cli artisan schedule:run >> /absolute/private/logs/scheduler.log 2>&1
```

For a dashboard with frequency fields, set every minute there and enter the command beginning with `cd`. Verify real cron resolution, background process support, wall-time and child-process limits, scheduling under deploy and reboot, filesystem lock identity, PHP CLI extensions and SMTP on the actual plan. There is no runtime declaration of Hostinger compatibility. Existing invitation expiry, email reservation expiry and bounded auth activity pruning stay registered once in both profiles.

## Updates, outages and cutback

1. In the deployment procedure, publish the compatible new source, vendor and assets together. Keep stable queue/cache endpoints, log locations, lock directory and application key. Refresh caches. Restart long-lived workers gracefully as part of the deployment so no manual worker command is required afterward.
2. Before switching profiles, schedule a maintenance window. Disable the old launcher first. For cron use `schedule:interrupt` to stop repeats from the old scheduler, then wait for its worker children to finish. For Supervisor, stop both programs gracefully and confirm both PIDs exited. If the old release directly called `queue:work`, explicitly stop those processes because they did not take the new lock. Keep the maintenance schedule in service after the switch. Change mode and config cache only after draining the old execution path, then enable the new mechanism and verify that only it consumes each lane. Never clear a worker lock as a shortcut.
3. On outage, check process state, log ownership, persistent cache and database reachability, scheduling and health queue ages. Restore the same supported launcher and keep queue records intact. An abandoned lock file is harmless once the kernel owner exits. On crash, the job reservation and attempts still govern when a row is eligible. Let the normal worker discard expired recovery work. An affected user can request a new link. Keep pending invitation ownership and authenticated session checks unchanged.
4. Investigate failed jobs with private, redacted aggregate evidence. Avoid replay of expired or superseded recovery jobs and any automatic retry of uncertain sends. Review known invitation or contact delivery state and provider evidence before using the existing authorized resend or reconciliation workflows. Leaving a failure record in place does not authorize disclosing its payload or provider diagnostics.
5. For cutback, suspend admission if rolling back to an incompatible recovery release. Stop both execution paths, verify lock owners have exited and retain database schema, queues, failed records and encryption keys. Drain or quarantine pending recovery under maintenance per the runbook. Restore a compatible source/vendor/asset set, keep storage containment and restart only the approved launcher. Historical schema rollback and automatic queue purges are outside this plan. [Recovery operations](../security/password-recovery-operations.md)

## Owner acceptance

- Verify the selected hosting plan's PHP CLI, canonical URL, queue platform, local lock storage, cache persistence and two automatically launched worker lanes. Rehearse rollout and profile switching on staging.
- Observe approved synthetic recovery and invitation deliveries with controlled latency, failed mail and shared RBAC contention. Review actual queue ages, maintenance timing, stale reservation handling and staged alerts without exposing account data.
- Confirm actual SMTP, storage containment, historical file reconciliation and OPS-01 backup/restore on owner-controlled staging. Production remains **NO-GO** until the Phase 4D gates pass.
