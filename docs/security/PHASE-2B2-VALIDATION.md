# Phase 2B.2 validation

> Phase 2B.4 update: [final remediation and validation](PHASE-2B4-REMEDIATION.md); [dependency proposal — pending owner approval](PICOMATCH-RISK-ACCEPTANCE-PROPOSAL.md). Historical findings/results below retain their original scope.
Baseline: ea87531, feature/user-management-phase-2b, Draft PR #4. 18 November 2026 (Malaysia). Synthetic accounts, local disposable databases and in-memory mail only. No production access, real mail, merge or deployment.

## Results

| Verification | Local result |
|---|---|
| Complete Laravel suite, PHP 8.4.24, SQLite | **227 passed / 1,886 assertions** (all 213 retained cases plus 14 new cases) |
| Staff engine suite | **21 passed**, including eight new reservation/audit cases |
| Retained RBAC/account engine suite | **6 passed** |
| Retained publishing engine suite | **12 passed** |
| Total real MariaDB scenarios | **39 passed** |
| Post-commit queue failure regression | Four scenario groups passed on **SQLite and MariaDB**, outside wrapping test transactions |
| Browser acceptance | Eight workflow groups passed, including all retained flows plus empty-role validation retry and ordinary-security desktop/mobile/cancellation |
| Composer locked audit | **0 advisories / 0 abandoned** reported |
| npm full audit | **FAIL: 15 High affected dependency entries**, one root advisory GHSA-fc5q-39xc-vjpf; no patched picomatch release available during validation |
| npm audit --omit=dev | **0 vulnerabilities** reported; not a claim of complete browser-bundle analysis |
| Vendored scan | **0 advisories** reported, TinyMCE 8.10.2 identified |
| Production Vite build | Passed |
| Route / Blade cache build and clear | Passed |
| Pint / git diff whitespace checks | Passed |

Engine: **MariaDB 11.4.13 / InnoDB / REPEATABLE-READ**, separate PHP worker processes/connections. Seven new race cases hold the first transaction and verify the second connection in `information_schema.INNODB_LOCK_WAITS` before releasing it. Observation polling does not determine mutation ordering; pipe barriers do. The eighth added engine case injects a real database audit failure. The 31 retained cases keep their existing barriers. These results do not prove all schedules/deadlock behavior, Oracle MySQL compatibility or Hostinger configuration.

## Original Medium reproductions

**M1:** request an unverified address, suspend its holder, advance five years, then provision a legitimate account or invitation. Provisioning now succeeds; only the expired pending request is cleared/audited, and the holder's current identity and suspension remain intact. Saving the original address or using the new cancellation action also clears a pending request and invalidates its old nonce. A valid signature with an expired database lease cannot confirm. Confirmation rechecks current uniqueness and never takes another current identity.

New engine races exercise verification before creation, reclamation before stale verification, renewal before cleanup, confirmation before cleanup, cleanup before stale renewal, invitation acceptance before stale verification, and cleanup before invitation creation. Renewed/confirmed requests survive cleanup; old requests cannot revive reclaimed addresses. Audit failure restores lease state and nonce.

**M2:** configure an actual DatabaseQueue to a deliberately missing synthetic queue table, then POST valid invitation acceptance through Laravel's HTTP kernel after a real transaction commit. Result: **HTTP 200**, active intended Viewer account, accepted invitation, exactly one acceptance audit and a sanitized mail.queue_failed record. Repeat: **HTTP 422**, still one account. Creation/resend, profile request, verification resend and suspension retain committed security outcomes while recording scheduling failure. A recovered queue processes encrypted notification payloads; a superseded delayed notification is skipped and never creates accounts.

## Browser and design evidence

Committed browser tooling adds server-side invalid-name submission after clearing all roles, checks that no role is reselected, fixes the field and confirms the clear persists. Ordinary security uses the existing application buttons/inputs/pagination, with computed padding and keyboard focus checked at desktop/mobile. Its stylesheet list does not add Bootstrap; mobile has no page overflow. Explicit cancellation retains the unchanged current identity and authenticated confirming session.

Retained workflows cover staff listing/search/pagination, creation and Viewer assignment, phone/photo/email ownership, suspension/reactivation and old-session denial, other-session logout, encrypted-queue fake inbox, resend/accept/revoke, activity, existing role-page navigation and public homepage/hero desktop/mobile smoke. External requests are blocked. No public homepage, hero, branding CSS or JavaScript source changes were made. Generated utility CSS changes as expected when Tailwind scans the new ordinary-security markup; this is not a claim of byte-identical bundles. Full CDN/editor/mail/production-data UAT remains a staging gate.

## CI and reproducibility

The existing PHP 8.2/8.3/8.4 matrix remains, now also running the real post-commit SQLite script. The MariaDB staff job runs the enlarged race suite plus that script against MariaDB. A separate dependency-security job runs all three audits, exits nonzero on any failure and prevents an upstream advisory from skipping the PHP matrix. No allowlist, ignore rule or audit severity relaxation was added.

Exact-head CI conclusions are recorded in Draft PR #4 after pushing the remediation commit. Local PHP 8.2/8.3 are not claimed executed. A red npm audit gate remains a known outstanding risk disposition even if every functional job passes.

Safe evidence artifacts are outside the checkout at `/workspace/phase2b2-evidence/`: laravel-tests.log, staff-concurrency.log, rbac-concurrency.log, publishing-concurrency.log, queue-sqlite.log, queue-mariadb.log, browser.log, ui screenshots, build.log, cache.log and JSON audits. CI retains browser artifacts. Scripts never print raw tokens, password hashes or credential URLs.

## Changed-file inventory relative to ea87531

- `.github/workflows/tests.yml`
- `app/Http/Controllers/Admin/InvitationController.php`
- `app/Http/Controllers/Admin/UserController.php`
- `app/Http/Controllers/Auth/AccountSecurityController.php`
- `app/Http/Requests/ProfileUpdateRequest.php`
- `app/Jobs/SendAccountMessage.php`
- `app/Models/User.php`
- `app/Services/EmailReservations.php`
- `app/Services/StaffInvitations.php`
- `app/Services/StaffLifecycle.php`
- `app/Services/StaffMail.php`
- `app/Services/UserAccounts.php`
- `database/migrations/2026_11_18_100000_bound_pending_email_reservations.php`
- `docs/security/PHASE-2B-VALIDATION.md`
- `docs/security/PHASE-2B.md`
- `docs/security/PHASE-2B2-REMEDIATION.md`
- `docs/security/PHASE-2B2-VALIDATION.md`
- `resources/views/admin/users/form.blade.php`
- `resources/views/profile/partials/security-ordinary.blade.php`
- `resources/views/profile/security.blade.php`
- `routes/console.php`
- `routes/web.php`
- `tests/Browser/staff-management.py`
- `tests/Feature/Security/StaffManagementTest.php`
- `tests/Integration/staff-concurrency.php`
- `tests/Integration/staff-mail-admission.php`

Migration/operations, remaining risk and the NO-MERGE / NO-DEPLOY recommendation are in [PHASE-2B2-REMEDIATION.md](PHASE-2B2-REMEDIATION.md). Obtain a focused independent re-review of the new commit.
