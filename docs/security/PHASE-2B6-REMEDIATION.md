# Phase 2B.6 — Concurrency runner reliability remediation

Date: 18 November 2026 (Asia/Kuala_Lumpur). Branch: `feature/user-management-phase-2b`, Draft PR #4. Base: `12f64661a026eac4863d35bbc62a50f12be6beb1`.

## Decision and scope

**NO-MERGE / NO-DEPLOY** pending a focused independent review of these runner/CI changes and a valid disposition of the still-failing dependency gate. No dependency acceptance is granted here. Production incident recovery remains separate.

This change modifies test infrastructure, CI and this document only. Application services, authorization, migrations, CMS/public views, homepage, heroes, branding, styles, JavaScript sources and dependency lockfiles are unchanged. No production database, hosting, DNS or real email was used.

## Root causes and corrected evidence

1. **False zero exit:** standalone parents bootstrapped Laravel’s console kernel and then threw assertions outside an explicit process boundary. The installed global exception handler rendered the exception without selecting a failing CLI status. A temporary copy of the original staff parent, throwing immediately after bootstrap without connecting to a database, reproduced **exit 0**. This is a runner integration defect; no framework patch is appropriate.
2. **Incomplete staff run:** the raw logs for [old CI run 44217395655](https://github.com/afhamsyafii/gcwebsite/actions/runs/44217395655) contain only **13/27 staff passes**, then `No actual InnoDB lock wait observed`, with no completion footer. RBAC/account completed 6 and publishing 12: only **31/45** completed passes are supported by that CI run. Its green staff conclusion must not be cited as complete coverage. Earlier local pass evidence does not repair that CI claim.
3. **Wait observer:** on isolated MariaDB 11.4.13, four controlled direct-PDO trials primed an empty InnoDB metadata snapshot, held a real row lock and started a separate waiting transaction. Polling every 10 ms for 1.2 seconds failed to observe that wait in all four trials; after a 250 ms quiet interval the same still-blocked transaction was visible in all four. The measured failure concerns metadata refresh, not proof of an application authorization bypass. No deadlock, lock timeout, fixture collision or data-contamination explanation was established for this reproduction.

The observer now waits 250 ms between metadata queries and requires an actual `INNODB_LOCK_WAITS` / `INNODB_TRX` / `INNODB_LOCKS` match for the waiter connection and the isolated database’s `rbac_state` table. The first transaction is released **only after that positive observation**. Ten seconds without evidence fails the scenario; pipe barriers and assertion strength are preserved. Different engine/privilege/metadata behavior will fail rather than silently skip.

## Failure and completion contract

- All three parents and workers use one explicit `Throwable` boundary surrounding prerequisite checks, Laravel bootstrap and scenario execution. Unexpected termination has a shutdown guard; explicit successful exit requires every mandatory scenario to be passed and every child finished.
- Child exit codes are checked, pipe reads and completion are bounded, and tracked workers are terminated on failure. A 120-second default runner alarm (configurable 1–240 seconds) and CI job deadlines bound execution. Missing pcntl/proc_open/pdo_mysql or isolation prerequisites fail. Worker business denials remain expected only when the parent’s exact assertions agree.
- Safe diagnostics distinguish assertion, exception, child failure, timeout, database error, deadlock (1213) and lock timeout (1205). Arbitrary exception messages, SQL bindings, invitation credentials and signed links are not echoed. Expected audit-trigger failures must have SQLSTATE `45000`; an unrelated database failure is rethrown.
- Cleanup errors are appended after the original failure and force failure even if all scenarios passed. Cleanup cannot change a failed run to success. A process killed before finalization may leave a `running` ledger, which the independent verifier rejects.
- Atomic JSON ledgers record suite, run ID, commit, each fixed scenario ID, expected/executed/passed/failed/skipped counts, pending IDs and sanitized errors. They are persisted before work and after each begin/pass/skip. Initialization/cleanup errors can fail the suite without an individual scenario failure; the verifier checks both errors and counts.
- CI uses `set -euo pipefail` for logged runner pipelines, verifies complete exact-head/run ledgers in an `always()` step, and retains logs/JSON artifacts for 14 days even on failure. Missing/stale/partial/skipped reports fail. No mandatory failure is allowed to continue as success. The existing browser-process cleanup trap is not a test-result bypass.
- Every checkout in this workflow targets the PR head SHA (rather than GitHub’s synthetic merge SHA); the same SHA is included in reports and verified. PHP jobs run independently with fail-fast disabled. PHP/dependency jobs now have explicit ten-minute limits. This does not impose CPU/memory quotas or remove hosted-runner sudo privileges.
- The separate dependency-security job retains its failing full audit; functional success cannot satisfy it. No protection setting, severity threshold, ignore list or acceptance policy was changed.

## Local validation

| Check | Result |
|---|---|
| PHP 8.4.24 Laravel suite | 235 passed / 1,929 assertions |
| MariaDB staff | expected 27, executed 27, passed 27, failed 0, skipped 0 |
| MariaDB RBAC/account | expected 6, executed 6, passed 6, failed 0, skipped 0 |
| MariaDB publishing | expected 12, executed 12, passed 12, failed 0, skipped 0 |
| Independent ledger verification | All three complete local run IDs accepted |
| Negative controls | 29 passed, including actual post-bootstrap failure in temporary copies of all three parents |
| Queue admission regressions | SQLite and MariaDB: committed activation, single-use retry, queue rejection and recovery checks passed |
| Browser workflows | Nine synthetic groups, with fake mail and external requests blocked; desktop/mobile public hero retained |
| Production build / route and Blade caches | Passed |
| GitHub workflow semantic lint (actionlint) | Passed after correcting job-level report paths |
| Composer / vendored audits | Passed: no reported advisories |
| Full npm audit | **FAILED**: 13 High affected entries; GHSA-fc5q-39xc-vjpf remains visible |

MariaDB evidence uses **11.4.13-MariaDB-ubu2404 / REPEATABLE-READ / InnoDB**, real separate processes/connections/transactions and fresh isolated databases. The final local staff run observes 12 actual row-lock waits (seven reservation cases and five issuer cases). These results are not Oracle MySQL or production-host verification. Deadlock/timeout diagnostic negative controls use synthetic PDOException metadata, not a claim that every engine fault was induced.

Local commands ran before commit; their ledgers intentionally have no asserted final commit. Exact final-SHA PHP 8.2/8.3/8.4, MariaDB, negative-control, queue, browser and audit CI evidence must be read from the final PR #4 update and corresponding run/artifacts. A queued run or a green job label alone is insufficient evidence. CI is pending at the time this document is committed. The first candidate (`3e50bef`) was rejected before jobs started because job-level `env` does not support the `runner.temp` context. Report paths now use ignored checkout-relative storage directories, and actionlint passes; that rejected run provides no functional-test evidence.

## Mandatory scenario inventory

| Suite | Scenario | Final local result |
|---|---|---|
| staff | `invitation.accept` | PASSED |
| staff | `invitation.revoke` | PASSED |
| staff | `invitation.resend` | PASSED |
| staff | `invitation.issuer-revoke` | PASSED |
| staff | `invitation.issuer-suspend` | PASSED |
| staff | `invitation.roles` | PASSED |
| staff | `invitation.expire` | PASSED |
| staff | `invitation.create-user` | PASSED |
| staff | `invitation.duplicate-create` | PASSED |
| staff | `profile.suspension` | PASSED |
| staff | `root.competing-suspension` | PASSED |
| staff | `audit.acceptance` | PASSED |
| staff | `audit.suspension` | PASSED |
| staff | `reservation.verify-create` | PASSED |
| staff | `reservation.reclaim-verify` | PASSED |
| staff | `reservation.renew-cleanup` | PASSED |
| staff | `reservation.verify-cleanup` | PASSED |
| staff | `reservation.cleanup-renew` | PASSED |
| staff | `reservation.accept-verify` | PASSED |
| staff | `reservation.cleanup-invite` | PASSED |
| staff | `audit.reservation-expiry` | PASSED |
| staff | `issuer.create` | PASSED |
| staff | `issuer.resend` | PASSED |
| staff | `issuer.revoke-before` | PASSED |
| staff | `issuer.cleanup-before` | PASSED |
| staff | `issuer.revoke-after` | PASSED |
| staff | `audit.issuer-invitation` | PASSED |
| rbac | `root.competing-demotion` | PASSED |
| rbac | `account.target-promotion` | PASSED |
| rbac | `account.actor-revocation` | PASSED |
| rbac | `authentication.reset-login` | PASSED |
| rbac | `audit.rollback` | PASSED |
| rbac | `state.recovery-rollback` | PASSED |
| publishing | `pages.draft` | PASSED |
| publishing | `pages.conflict` | PASSED |
| publishing | `pages.partial` | PASSED |
| publishing | `pages.revoked` | PASSED |
| publishing | `pages.permissions` | PASSED |
| publishing | `pages.row` | PASSED |
| publishing | `insights.draft` | PASSED |
| publishing | `insights.conflict` | PASSED |
| publishing | `insights.partial` | PASSED |
| publishing | `insights.revoked` | PASSED |
| publishing | `insights.permissions` | PASSED |
| publishing | `insights.row` | PASSED |

## Negative controls

| Control | Verified process exit |
|---|---|
| `assertion` | 1 |
| `exception` | 1 |
| `error` | 1 |
| `cleanup-only` | 1 |
| `child` | 1 |
| `missing` | 1 |
| `partial` | 1 |
| `timeout` | 1 |
| `child-timeout` | 1 |
| `early-exit` | 1 |
| `skip` | 1 |
| `cleanup` | 1 |
| `deadlock` | 1 |
| `lock-timeout` | 1 |
| `success` | 0 |
| `prerequisite-staff` | 1 |
| `prerequisite-rbac` | 1 |
| `prerequisite-publishing` | 1 |
| `actual-parent-staff` | 1 |
| `actual-parent-rbac` | 1 |
| `actual-parent-publishing` | 1 |
| `verifier-success` | 0 |
| `verifier-missing-case` | 1 |
| `verifier-partial-count` | 1 |
| `verifier-stale-run` | 1 |
| `verifier-stale-commit` | 1 |
| `verifier-running` | 1 |
| `verifier-skipped` | 1 |
| `verifier-missing-report` | 1 |

Only the complete-success fixture and complete-ledger verifier return zero; all deliberate failure fixtures return nonzero. Dedicated fixtures and temporary copies provide this evidence without permanent failures in application tests. Original/secondary cleanup failure order and redaction are asserted.

## Dependency status — still unresolved, not accepted

Rechecked 18 November 2026: npm latest picomatch is **4.0.7**, which remains inside advisory range **<=4.0.7**. No compatible patched release was found. The audit’s suggested major downgrade is not established as safe remediation and was not applied. Package/lock files and the [pending risk proposal](PICOMATCH-RISK-ACCEPTANCE-PROPOSAL.md) are preserved.

Package-lock SHA-256: `91f072b9fa6dfb1bb00ad8acff41b1018c4cb7cd9b24f81e7ef15380f74174bf`. The proposal’s maximum seven-day window and earlier hard stop of **25 November 2026, 23:59 Asia/Kuala_Lumpur** remain unchanged; no owner acceptance has started a window. The new commit requires explicit reassessment even though the locked graph is unchanged. Hosted-worker OS privileges, actual CPU/memory quotas, production Node exposure and effective merge-exception authority remain unverified controls. Ten-minute CI limits improve bounded execution but do not resolve ReDoS or approve risk.

## Modified-file inventory

| File | Purpose |
|---|---|
| `.github/workflows/tests.yml` | Exact-head checkout, independent PHP jobs, negative controls, complete ledgers, pipefail, artifacts and bounded jobs |
| `tests/Integration/staff-concurrency.php` | Shared failure boundary, 27 tracked scenarios, observed row waits, guarded audit faults |
| `tests/Integration/rbac-concurrency.php` | Shared failure boundary, six tracked scenarios, guarded audit faults and rejection of unexpected login HTTP 500 |
| `tests/Integration/publishing-concurrency.php` | Shared failure boundary and 12 tracked scenarios |
| `tests/Support/ConcurrencyRunner.php` | Parent/worker ownership, deadlines, child failure/cleanup and safe ledger diagnostics |
| `tests/Support/ConcurrencyScenarios.php` | Fixed 27/6/12 mandatory scenario catalog |
| `tests/Support/MariaDbLockObserver.php` | Paced actual-row-wait metadata observer |
| `tests/Support/concurrency-control-fixture.php` | Isolated dedicated failure/success fixtures |
| `tests/Integration/concurrency-runner-controls.php` | 29 negative/positive controls and temporary actual-parent assertions |
| `tests/Integration/verify-concurrency-report.php` | Independent strict count/identity/run/SHA/completion gate |
| `docs/security/PHASE-2B6-REMEDIATION.md` | Root causes, corrected prior claim, evidence, inventory and remaining gates |

## Reproduction and operations

Use a fresh local `gc_rbac_*` database for each suite. Set `APP_ENV=testing`, `RBAC_CONCURRENCY_TEST=1`, `DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, the disposable database/port, synthetic credentials, fake mail and queue; migrate only that disposable database. Set `CONCURRENCY_REPORT_DIR`, unique `CONCURRENCY_RUN_ID` and the actual checked-out `CONCURRENCY_COMMIT_SHA`. Run the corresponding standalone script, then `verify-concurrency-report.php <suite> <27|6|12> <report> <run-id> <sha>` with shell pipefail. Prerequisite and existing-account safeguards are retained. Run `php tests/Integration/concurrency-runner-controls.php` separately.

Local evidence is retained outside Git at `/workspace/phase2b6-evidence/`: original-parent reproduction/log/exit, four-trial metadata diagnosis, final three logs/ledgers, negative-control output, engine inventory, Laravel/queue/browser/build/cache/audit results. Exact-head CI artifacts retain the runner logs/ledgers and per-PHP negative-control output. Do not commit synthetic database files, browser sessions, logs or generated builds.

No application migration, worker restart or production deployment is required for this test-only correction. Reverting this commit would reintroduce unreliable gates; do not rely on reverted green results as security evidence. Do not remove schema/data or accept dependency risk as a rollback operation.

## Remaining gates and requested focused review

1. Independently review the top-level/shutdown/child failure paths, timeout/cleanup behavior, metadata observer and complete-count CI verifier at the final SHA. Check every mandatory scenario in raw logs/JSON and all three PHP versions’ controls.
2. Resolve the dependency via a validated compatible patch, or obtain explicit authorized owner risk approval and establish that applicable policy permits its precise exception. Keep the audit accurately red; do not bypass protection or scans. Acceptance of a dependency never waives incomplete concurrency coverage.
3. Before deployment, perform isolated staging UAT for actual database/session drivers, queue/SMTP and audit failure behavior, invitation/recovery/role dominance/last-root/publishing paths, existing migrations/rollback, private applicant documents and CMS/public visual acceptance. Full external editors/CDNs, actual resource controls and production incident recovery are outside these synthetic browser checks.

**Recommendation: NO-MERGE / NO-DEPLOY. Request a focused independent re-review of the CI reliability corrections before changing that recommendation.**
