# Phase 2B.4 — Final remediation and dependency decision preparation

Baseline: c1be8d1, feature/user-management-phase-2b, Draft PR #4. Date: 18 November 2026 (Malaysia). Both Low findings in the Phase 2B.3 report are addressed. No production systems or real mail were used.

## Fix mapping

| Finding | Correction | Evidence |
|---|---|---|
| N1: immediately invalid issuer snapshot after own-lease reclamation | Preflight validates the original request epoch and permissions under the security mutex. Expired issuer reservations are cleared on that same locked actor instance; its locally rotated epoch is retained. Final issuer/permission checks reload against that known epoch after reclamation, before capturing the invitation snapshot. Creation/resend and related reviewed account provisioning/edit paths use this ordering. | Original reproduction now creates a valid snapshot and accepts immediately. HTTP/browser tests still revoke the old issuer session. Before-operation external revocation/cleanup is denied; genuine later revocation invalidates the new invitation. Six added MariaDB scenarios include observed waits and audit rollback. |
| N2: verification mail claims 60 minutes after delay | Verification messages receive the lease's authoritative expiry and display an absolute UTC timestamp, including seconds. Retries still sign only to that same deadline; expired/superseded jobs skip delivery. | Delayed delivery at +55 minutes leaves five minutes and no longer says 60. Retry tests retain the timestamp; expired URLs are rejected; superseded jobs send nothing. Browser fake inbox checks UTC expiry prose. |

## Authentication and transaction reasoning

The original request-bound authentication check still occurs before cleanup. The code does not fetch an arbitrary fresh auth_version and treat it as authorization. Under Rbac::mutate and account row locks, only the explicit local reservation cleanup advances the retained actor instance's epoch. A second current-actor/gate check validates that known version and delegation before writing. A different transaction's revocation/cleanup invalidates an older request; it is not adopted silently.

Cleanup continues rotating auth_version/remember tokens and invalidating broker tokens through existing hooks. Invitation creation/resend does not rebind the issuer's browser session to the new version: that session must sign in again after self-reclamation. The invitation itself remains valid unless a genuine subsequent security change invalidates it. All existing expiry, role snapshots, single-use/revoke checks, last-root and administrator/dominance boundaries remain.

Related account creation and authorized edits reclaim an actor's own expired lease before later role assignment checks, preventing the same stale actor instance from causing a failed provisioning action. Target identities and ownership verification are preserved. Audit rejection rolls back cleanup, epoch changes and the failed invitation together; after-commit scheduling remains unchanged and encrypted.

Verification wording never starts or extends a lease. The link's signature, stored expiry, current epoch and uniqueness remain the server-side authority. No credential URL/token is added to logs or UI. Existing two-argument StaffMessage calls remain compatible; the optional deadline is created at delivery from current state. A defensive fallback describes the account-security deadline without claiming a fresh full window.

## Validation

- Complete local Laravel suite: **235 tests / 1,929 assertions**, PHP 8.4.24, SQLite. Eight additional cases cover both findings and related provisioning/security failure paths.
- Actual MariaDB **11.4.13 / InnoDB / REPEATABLE-READ**: **27 staff + 6 retained RBAC/account + 12 retained publishing = 45 scenarios passed**. All 39 retained scenarios passed. Five new issuer races observe the second connection in INNODB_LOCK_WAITS before releasing the first; an additional real-engine audit fault checks rollback.
- Real post-commit DatabaseQueue failure scripts pass on SQLite and MariaDB. Successful activation still returns HTTP 200, repeat acceptance 422, with one account and atomic audit; scheduling failure never grants extra access. Recovered encrypted jobs and stale-job rejection remain covered.
- Nine browser workflow groups pass, including self-reclamation causing issuer reauthentication while the recipient can immediately activate. Existing invitation/verification/photo/session/role/history and public homepage/hero desktop/mobile checks remain passing. External requests blocked; no SMTP.
- Composer and vendored audits report no advisories. Full npm audit remains **failing: 13 High affected entries**, root advisory GHSA-fc5q-39xc-vjpf. Runtime-only audit reports zero; current module inventory has **6 chunks / 66 modules**, no picomatch/micromatch. No patched upstream release was available, no lockfile change or audit suppression was applied.
- Production asset build, route/Blade caching, Pint and whitespace checks passed. PHP 8.2/8.3/8.4 and exact-head engine/browser CI conclusions are recorded in Draft PR #4 after push; local 8.2/8.3 are not claimed executed.

Safe local evidence is outside Git at /workspace/phase2b4-evidence/: original-reproductions.json, laravel-tests.log, staff-concurrency.log, rbac-concurrency.log, publishing-concurrency.log, queue-sqlite.log, queue-mariadb.log, browser.log/ui, build/cache logs, audits and bundle-modules.json. CI also runs the committed regression scripts. SQLite results are not row-lock evidence; MariaDB results do not certify Oracle MySQL or Hostinger or prove every schedule/deadlock outcome.

## Dependency disposition

The formal [picomatch proposal](PICOMATCH-RISK-ACCEPTANCE-PROPOSAL.md) is **PENDING OWNER APPROVAL**, not an acceptance. It includes exact versions/chains/lock digest, reachability and browser evidence, safeguards, residual risk, proposed maximum seven days, hard stop 25 November 2026 (Malaysia), reassessment triggers and the required written owner decision. The full dependency-security gate remains red. No CI result, severity threshold or protection setting was manipulated.

## Operations and rollback

No new database migration or dependency install change is required in this phase. The existing Phase 2B.2 expiry migration remains required before serving this code. Restart long-lived workers on the matching release and retain queue encryption-key continuity. Existing queued staff jobs carry the same IDs/kind/version-hash fields; expiry wording is generated from current state when handled.

Rehearse the issuer self-reclamation/relogin/activation path and near-expiry verification in staging. Retain current identities and role data, audit history and expiry metadata. Prefer forward correction. A code rollback to c1be8d1 restores the two known Low defects; avoid the affected paths until a forward fix is ready. Do not roll back the existing expiry schema or disable RBAC. Earlier rollback targets may restore the original Medium findings and need the prior maintenance procedure.

Remaining operational limits include no durable delivery outbox, possible duplicate/reconciled mail, best-effort delivery failure recording if DB and logging both fail, SMTP work under the shared invitation mutex, media-orphan reconciliation and unverified actual-host/session/worker behavior. No production recovery is claimed.

## Required review and recommendations

Obtain one final focused independent re-review of the new commit: original-versus-locally-rotated actor epochs; creation/resend/provisioning authorization; before/after external revocation; atomic audit rollback; unchanged lease expiry versus email wording; encrypted queue behavior; and the pending dependency decision.

**MERGE: NO-MERGE pending that review and either a validated dependency fix or explicit owner risk approval plus an applicable reviewed merge-policy exception. DEPLOY: NO-DEPLOY pending those decisions, staging acceptance and separate incident recovery/deployment approval.** The assistant has not accepted the dependency risk.

Staging must verify the existing migration/rollback requirements, exact target engine/isolation/session driver, last-root/dominance/permission enforcement, session/remember/broker revocation, self-reclamation followed by valid activation, stale/revoked/expired invitations and verification links, queue/SMTP outages and audit faults, resource/timeout controls, responsive ordinary/admin workflows and unchanged homepage/heroes/branding. Keep Node dev servers off public/production interfaces and verify the proposal's operational controls before any owner decision.

## Modified-file inventory relative to c1be8d1

- `app/Jobs/SendAccountMessage.php`
- `app/Notifications/StaffMessage.php`
- `app/Services/EmailReservations.php`
- `app/Services/StaffInvitations.php`
- `app/Services/UserAccounts.php`
- `docs/security/PHASE-2B.md`
- `docs/security/PHASE-2B2-REMEDIATION.md`
- `docs/security/PHASE-2B2-VALIDATION.md`
- `docs/security/PHASE-2B4-REMEDIATION.md`
- `docs/security/PICOMATCH-RISK-ACCEPTANCE-PROPOSAL.md`
- `tests/Browser/staff-fixture.php`
- `tests/Browser/staff-inbox.php`
- `tests/Browser/staff-management.py`
- `tests/Feature/Security/StaffManagementTest.php`
- `tests/Integration/staff-concurrency.php`
