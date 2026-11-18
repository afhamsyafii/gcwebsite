# Phase 2B validation and modified-file inventory

> Phase 2B.2 update: see [remediation and operations](PHASE-2B2-REMEDIATION.md) and [current validation](PHASE-2B2-VALIDATION.md). Original results below describe ea87531 and are historical; current reservation, queue and advisory behavior is documented in the update.
Baseline: merged main `7d6259a94dc81ccbaf026c1d025b387997ae960f`. Branch: `feature/user-management-phase-2b`. Local date: 17 November 2026 (Malaysia). No production access, real credentials or live email.

## Results

- Complete Laravel suite: **213 passed / 1,800 assertions**, PHP 8.4.24, isolated SQLite. Includes 50 new staff cases plus all 163 retained authentication/RBAC/publishing tests. The profile email-change expectation now correctly asserts pending ownership verification rather than immediate address replacement.
- Real MariaDB **11.4.13 / InnoDB / REPEATABLE-READ**: **13 new staff** scenarios, **6 retained RBAC/account** scenarios and **12 retained publishing** scenarios passed across separate processes/connections, including actual-engine audit-failure rollback. Concurrency barriers use pipes; secrets never travel in argv/stdout.
- New staff engine cases cover duplicate acceptance, revoke/resend/expiry, issuer epoch and suspension, role-definition changes, concurrent manual account creation, concurrent invitation creation, pending profile versus suspension, competing roots and acceptance/status audit rollback.
- Composer/npm/vendored audits reported no advisories. No dependency lock changes. Composer manifest/platform checks and production Vite build passed.
- Route/Blade caches, Pint and whitespace checks passed. Caches were cleared after local checks.
- Repeatable browser workflows cover pagination/search, staff creation/roles/details, suspension/reactivation, old-session denial, other-session logout, phone/photos/email ownership, encrypted-queue fake inbox, same-tab invitation replacement/acceptance, revocation, history, existing roles and desktop/mobile public smoke. External requests blocked; full SMTP/CDN/editor/data acceptance remains staging work.
- Public source files are unchanged. Header/hero computed styling and geometry match archived latest main at **1440×1000** and **390×844**. Generated utility CSS can change with view scanning; no claim of identical CSS bundle hashes. Public JavaScript's build hash matches baseline.
- CI retains PHP **8.2/8.3/8.4** and existing engine jobs, and adds MariaDB staff concurrency plus browser acceptance. Exact-commit results will be recorded in the Draft PR after push; local PHP 8.2/8.3 and Oracle MySQL are not claimed executed.

Raw logs, scans, in-memory-mail browser tooling and safe screenshots are outside the checkout at `/workspace/security-phase2b-evidence/`; committed browser tooling is under `tests/Browser`. Infrastructure and production incident recovery remain separate.

## Modified files relative to baseline

- `.env.example`
- `.github/workflows/tests.yml`
- `app/Http/Controllers/Admin/InvitationController.php`
- `app/Http/Controllers/Admin/ProfileController.php`
- `app/Http/Controllers/Admin/UserController.php`
- `app/Http/Controllers/Auth/AccountSecurityController.php`
- `app/Http/Controllers/Auth/AuthenticatedSessionController.php`
- `app/Http/Controllers/Auth/NewPasswordController.php`
- `app/Http/Controllers/Auth/PasswordController.php`
- `app/Http/Controllers/Auth/StaffInvitationController.php`
- `app/Http/Middleware/CmsPermission.php`
- `app/Http/Requests/Auth/LoginRequest.php`
- `app/Http/Requests/ProfileUpdateRequest.php`
- `app/Jobs/SendAccountMessage.php`
- `app/Jobs/SendStaffInvitation.php`
- `app/Models/StaffInvitation.php`
- `app/Models/User.php`
- `app/Notifications/StaffMessage.php`
- `app/Providers/AppServiceProvider.php`
- `app/Security/Rbac.php`
- `app/Services/AuthenticationActivity.php`
- `app/Services/RbacAdministration.php`
- `app/Services/StaffInvitations.php`
- `app/Services/StaffLifecycle.php`
- `app/Services/UserAccounts.php`
- `app/Support/SecureMail.php`
- `bootstrap/app.php`
- `database/migrations/2026_11_17_100000_extend_staff_management.php`
- `docs/security/PHASE-2B-VALIDATION.md`
- `docs/security/PHASE-2B.md`
- `resources/views/admin/profile/edit.blade.php`
- `resources/views/admin/profile/partials/update-profile-information-form.blade.php`
- `resources/views/admin/users/activity.blade.php`
- `resources/views/admin/users/dashboard.blade.php`
- `resources/views/admin/users/form.blade.php`
- `resources/views/admin/users/index.blade.php`
- `resources/views/admin/users/invitations.blade.php`
- `resources/views/admin/users/partials/feedback.blade.php`
- `resources/views/admin/users/partials/navigation.blade.php`
- `resources/views/admin/users/show.blade.php`
- `resources/views/auth/staff-invitation.blade.php`
- `resources/views/components/staff-avatar.blade.php`
- `resources/views/layouts/admin.blade.php`
- `resources/views/profile/security.blade.php`
- `routes/console.php`
- `routes/web.php`
- `tests/Browser/README.md`
- `tests/Browser/staff-fixture.php`
- `tests/Browser/staff-inbox.php`
- `tests/Browser/staff-management.py`
- `tests/Feature/ProfileTest.php`
- `tests/Feature/Security/StaffManagementTest.php`
- `tests/Integration/staff-concurrency.php`

## Assessment

[PHASE-2B.md](PHASE-2B.md) documents schema, lifecycle, invitation guarantees, RBAC integration, remaining delivery/media/engine limitations and staged migration/rollback. No automatic migration, production bootstrap, merge or deployment was performed.

**NO-MERGE pending independent final-head security/functionality review and green CI. NO-DEPLOY pending that review, staging acceptance and separate incident recovery.**
