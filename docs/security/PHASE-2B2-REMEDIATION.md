# Phase 2B.2 — Review remediation

> Phase 2B.4 update: [final remediation and validation](PHASE-2B4-REMEDIATION.md); [dependency proposal — pending owner approval](PICOMATCH-RISK-ACCEPTANCE-PROPOSAL.md). Historical findings/results below retain their original scope.
Baseline: `ea87531fa653ffb7240d4a6beb9462e6e1ea013f`, Draft PR #4, branch `feature/user-management-phase-2b`. Date: 18 November 2026 (Malaysia). This phase addresses the four findings in the independent Phase 2B.1 report. It does not establish production incident recovery.

## Finding-to-fix mapping

| Review finding | Implementation | Regression evidence |
|---|---|---|
| M1: indefinite email reservations | One-hour `pending_email_expires_at` lease; signed confirmation cannot exceed it. Confirmation checks current lease, epoch and uniqueness under the security mutex. Expired/legacy reservations are cleared on demand before provisioning and by a scheduled command. Owner cancellation and authorized editing back to the current address clear the request and rotate credentials. | Five-year abandoned reservation permits staff creation/invitation even with a suspended holder. Current identities remain unchanged. Validly signed but expired requests fail. Renewal/cancellation/reclaim and audit rollback tests; seven new two-connection MariaDB races with observed lock waits. |
| M2: HTTP failure after committed activation | `StaffMail::schedule` registers an after-commit callback and explicitly dispatches inside a failure boundary. Queue exceptions cannot turn committed activation/status/email changes into HTTP failure. Failure records contain only subject IDs and notification kinds; invitation delivery failure updates recheck token/state. All staff-mail dispatch sites use this boundary. | Actual DatabaseQueue admission failure outside a wrapping test transaction: acceptance returns 200, one account and one acceptance audit persist, retry returns 422. Creation/resend/profile/verification resend/status survive failure; recovered encrypted queue and stale delayed job checks pass. SQLite and MariaDB. |
| L1: cleared roles restored on validation retry | Submitted `assign_roles` sentinel selects old role input or an explicit empty array; initial GET uses existing memberships. Old input never supplies authority. | Feature/browser checks clear all roles, provoke invalid-name validation, correct the name and confirm memberships/CMS access are removed. Service delegation/dominance remains authoritative. |
| L2: ordinary security page lacks styles | Ordinary accounts use existing Tailwind application components and pagination; administrators retain the Bootstrap theme. No CSS framework/dependency added. | Desktop/mobile screenshots, computed button padding, keyboard focus, no Bootstrap stylesheet in ordinary layout, no page overflow, cancellation workflow. Existing admin/public browser flows retained. |

## Reservation policy and invariants

A lease lasts one hour from an explicit email request or renewal, matching the maximum confirmation window. Resending an unexpired request does not extend its lease; a delayed worker skips an already expired request. Requesting/renewing an address rechecks all current account identities, pending leases and valid invitations. Renewal of the same address also rotates auth_version when expiry changes. Links include a hash of the current security epoch and cannot claim a subsequently reclaimed address.

`EmailReservations::expire` takes the existing security mutex, queries and locks the latest expired rows, then clears pending fields and records audit events in the same transaction. A renewed/confirmed reservation is never removed from a captured old snapshot. Expiration/cancellation retain the current email, verification status, password, account data and roles. They invalidate superseded sessions/remembered logins and broker tokens through the existing model hooks; users can sign in/recover using their unchanged current address. The successful self-cancellation session is rebound to its new epoch. An ordinary account can cancel only its own request; another account requires the existing dominating update policy.

Legacy pending requests have a NULL lease: they fail confirmation and are eligible for release. Users can explicitly request a fresh, unique lease. Current email identities are never made available merely because their account is inactive. Continuous intentional renewals by an authenticated account remain possible; this correction bounds abandoned requests, not all malicious authenticated reservation activity.

## Queue failure boundary

Security writes and required audits still commit atomically. The notification callback only runs after successful commit; it never compensates by deleting an activated user or reopening a consumed invitation. Explicit Bus dispatch avoids a PendingDispatch destructor throwing outside the catch boundary. Encrypted job contracts remain unchanged.

On admission failure, `mail.queue_failed` records a subject identifier and fixed kind. Pending invitation jobs also invoke the existing state/token-checked failure recorder. Exception text, SQL bindings, job objects and credential URLs are never logged. If the database cannot record delivery failure, sanitized logging is the fallback; if both stores fail, a durable failure receipt is not guaranteed. Neither secondary error reverses the committed outcome or causes an incorrect activation failure response.

Invitation/verification feedback describes requested/pending delivery, not confirmed mail delivery. `last_sent_at` continues to mean transport acceptance. Safe recovery is explicit invitation resend (rotates its token), verification resend after uniqueness/lease checks, or reviewed notification reconciliation. Accepted invitations remain consumed. A durable outbox was not introduced: at-least-once delivery, possible duplicates and operational reconciliation remain documented limitations.

## Migration, operations and rollback

1. Rehearse in isolated staging with synthetic identities and sandbox mail. Back up data and review the existing RBAC enforcement state. No account receives new privileges through this migration.
2. Under maintenance, stop writers/workers and apply `2026_11_18_100000_bound_pending_email_reservations.php` before new code serves requests. It adds one nullable indexed timestamp and does not overwrite current identities or assign roles. MySQL/MariaDB DDL interruption requires schema/journal inspection and a reviewed forward repair; no transactional-DDL claim is made.
3. Run `php artisan staff:expire-email-reservations` under the new release. This clears legacy/expired pending requests only, audits them and revokes their superseded sessions. It runs hourly alongside invitation expiry; on-demand reclamation prevents scheduler outages from making an expired address unavailable indefinitely.
4. Rebuild assets/config/routes/views, restart workers on matching code and retain encryption-key continuity for valid queued jobs. Monitor `mail.queue_failed`, `invitation.delivery_failed`, invitation delivery state and sanitized operational warnings. Do not log credential-bearing messages or request bodies. No live email was used during implementation.
5. Rehearse queue rejection/recovery, stale jobs/links, signup collisions, lease renewal versus cleanup/verification and authentication revocation on the actual staging session driver. Measure shared-mutex contention and SMTP/worker/DB timeout alignment.
6. Prefer forward fixes. This migration's down() deliberately refuses to drop expiry metadata. A code rollback must retain schema/history and stop/retire incompatible pending jobs. Rolling back to ea87531 restores M1/M2; keep affected operations under maintenance until a safe forward release is available. Do not claim the old code enforces leases, bulk-null current addresses, discard staff data or disable RBAC enforcement to roll back this module.

## Remaining risks and review gate

All four original findings have regression coverage. Independent focused re-review of the new commit is required, especially lease reclaim/renew/verify ordering, epoch rotation, post-commit failure recording and role validation retry.

Today's full npm audit reports **GHSA-fc5q-39xc-vjpf**, picomatch repeated-extglob ReDoS, as High (15 affected dependency entries from one root advisory). Locked picomatch versions are 2.3.2 and 4.0.7; the registry's latest release at validation was 4.0.7 and the advisory covers <=4.0.7. No compatible patched release was available. These are Vite/Tailwind/build/watch dependencies; no first-party picomatch/micromatch import was found in application resources or Vite configuration. `npm audit --omit=dev` reports zero, which alone is not proof about browser bundles. Do not run build/watch tooling with untrusted glob patterns or expose the development server. A patched-release update/retest or explicit reviewed risk disposition remains outstanding; no advisory was ignored or suppressed.

CI now runs dependency audits in a separate failing gate so all PHP matrix tests can execute even when an upstream advisory is unresolved. The audit job still exits nonzero on any scan failure. Composer and vendored scans remain separate evidence sources.

Unchanged operational limits include no durable mail outbox, SMTP I/O under the global invitation-delivery mutex, duplicate notification possibility, orphan-media reconciliation and privileged raw-SQL maintenance escape hatches. Oracle MySQL and Hostinger runtime behavior are not certified by MariaDB/SQLite tests.

**MERGE: NO-MERGE pending focused independent re-review and disposition of the unresolved npm advisory. DEPLOY: NO-DEPLOY pending that review, staging acceptance and separate production incident recovery.** No merge/deployment/production access is authorized by this work.
