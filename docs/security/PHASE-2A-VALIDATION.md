# Phase 2A validation and changed-file inventory

> Historical Phase 2A record at `29804ac`: the independent review found security and workflow gaps. Current corrections, mutation APIs, state repair and release instructions are in [PHASE-2A1-REMEDIATION.md](PHASE-2A1-REMEDIATION.md). Do not use this historical validation as release approval.

## Local results

Run date: 2026-11-16. Base: `0299a1d88ed8fb0b6d0e75e59c4e8607aa43ec1b`. Local PHP: 8.4.24. Node: 24. Tests use isolated SQLite and synthetic users/documents. No production access.

| Check | Result |
| --- | --- |
| Complete Laravel suite (`php artisan test`) | **103 passed, 1,254 assertions** |
| New RBAC regression tests | **26 tests**; existing security, profile and recovery suites retained |
| Composer strict manifest validation | Passed |
| Composer actual platform requirements | Passed on PHP 8.4.24 |
| `composer audit --locked` | No advisories, no abandoned packages |
| `npm audit` | Zero vulnerabilities |
| `python scripts/audit-vendored-assets.py` | No advisories; TinyMCE 8.10.2; ECharts remains absent |
| `npm ci` and `npm run build` | Passed |
| `php artisan route:cache` / `route:clear` | Passed |
| `php artisan view:cache` / `view:clear` | Passed |
| Pint on changed/new first-party PHP | Passed |
| `git diff --check` | Passed |
| Chromium/Playwright, isolated local server | Passed: role creation, matrix desktop/mobile, user assignment, denied requests, stale-session revocation, subsequent login and audit UI; no page errors in the role workflow |

The existing `Tests` GitHub Actions workflow runs the complete suite, locked dependency audits, vendored audit and production build independently on **PHP 8.2, 8.3 and 8.4** for the draft PR. Exact-commit results are available in the PR checks and [workflow history](https://github.com/afhamsyafii/gcwebsite/actions/workflows/tests.yml). The initial implementation at `af948dc` passed all three matrix jobs in [run 43800219858](https://github.com/afhamsyafii/gcwebsite/actions/runs/43800219858). The final follow-up strengthens route discovery tests; inspect the latest PR head checks as well. Local PHP 8.2/8.3 execution is not claimed. All three jobs must pass before merge approval.

Evidence retained outside the checkout at `/workspace/security-rbac-evidence/`: test output, audits, build/cache/platform logs, browser script/output and screenshots. These files contain synthetic fixture identities only. Public frontend/hero templates, images, branding CSS and public JavaScript sources have no diff. The public `style-zpmZJUpu.css` and `main1-CEEQWu2w.js` build hashes remain unchanged; generated app/admin assets can change as their templates change. Builds are generated artifacts and are not committed.

## Changed-file inventory

- `app/Http/Controllers/Admin/AccessController.php`
- `app/Http/Controllers/Admin/DashboardController.php`
- `app/Http/Controllers/Admin/InsightController.php`
- `app/Http/Controllers/Admin/NotificationController.php`
- `app/Http/Controllers/Admin/PageController.php`
- `app/Http/Controllers/Admin/UserController.php`
- `app/Http/Controllers/Auth/AuthenticatedSessionController.php`
- `app/Http/Middleware/CmsPermission.php`
- `app/Http/Middleware/VerifyAuthVersion.php`
- `app/Http/Requests/ProfileUpdateRequest.php`
- `app/Models/Notification.php`
- `app/Models/Role.php`
- `app/Models/User.php`
- `app/Policies/UserPolicy.php`
- `app/Providers/AppServiceProvider.php`
- `app/Security/Rbac.php`
- `app/Services/RbacAdministration.php`
- `composer.json`
- `composer.lock`
- `config/permission.php`
- `config/rbac.php`
- `database/migrations/2026_11_16_000002_create_permission_tables.php`
- `database/migrations/2026_11_16_000003_create_rbac_foundation.php`
- `docs/security/PHASE-2A-RBAC.md`
- `docs/security/PHASE-2A-VALIDATION.md`
- `resources/views/admin/access/assignment.blade.php`
- `resources/views/admin/access/audit.blade.php`
- `resources/views/admin/access/role-form.blade.php`
- `resources/views/admin/access/roles.blade.php`
- `resources/views/admin/access/users.blade.php`
- `resources/views/admin/dashboard.blade.php`
- `resources/views/admin/notifications/index.blade.php`
- `resources/views/admin/users/index.blade.php`
- `resources/views/layouts/admin.blade.php`
- `routes/console.php`
- `routes/web.php`
- `tests/Feature/Security/RbacFoundationTest.php`

## Limits and release recommendation

Review [PHASE-2A-RBAC.md](PHASE-2A-RBAC.md) for the initial role matrix, threats, staging migration/cutover, rollback procedure, security assessment and Phase 2B work. Existing legacy administrators retain current access during transition until reviewed CLI enforcement; that is an explicit compatibility mode and must not be mistaken for a completed permission cutover.

**Merge:** suitable for independent review after all exact-commit CI jobs pass. No merge was performed. **Deployment:** NO-DEPLOY until the documented staging acceptance, database concurrency/rollback rehearsal, account review and separate incident-recovery gates are satisfied. Local SQLite and browser smoke tests cannot establish MySQL/MariaDB locking behavior, all production data layouts or Hostinger recovery.
