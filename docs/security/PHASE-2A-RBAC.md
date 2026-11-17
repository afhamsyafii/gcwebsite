# Phase 2A: user management and RBAC foundation

> Historical Phase 2A record at `29804ac`: the independent review found security and workflow gaps. Current corrections, mutation APIs, state repair and release instructions are in [PHASE-2A1-REMEDIATION.md](PHASE-2A1-REMEDIATION.md). Do not use this historical validation as release approval.

## Scope and baseline assessment

Base: reviewed `main` at `0299a1d88ed8fb0b6d0e75e59c4e8607aa43ec1b`, including approved security remediation `68bc173`. Feature branch: `feature/user-management-rbac`. Repository remediation does not establish Hostinger incident recovery. No production database, infrastructure, DNS, credentials or hosting account was accessed.

Before implementation, reviewed authentication/recovery controllers, User model, nonce middleware, `is_admin` migration and CLI promotion, every CMS route, existing user CRUD, rich-text and document protections, and the prior independent review/remediation instructions. Existing CMS access was a binary `auth` + `can:admin` boundary; `auth_version` invalidated all session drivers after sensitive account changes. The main RBAC regression risks were a package Gate hook bypassing this boundary, legacy fallback overriding newly restricted roles, unauthorized higher-account password changes, stale permission/session caches, lost last-administrator access, and dashboard/notification data leaks across newly introduced roles.

Implementation uses **spatie/laravel-permission 6.25.0**, compatible with Laravel 12 and PHP 8.2–8.4. Package automatic Gate registration is disabled. Application Gates use known catalog permissions, fresh role-permission joins, and mandatory active-account + `is_admin` checks. Direct user permissions are deliberately unsupported by application Gates; permissions are assigned through roles. There is no universal Super Admin `Gate::before` bypass.

## Authorization and administration

- Every CMS endpoint retains authentication and the existing administrator latch, plus mapped module/action middleware. Unrecognized modules/actions fail closed. RBAC administration routes each require explicit dedicated Gates, and route coverage is tested.
- `rbac_managed=false` legacy administrators retain only existing CMS access while global enforcement is off. They receive no new RBAC/audit privileges. Ordinary accounts receive no roles or additional access automatically. Assigning any role through supported application/package APIs enrolls the account immediately; legacy fallback stops even before global enforcement.
- Active status, CMS access and roles are explicitly assigned by an authorized operator. Privileged fields are prohibited on ordinary user/profile/registration input. Public registration remains disabled. Web guard is fixed server-side.
- Role creation/editing requires both `roles.manage` and `permissions.manage`. Delegates cannot grant permissions they do not explicitly hold, change their own security role, or alter higher-privilege roles/accounts. Existing as well as requested privileges are checked. UserPolicy also protects inactive accounts with higher potential privileges against password/email takeover.
- Super Admin membership can only change through reviewed CLI bootstrap. Its identity and system-role names are protected. HTTP cannot assign Super Admin, edit its permission definition, or alter its role assignment. Assigned roles cannot be deleted; system roles cannot be deleted.
- A transactional singleton row lock serializes supported security mutations. After bootstrap, at least one active, CMS-enabled Super Admin must remain, including user deletion, profile deletion, deactivation and CLI revocation. This invariant is enforced at model/service boundaries; arbitrary raw SQL/relationship pivot writes remain trusted code and must not be introduced as application mutation paths.
- Role/permission assignments and changes rotate affected users' `auth_version` and remember token and invalidate recovery tokens. Nonce verification runs on subsequent requests for file, database and other supported session drivers; inactive users cannot log in. Permission checks do not depend on potentially stale package caches. Existing password-reset nonce protection remains intact.
- Existing admin theme now includes role listing/create/edit, grouped checkbox permission matrix, searchable/paginated user-role assignments, and read-only audit history. Permission-aware sidebar/header/dashboard prevent newly restricted users receiving applicant/contact identities or visitor IP addresses through shared components. Separate publish permissions protect page/insight publication.
- Audit records include actor ID, action, subject, before/after assignment or permission data, timestamp and request IP; CLI actors are null and should be correlated with trusted operator logs. No password hashes, session nonces, recovery tokens or remember tokens are stored. There are no HTTP audit mutation endpoints. Database administrators can still alter records; this is not an external immutable audit service.

## Initial role-permission matrix

`—` means denied. Multiple roles combine permissions, still subject to active status, CMS latch, account dominance policy and CLI-only Super Admin restrictions. Definitions are customizable except protected system identities; this table describes installation defaults. Re-running `rbac:install` does not reset reviewed customizations or assign accounts. `media` permissions reserve the module namespace; no new media endpoint is exposed by this phase.

| Module | Super Admin | Administrator | Editor | Author | Viewer |
| --- | --- | --- | --- | --- | --- |
| dashboard | view | view | view | view | view |
| analytics | view | view | — | — | — |
| users | view, create, update, delete | view, create, update, delete | — | — | — |
| roles | view, manage | — | — | — | — |
| permissions | manage | — | — | — | — |
| audit | view | — | — | — | — |
| pages | view, create, update, delete, publish | view, create, update, delete, publish | view, create, update, delete, publish | view, create | view |
| services | view, create, update, delete | view, create, update, delete | view, create, update, delete | — | view |
| products | view, create, update, delete | view, create, update, delete | view, create, update, delete | — | view |
| menus | view, create, update, delete | view, create, update, delete | view, create, update, delete | — | — |
| media | view, create, update, delete | view, create, update, delete | — | — | — |
| insights | view, create, update, delete, publish | view, create, update, delete, publish | view, create, update, delete, publish | view, create | view |
| careers | view, create, update, delete | view, create, update, delete | view, create, update, delete | — | — |
| applications | view, update, delete, download | view, update, delete, download | — | — | — |
| contacts | view, delete | view, delete | — | — | — |
| settings | view, update | view, update | — | — | — |
| partners | view, create, update, delete | view, create, update, delete | view, create, update, delete | — | — |
| clients | view, create, update, delete | view, create, update, delete | view, create, update, delete | — | — |
| institutions | view, create, update, delete | view, create, update, delete | view, create, update, delete | — | — |
| employees | view, create, update, delete | view, create, update, delete | view, create, update, delete | — | — |
| notifications | view, update | view, update | view, update | view | — |

Author can create drafts and read content but cannot edit arbitrary existing content: the current schema has no trustworthy author ownership relation. Ownership-scoped editing is Phase 2B. Administrator manages CMS/users but receives no role/permission/audit administration by default. Delegation requires an explicit reviewed custom role or Super Admin operation.

## Migration and staging cutover

These are operator instructions for a separately approved deployment; none were executed on production.

1. Inventory existing administrator identities, recovery ownership, session drivers, custom integrations and deployed code. Keep an approved release and restricted database/filesystem backups. Use a staging copy with sanitized data and no production credentials. Preserve incident evidence separately.
2. Enter a CMS maintenance/write-free window. Install locked dependencies/assets for the reviewed commit. Apply `php artisan migrate --force` before serving this code or restarting workers. The two additive migrations create package tables, role metadata/state/audit tables and default `is_active=true`, `rbac_managed=false` columns. They preserve existing `is_admin`, credentials, nonce, CMS data and document references. Do not run the development seeder.
3. Run `php artisan rbac:install`. This creates five default roles and 66 permission definitions without assigning any account. Inspect the matrix; installation is idempotent and does not overwrite existing role definitions.
4. Through trusted restricted CLI only, identify an existing reviewed account by numeric ID and run `php artisan rbac:super-admin <reviewed-user-id> --reviewed`. Verify identity AND recovery ownership first. The command creates no account, explicitly activates/enables/enrolls that account, invalidates its sessions/recovery tokens, and records bootstrap. Bootstrap a second independently controlled reviewed Super Admin for operational recovery. There is no first-user/email-domain shortcut and no HTTP bootstrap.
5. Log in again and use **User Roles** to assign each reviewed existing administrator an explicit role set, CMS access and active status. Assignments immediately require explicit permissions and invalidate sessions. Ordinary users stay unchanged unless explicitly reviewed and assigned. Verify that legacy administrators cannot access role/permission/audit administration.
6. Test each role before global cutover, including direct HTTP requests, applicant-document downloads, hidden dashboard data, publishing, password recovery and stolen-old-session simulation. Then run `php artisan rbac:enforce --reviewed`. All CMS accounts now require explicit permissions; unassigned legacy administrators fail closed. All CMS sessions are revoked. Inspect assignments before reopening traffic.
7. Clear permission/config/view caches, rebuild caches and restart long-lived workers using the reviewed release (`php artisan permission:cache-reset`, `php artisan optimize:clear`, then deployment-appropriate config/route/view caching). Test fresh logins again. Keep restricted CLI access available throughout acceptance.
8. To revoke Super Admin membership, run `php artisan rbac:super-admin <reviewed-user-id> --reviewed --revoke`. It also removes CMS access and revokes sessions/tokens; another active Super Admin must remain. Ordinary role assignments cannot bypass this protection. The old `security:admin` grant command refuses role-bearing accounts and refuses grants after global enforcement.

Applicant storage, document migration/cleanup commands and their journal remain as described in [REVIEW-REMEDIATION.md](REVIEW-REMEDIATION.md). This phase adds `applications.download` to private document authorization; it moves or deletes no existing documents.

### Rollback

Prefer a forward fix. Test rollback on staging with backups before release. Keep maintenance enabled and workers stopped during rollback; never serve an intermediate application/schema combination.

Before switching back to the approved pre-RBAC release, run the **new release's** `php artisan rbac:rollback --reviewed`. It transactionally clears enforcement/bootstrap state, demotes every RBAC-managed account (`is_admin=false`), clears its enrollment flag and revokes sessions/recovery tokens. It retains all users, roles, assignments, permissions, audit history and documents. Unmanaged legacy accounts retain their pre-existing latch. Inspect resulting administrator identities, switch to the known-safe previous release and explicitly restore only reviewed administrators via its trusted CLI process. Do not roll back to the original vulnerable release.

Retain the additive RBAC schema during code rollback. Migration `down()` refuses rollback while any account is managed or audit history exists. An unused, empty foundation schema can be reversed and re-applied in tests without changing legacy privileges; normal operational use intentionally makes destructive schema rollback unavailable. Do not delete audit records to force a migration rollback. A database restore is a separately reviewed recovery operation with its own post-backup data-loss implications.

Re-enabling RBAC after an operational rollback requires repeating identity review/bootstrap, explicit assignments and enforcement; retained role rows alone do not restore access. The demotion is intentional and avoids accidentally restoring broad privileges to restricted accounts.

## Validation and staging acceptance

Local verification uses PHP 8.4.24, isolated SQLite, synthetic users and private temporary document fixtures. No real production credentials were used. The regression suite covers existing security fixes as well as guest/ordinary/legacy/managed access, delegated escalation, inactive-account takeover, publishing, session revocation, last-root preservation, audit redaction, route completeness/fail-closed actions, CLI bootstrap, and migration/rollback safety.

Results and exact CI evidence are recorded in [PHASE-2A-VALIDATION.md](PHASE-2A-VALIDATION.md). Browser evidence is local to `/workspace/security-rbac-evidence/`: real login, role creation, desktop/mobile matrix, assignment, denied requests, cross-browser stale-session logout, subsequent login denial, and audit UI. Screenshots include `roles-list.png`, `permission-matrix-desktop.png`, `permission-matrix-mobile.png`, `user-roles.png` and `audit-log.png`.

Required staging acceptance before deployment approval:

- Review this diff and green PHP 8.2/8.3/8.4 CI for the exact PR SHA. Build/audits/route cache must pass using locked dependencies and intended production extensions.
- Rehearse migration, two-root bootstrap, phased assignment, global enforcement and code rollback against the intended MySQL/MariaDB version. Verify simultaneous last-root demotions serialize and one fails; local SQLite tests do not prove engine concurrency behavior. Measure locking/session-revocation cost with realistic account counts.
- Exercise every module with guests, ordinary users, legacy administrators, each default role, delegated custom roles and Super Admins. Verify publish/download separation, no cross-account privilege changes, inactive-login denial, permission removal while signed in, password reset and remembered-session invalidation with the actual staging session/cache drivers.
- Validate create/edit role matrix, no checked permissions/roles, validation errors, pagination/search, disabled/self/root controls and audit output on desktop/mobile and with keyboard navigation. Confirm duplicate-role/database errors remain generic under production debug settings.
- Compare homepage, hero sections, branding, public navigation and responsive layouts against the approved main release using representative CMS data. Public frontend/hero templates and branding CSS/assets were not edited in this branch; visual equivalence across all real content still needs staging UAT.
- Confirm prior private-document migration, storage handler rules, HTML/URL defenses and incident recovery release gates remain satisfied. Review integrations outside Git for new authorization failures. Hostinger compromise eradication and Google indexing recovery are separate workstreams.

## Security assessment and Phase 2B

The foundation maintains the original latch while adding fail-closed per-account permissions and a controlled global cutover. There is no automatic promotion of existing accounts. Merge is appropriate only after independent review and exact-commit CI pass; deployment is gated on the staging/incident acceptance above. This work does not certify production recovery.

Phase 2B remains: invitation/onboarding and verification workflows, MFA and recovery UX, ownership-scoped Author editing, full account lifecycle/soft deletion/history (legacy ordinary-account hard deletion remains), richer user filters/profile fields/last-login reporting, comprehensive authentication/content activity logging, retention/export/search and external tamper-resistant audit delivery, bulk-operation scaling and database concurrency/load testing. Permission definition creation is code-controlled through the module catalog; custom role names/descriptions/permission assignments are supported now. Do not add arbitrary permission definitions or direct pivot mutations without enforcement/tests.
