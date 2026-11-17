# Phase 2B — Staff User Management

Baseline: merged `main` at `7d6259a94dc81ccbaf026c1d025b387997ae960f` (PR #3). Feature branch: `feature/user-management-phase-2b`. This extends the existing Users, RBAC and audit modules. No production, Hostinger, DNS, production data or real mail transport was accessed. No merge or deployment is authorized by this report.

## Implemented workflows

| Area | Result |
| --- | --- |
| Staff dashboard/list | Existing `/admin/users` now has server-side search, role/status/verification filters, allowlisted sorting, bounded pagination, avatars, roles, status, last login and dates; a linked staff overview summarizes account/invitation counts. |
| Account administration | Create, edit, detailed profile, optional phone, validated photo replacement/removal, lifecycle controls and protected deletion. Existing JSON/AJAX create/edit/update contracts remain available with appropriate request headers. Normal forms use redirects and feedback. |
| RBAC integration | Uses the existing five roles, 66 permissions, role matrix, dominance policy and assignment service. Multiple role selections require current `roles.manage` authority and permission-subset checks. Super Admin remains reviewed CLI-only. No migration grants roles or changes legacy flags. |
| Invitations | Create, resend, revoke, filter and inspect Pending/Accepted/Expired/Revoked statuses. Existing accounts/reserved emails are rejected; no account exists before acceptance. Recipients set their own password. |
| Own account | Existing profile/password/recovery routes remain. Phone/photo controls, ownership-verified email changes, security/activity screen and password-confirmed logout of other sessions are added. Ordinary users cannot access staff administration. |
| Activity | Existing `security_audit_logs` records staff/profile/lifecycle/role/invitation/recovery actions and login telemetry. No parallel audit store. Staff history requires both user-view and audit-view permissions; self history exposes only the account's event names/times. |
| Mail | Branded invitation/reminder, activation, suspension, ownership verification and existing broker password recovery. Staff jobs are queued after commit, encrypted, retryable and use current state checks. Development example mail transport is `array`; no live email was sent. |
| UI | Existing Bootstrap administrator layout, roles/matrix screens and shared components; accessible labels, confirmations, empty/error/success/loading states, responsive tables/forms, pagination and safe avatar fallback. Ordinary own-profile pages retain their existing layout. |

## Schema and account state

The additive migration `2026_11_17_100000_extend_staff_management.php` adds nullable `phone`, `pending_email` (unique), `suspended_at` and `last_login_at` to `users`. It creates `staff_invitations` with a UUID, identity, issuer ID, hashed issuer security version, role/permission snapshot, token hash, expiry, acceptance/revocation/expiry timestamps, delivery metadata and resend count. No existing user, hash, role, assignment, nonce or CMS/document record is rewritten. Issuer/accepted IDs remain historical identifiers when accounts are deleted; acceptance requires a currently existing eligible issuer.

`is_active` stays the authoritative sign-in flag. `suspended_at` explains an inactive restriction; it is not a second authorization flag. Model saves reject active+suspended contradictions, and changes revoke the authentication nonce. Ordinary role assignment cannot silently clear suspension. Trusted CLI bootstrap explicitly clears suspension when reviewed recovery is intended.

```mermaid
stateDiagram-v2
    Active --> Inactive: authorized deactivation / revoke sessions
    Active --> Suspended: authorized suspension / revoke sessions
    Inactive --> Active: authorized reactivation
    Suspended --> Active: authorized reactivation clears suspension
```

Reactivation never adds roles or sets a new administrator latch. A legacy administrator entering this lifecycle is enrolled into role-managed enforcement to prevent broad legacy fallback from returning on reactivation. Existing role membership is retained and dominance is rechecked against current definitions. Self lifecycle changes are denied; last-root invariants and concurrent actor revalidation remain mandatory.

Invitation state is separate: **Pending Invitation is not a User access state**. A recorded expiry remains terminal even if the server clock moves backward; only reviewed resend clears it and replaces the token. Pending becomes Accepted only when its owner completes activation; it can expire or be revoked. Resending an unaccepted/unrevoked invitation rotates the token, reviews current role eligibility and restarts the 48-hour window; all previous links stop working. Accepted/revoked records are retained. A pending badge does not guarantee continuing eligibility after issuer/security/role changes: acceptance rechecks these, and a reviewed resend is required if they changed.

## Security and transaction contract

Account/profile/status operations retain `Rbac::mutate`, current actor/target reads, request-bound `auth_version`, policy dominance and required audits. Lifecycle changes and role assignment revoke old sessions, remember tokens and recovery tokens. Last-active-Super-Admin checks remain in the model and concurrency tests. Logout of other sessions checks the current password inside this boundary, rotates the server nonce and rebinds only the successfully confirmed session to that exact returned snapshot; it works independently of physical session storage.

An email change stores `pending_email` while keeping the current login/recovery address and its verification state. Other sessions are invalidated; the confirming self session is rebound to the returned snapshot. The new owner must follow an authenticated, expiring signed link scoped to the pending address and security version. Confirmation rechecks email reservations under the mutex, updates the address, verifies it and revokes superseded credentials. Password/role/security changes invalidate old verification links. Manually created unverified users can request verification of their current address without gaining roles or CMS access.

Invitation tokens have 256 bits of entropy, a 48-hour expiry and constant-time hash comparison. Only the SHA-256 token hash is stored on the invitation. Pending encrypted queue payloads necessarily carry the delivery secret; `ShouldBeEncrypted` prevents plaintext token persistence in queue/failed-job payloads, and a regression inspects the generated encrypted payload. Keep the Laravel encryption key available to legitimate queued workers; do not expose it or rotate it casually during delivery. No token is returned to administrators, rendered in their views or included in audit changes.

The private email link places the token in a URI fragment, which HTTP access logs/referrers do not receive. The acceptance form removes it from browser history and submits it only in the CSRF-protected POST body; same-tab replacement links refresh the in-memory token. Sensitive fields are excluded from validation flashing. POST acceptance is rate limited and requires the invited email plus token. Public role/privileged-field assignment is denied; public registration remains disabled. The generic unauthenticated form does not reveal the invited identity.

Under the shared security mutex and invitation row lock, acceptance rechecks pending/expiry/token/email, the issuer's active administrator status, issuer version, current creation/update/delegation rights, role existence/guard, exact permission snapshot and current delegation subset. Changed/deleted/elevated roles or changed issuer authority cannot silently grant access. Account creation, role assignment, acceptance and required audit records commit atomically. No existing account is overwritten or adopted.

Credential-bearing invitation, email-verification and recovery links use the configured application origin, never an HTTP Host header; production mail requires HTTPS. A warmed URL generator is isolated before canonical link creation. Staff mail transport failures never mark an invitation accepted. `last_sent_at` means acceptance by the configured transport, not mailbox delivery. Superseded/expired/revoked/accepted jobs are skipped. Failures use sanitized messages without credential URLs; synchronous development failures are recorded without undoing an already committed security operation. Logging mail transports (including logging failover children) are rejected for credential-bearing messages. Ordinary transient exceptions can be retried; sending is not exactly-once and a transport/audit failure may cause a duplicate message with the same single-use link. A failed enqueue can require an explicit resend; this is not a durable delivery outbox.

Avatar uploads retain the existing public profile-photo disk and safe random filenames, raster MIME/extension checks and 2 MB limit. Replacement verifies storage before changing references; old-file cleanup runs after commit and skips unsafe/external/referenced paths. Interrupted operations or cleanup failure can leave orphans requiring reconciliation. Applicant documents and their private storage/download protections are unchanged.

## Validation and compatibility

The companion [PHASE-2B-VALIDATION.md](PHASE-2B-VALIDATION.md) contains results, CI references and the complete file inventory. Local tests use synthetic users, SQLite and an explicitly isolated MariaDB 11.4.13/InnoDB/REPEATABLE-READ instance. SQLite ordering tests are not claimed as row-lock evidence. New concurrency workers use independent PHP processes and deterministic pipe barriers, never secrets in command arguments or logs. Browser acceptance uses an encrypted database queue and in-memory fake notification inbox, without SMTP.

Public homepage/hero/branding, frontend components, public asset sources, CSS/JavaScript sources and dependency locks have no source diff from the merged baseline. Desktop/mobile public header and hero computed styles and geometry match the archived baseline. Tailwind naturally regenerates CSS utility bundles when view content changes; unchanged generated hashes are not claimed for those bundles. Existing public JavaScript's built hash matches the baseline. Synthetic fixture screenshots omit production company logo files; they do not prove all deployed branding/media is present.

## Staging migration, operations and rollback

1. Preserve restricted backups and independently review this exact commit. Use a staging copy with synthetic or appropriately protected data and no live mail recipients. Validate the actual target engine/version/isolation and session driver; Oracle MySQL is not claimed tested here.
2. Stop writers/long-lived workers under maintenance. Install locked dependencies, apply additive migrations with `php artisan migrate --force`, then build assets. Do not run development seeders or bootstrap new privileged users automatically. Existing RBAC installation/identity-review/enforcement instructions remain in force.
3. Rebuild config/routes/views, reset permission caches as required by the existing RBAC procedure and restart all workers on the same release. Configure a non-logging mail transport and a persistent queue. Use a mail sandbox first. Do not copy development `array` mail settings to a release expected to deliver mail.
4. Run the scheduler for hourly `staff:expire-invitations` and daily `security:prune-auth-activity --days=90`. The prune command permits 7–3650 days and deletes only older login telemetry, retaining security mutation/invitation history. Restrict queue/failed-job/backups and avoid logging request bodies/credential-bearing recovery URLs in infrastructure. No hosting configuration was changed by this implementation.
5. Rehearse all seven CI checks and staged user/role/status/recovery/photo/invitation workflows. Test queue outages/retries, stale or expired links, concurrent accept/revoke/resend/suspension, issuer/role changes, audit rejection, old-session denial, current-session retention, same-tab resend, last-root competition, mobile navigation and preserved public pages. Measure the security mutex and SMTP lock duration under realistic volume, lock timeouts and deadlocks.
6. Prefer a forward fix. For application rollback, remain under maintenance, stop/drain or safely retire the new encrypted mail jobs before switching code, and retain the additive schema, user data, role assignments and audit history. Suspended accounts remain `is_active=false`, and pending email changes have not replaced the old address. Old code will not accept new invitation/verification routes. Outstanding invitations/jobs must be reviewed before re-enabling the feature. Migration `down()` refuses to discard populated staff fields or invitation history. Do not invoke RBAC enrollment rollback merely to revert this module.

**MERGE: NO-MERGE pending independent security and functionality review of the final head, including invitation/mailer/recovery concurrency and the new model guards. DEPLOY: NO-DEPLOY pending that review, staging acceptance and separate incident-recovery approval.** Passing local tests or CI does not establish Hostinger recovery or production readiness.
