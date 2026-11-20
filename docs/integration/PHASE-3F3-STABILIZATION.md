# Phase 3F.3 — Website integration and stabilization

## Baseline and scope

Branch `feature/website-integration-stabilization` starts at latest main `225014555dbc33344c53a69c9860815d23781085`, the merge of Careers PR #13. User Management/RBAC, Custom Pages, SEO, Forms, Knowledge/FAQs, Insights, Careers, Services/Products, Contacts, Notifications and menus are present. No unfinished historical branch is merged.

The [pre-edit defect inventory](PHASE-3F3-DEFECTS.md) records D1–D11 with baseline source evidence, reproduction, priority, impact and intended regressions. An isolated baseline reproduction produced two contacts and zero notifications from two SMTP-failed requests, a missing-service ErrorException, a non-null image-column creation failure, and a nonexistent service-deletion redirect. Browser testing additionally confirmed mobile setup depended on optional CDN initialization. These are repository/synthetic observations, not findings from production.

No major module, role, permission, marketing claim or visual theme is introduced. Homepage source and hero styling remain unchanged. Shared layout changes are limited to safe image fallback, corrected footer destination, accessible resilient mobile behavior and passing existing titles/breadcrumbs to the existing hero component. Supported existing image paths and menu records retain their values; no data rewrite occurs.

## Implemented corrections

| Inventory | Result |
| --- | --- |
| D1 | Contact and quotation acceptance, notification and durable receipt commit together. Email runs through Laravel's existing encrypted queue mechanism after commit. Queue/SMTP failure leaves accepted messages reviewable. Same-token retries retain one receipt/contact/notification, including after authorized deletion. Public failure responses do not expose SQL bindings or transport exceptions. |
| D2 | Quotation requires a persisted service and rechecks it under the protected mutation lock; missing/deleted services return 404. Existing subject history is preserved; new subject snapshots fit the original 255-character column. Receipt records service association without changing Contacts. Existing form gets labels, validation/old-input feedback and correct route arguments. |
| D3 | Read/read-all require a fresh current actor, authentication epoch, administrator gate, existing permissions and current underlying-module visibility inside `Rbac::mutate`. State change and audit are atomic. |
| D4 | Notification destinations must match their type and an existing local Contact/Application. Relative and approved legacy absolute origins normalize to local routes; external/mismatched/deleted destinations fall back to Notifications. Current-authorized contact deletion cancels delivery, preserves receipt tombstone, removes associated known links and audits atomically. |
| D5 | Service/Product uploads are validated/staged with generated names and verified hashes before database adoption. Failure, revoked sessions and audit rollback retain original references/bytes. Related writes reload current authorization/state and audit; stale versions return 409. Product versions include features so feature-only changes cannot silently overwrite one another. Retired public files are conservatively retained rather than deleted blindly. |
| D6 | Optional service images use compatible empty references in the existing non-null columns. Service edits retain slugs, and deletion uses the actual `services.index` route. Service deletion retains quotation history via nullable receipt association. |
| D7 | Contact email/telephone actions use validated saved values; invalid legacy values display as text. Footer logo targets `/`. Existing safe menu URL getters remain unchanged. |
| D8 | Optional GLightbox/Swiper absence no longer aborts navigation setup. Dropdown no longer dereferences a missing icon. Open/close labels, expanded/hidden/inert state, Escape, Space activation and focus restoration preserve existing presentation. |
| D9 | Public Services/Software and shared brand images use contained existing local image paths with bundled fallback. Unsafe/missing paths and symlinks are rejected. Product URL sanitization remains authoritative; unavailable pricing destinations are disabled, and external links receive noopener/noreferrer. Existing descriptions/features/pricing remain unchanged. |
| D10 | Unused Contact smtpjs/SweetAlert scripts removed. Native forms retain submit/retry feedback. Contact actions gain permission-aware deletion, labels, server pagination and feedback, retaining the existing current-page table filtering; read-only notification users can follow safe destinations without changing state. |
| D11 | Shared Page Layout passes existing title/links to Breadcrumb and uses the existing content catalog when callers omit title. The Insights listing explicitly labels its shared heading “Insights” so its existing “Insights & Company News” content headline remains unique. No hero CSS, image, overlay or layout redesign. |

The small Product change addresses the same confirmed image data-loss path; it does not redesign Product Management, pricing or features. No new permissions are installed or granted. Existing Contact records, quote subject history, applicant files, statuses, publications, users and role assignments are untouched.

## Contact acceptance, retry and privacy contract

The native Contact/quote forms retain CSRF and existing five-per-minute throttles. Server validation bounds all text, disallows files/unexpected fields, and derives quote subject/service from the persisted service. A one-hour encrypted token binds nonce, form scope and session CSRF identity. Its keyed digest is the receipt primary key. Reloading a form creates a new intended submission; exact-token replay remains idempotent for the token lifetime, even after another GET or deletion. This is request idempotency, not identity deduplication across sessions/devices or intentional fresh forms.

The existing Contacts table holds the accepted message. Notifications and mail contain generic review text and a protected admin link, without visitor name/email/phone/subject/message. The encrypted queue job carries only an opaque receipt UUID. No Reply-To or headers are derived from visitor input. Email still goes to the existing corporate admin mailbox, using configured Laravel sender/transport; authorized staff reply through the private Contact screen. Legacy email templates/unrouted scaffold mail classes are not activated.

Email is advisory, separate from acceptance: visitors see “received” and that staff can review the message even if mail is delayed. Actual acceptance failure returns 503 with safe editable fields retained. Receipt and notification failure rolls back the Contact. Operational errors do not attach original database/transport exceptions or log contact contents. Existing authorized legacy records/notifications may already contain PII; this phase neither exports them nor performs destructive cleanup. Configure access/request/error logging to avoid request bodies and PII search terms before staging acceptance.

### Delivery state and recovery

`contact_receipts.mail_status` follows `pending → sending → sent`. A durable sending claim commits before transport; redelivered jobs do not send again. A transport/acknowledgement failure becomes `uncertain`, or remains `sending` after process loss. Neither state automatically retries, because SMTP cannot guarantee exactly-once delivery. A failure before claiming leaves `pending` and increments `dispatch_failures`. Deletion marks `cancelled` and nulls the contact association; pending work cannot deliver deleted content.

SMTP happens outside the shared RBAC/database lock. Deletion just after a claim can race with sending one generic, PII-free pointer to a now-deleted Contact; authorization still guards that destination. No contact contents are carried into transport. This deliberate boundary avoids holding global security locks during a potentially slow network call.

Use the existing database queue/worker infrastructure. Verify its connection, encryption key, retry-after, worker timeout, bounded SMTP timeout and supervisor/restart policy in staging. With `QUEUE_CONNECTION=sync`, execution can still block on mail, but failures remain independent of acceptance; a maintained asynchronous worker is the intended release configuration. Log transports and log-containing fallback transports are rejected by the existing SecureMail guard. Do not select SMTP or run delivery against real recipients during tests.

Trusted CLI recovery:

- `php artisan contacts:mail-retry` is a bounded dry-run inventory (up to 100 pending/sending/uncertain receipts), showing UUID/type/state without visitor PII.
- `php artisan contacts:mail-retry --apply` dispatches only currently pending receipts; accepted Contacts are not recreated. Existing queued duplicates are harmless because jobs claim current state.
- For ambiguous delivery, **stop/drain workers and reconcile provider delivery first**. If a new send is actually required, target one UUID with `contacts:mail-retry UUID --apply --confirm-uncertain`. No bulk override of uncertain states is supported. A deliberate retry may duplicate email when provider outcome cannot be established; it never duplicates the accepted Contact.
- Inspect updated delivery states/dispatch failure counts and queue health afterward. Do not reset delivery state with unreviewed SQL or repeatedly retry ambiguous sends. No scheduled retry/automatic purge is installed here.

## Migration and compatibility

One additive migration creates `contact_receipts`: digest primary key, opaque unique UUID, nullable unique Contact FK, nullable Service FK, kind, mail state, dispatch failure counter and timestamps. It contains no copied message or contact identity. The table is needed for concurrent/restarted request deduplication, delivery claims, deletion tombstones and recoverable queue-admission failure. Existing FormDelivery cannot be reused without breaking its separate form-submission FK/security contracts.

No existing column/table/status/permission is altered or backfilled. Legacy Contacts work without a receipt. Legacy quote text is retained; no speculative service backfill is attempted. Service media columns remain non-null and new missing images use empty references. The receipt migration refuses an existing conflicting table and refuses populated rollback. Test actual MariaDB/MySQL schema/engine, FK types, SQL mode, migration history and available disk space before applying.

Service/Product edit/delete forms now require a `_version` field. Git-tracked forms are updated; deployment-only clients or stale tabs must reload/adapt. Service slug is shown read-only; intentional URL changes/redirect administration are separate work. Private documents and other modules' mutation protocols remain unchanged.

## Public media retention and scope limits

Replacement validates JPEG/PNG/GIF, matching actual MIME/extension, 2 MiB, maximum 6,000 pixels per side and 20 million pixels. Only existing trusted upload folders receive generated filenames. Write/hash checks precede adoption; failed preparation/adoption attempts to remove only new unreferenced bytes. Original or shared old public images are retained on update/deletion. Interruption/cleanup failure may leave unreferenced new files: inventory them against live references and backups in a separate reviewed maintenance task. This phase deliberately provides no automatic public-media garbage collector or unreviewed data cleanup. Monitor capacity.

Public rendering permits local contained existing PNG/JPEG/GIF/WebP/AVIF/ICO references. It rejects traversal, schemes, query/fragment components, symlinks and missing files. Existing SVG/external image references are not silently treated as trusted; stage representative records and reconcile approved unsupported legacy paths separately. Public storage must keep the standard Laravel public mapping and must not point at private applicant/form/knowledge storage.

Other legacy public-media controllers are not rebuilt. Source inspection also observed older delete-before-write behavior in CompanyDetailController's logo/favicon workflow; broader media lifecycle hardening for Settings/Partners/etc. is a separate follow-up. Avoid those replacement operations until reviewed. This report does not claim that every unrelated CMS mutation is concurrency-hardened or that production is clean/recovered.

## Verification

All fixtures are synthetic. PHP tests use isolated SQLite databases/fake disks; real concurrency uses a new isolated MariaDB 11.4.13 database with independent PHP connections and explicit held-operation barriers at REPEATABLE READ. Browser automation is localhost-only, aborts external requests, uses array mail and the database queue, and never publishes production fixtures or sends real email.

Local verification:

- Final complete local Laravel regression on PHP 8.4: **476 tests / 3,893 assertions passed**.
- Focused integration: **29 cases / 217 assertions passed**, covering acceptance, transport/queue failure, privacy, strict validation/CSRF/rate limit, token scope/session/expiry/replay, quotation association, authorization/revocation, atomic rollback, safe notifications/deletion, service CRUD/URLs, image failure/success/rollback, feature staleness, pricing/paths, public routes/headings and guarded migration/recovery.
- **12 MariaDB scenarios passed**, zero failed/skipped/missing: duplicate Contact, service delete before quote, quote before service delete, notification session/role revocation, deleted target, double Contact deletion, duplicate mail claim, delete before mail, stale Service edit, revoked Service edit, stale Product features.
- Runner safety controls: **31 passed**, retaining all prior controls and adding actual Website prerequisite/post-bootstrap failure controls.
- Composer/npm/vendored advisory scans: no advisories; dependencies/lockfiles unchanged.

Six integrated Chromium workflows passed, with 1440/768/390 screenshots and localhost-only requests. Production Vite build, route/Blade cache, PHP syntax/Pint, JavaScript syntax, Python parsing and actionlint passed. The separate real encrypted-database-queue admission test passed after-commit failure/replay checks. Final-head CI results are linked from the PR. CI preserves all existing suites, adds Website concurrency and six integrated browser workflows, and runs PHP 8.2/8.3/8.4. Expected totals are **82 MariaDB scenarios** and **52 browser workflows**. Downloaded exact-head ledgers and browser manifests, rather than green job labels alone, establish scenario completeness. SQLite alone is not evidence of MariaDB locks. Other MySQL/MariaDB versions, production delivery and real content are not verified here.

### Initial CI failures and follow-up

The first head's PHP matrix and all 82 concurrency scenarios passed, but browser regression caught the duplicated Insights headline introduced by the shared heading correction. Its wrapper now explicitly uses the shorter “Insights” label, preserving the existing content headline and original browser assertion; a targeted regression checks both.

The Staff job's separate queue-admission fixture failed with UniqueConstraintViolationException before its first acceptance result. Re-running all 27 Staff scenarios plus admission locally on MariaDB passed. The original log did not identify the exact constraint, so its precise cause is unverified. The fixture previously generated email addresses with a fresh Faker uniqueness pool over an already populated multi-process database; new root/holder addresses now use UUIDs, and sanitized stage labels identify any recurrence. No production code or queue/admission assertion was weakened. Final-head CI and retained ledgers must pass before review completion.

## Staging acceptance and rollback

1. Back up DB/migration history, public/private files and application configuration together; verify isolated restoration. Reconcile any deployment-only code/schema differences. Do not use `migrate:fresh` or destructive seeders.
2. Check that `contact_receipts` does not already exist. Apply only the additive migration, then build assets and verify/rebuild route/Blade caches. MySQL DDL is not generally transactional: reconcile a partially completed migration explicitly without dropping accepted rows or blindly rerunning.
3. Validate durable shared sessions/cache/rate limiting, non-debug errors, safe logging, filesystem containment/ownership and web document root. Check supported company/service/product images and fallback behavior without overwriting visual customizations.
4. Configure approved sender/recipient access and asynchronous queue workers in staging. First test with a local capture/array transport, intentional queue/SMTP outages, pending recovery, worker restart and ambiguous outcomes. SMTP acceptance is not application acceptance. Validate provider outcomes before any manual ambiguous retry.
5. Test guest/ordinary/Viewer/restricted reviewer and administrator permissions, revocation during read/write, CSRF, stale versions, acceptance replay/deletion, service deletion races, pricing/features and safe paths. New Contact/quote notifications must reveal no PII or restricted applicant data.
6. Verify desktop/tablet/mobile Contact and quotations, actionable validation, receipt-independent acceptance, parent dropdowns under unavailable CDN, keyboard close/focus, accurate breadcrumbs, configured menu links and footer. Resolve owner-maintained missing destinations in staging rather than inventing routes.
7. Run existing acceptance checks for User/RBAC, Custom Page sandbox/private assets, SEO/sitemap/robots, Forms/reCAPTCHA/private attachments, Knowledge scheduling/search/media/feedback, Insights discovery/counters and Careers/private applications. Keep homepage/hero design and existing publications unchanged.
8. Roll back application code only with additive receipt schema and accepted rows retained. Populated migration rollback is intentionally denied. Prefer a reviewed roll-forward or disable new public submissions while retaining safe acceptance/storage/authorization behavior. A blind return to baseline restores SMTP duplication and unsafe image replacement; do not re-enable those writers. Stop/drain old workers before switching code; retain key material needed for encrypted queued jobs and back up pending states. Do not drop receipts or automatically resend ambiguous jobs.

## Deferred work / remaining prerequisites

- Owner review of Contact/mailbox access, message/receipt retention policy, legacy notification PII, operational monitoring, backups and any legacy public-image reconciliation; no retention period is invented.
- **Deferred existing P1:** `app/Http/Controllers/Admin/CompanyDetailController.php:83–94` deletes the old logo/favicon before storing its replacement. This global Settings/media workflow is outside the bounded Service/Product corrections. Remediate it separately before exercising those replacements in staging/release; no unsafe writer is silently declared fixed. Other legacy public-media lifecycle work and reviewed reconciliation/garbage collection remain separate; no destructive cleanup is included.
- Owner-maintained arbitrary CMS menu destinations and unsupported deployment-only image paths must be verified against staging content. No production crawl, DNS/hosting inspection or live security testing was performed.
- Self-hosting/updating other optional CDN widgets, broader bot controls and delivery-provider integrations are separate work; core mobile navigation now survives the tested optional widget outage.
- Staging acceptance and independent review remain required before release. This milestone neither authorizes deployment nor establishes Hostinger incident recovery.

## Changed-file inventory

- `.github/workflows/tests.yml`
- `app/Http/Controllers/Admin/ContactController.php`
- `app/Http/Controllers/Admin/NotificationController.php`
- `app/Http/Controllers/Admin/ProductController.php`
- `app/Http/Controllers/Admin/ServiceController.php`
- `app/Http/Controllers/Frontend/ContactController.php`
- `app/Http/Controllers/Frontend/ServiceController.php`
- `app/Http/Requests/Website/ContactRequest.php`
- `app/Jobs/SendContactNotification.php`
- `app/Models/Contact.php`
- `app/Models/ContactReceipt.php`
- `app/Services/Website/Administration.php`
- `app/Services/Website/ContactAdministration.php`
- `app/Services/Website/ContactMail.php`
- `app/Services/Website/ContactSubmissions.php`
- `app/Services/Website/NotificationAdministration.php`
- `app/Services/Website/NotificationDestination.php`
- `app/Services/Website/ProcessingFailure.php`
- `app/Services/Website/PublicImageUploads.php`
- `app/Services/Website/SubmissionTokens.php`
- `app/Support/ContactLinks.php`
- `app/Support/PublicImages.php`
- `database/migrations/2026_11_20_900000_create_contact_receipts.php`
- `docs/integration/PHASE-3F3-DEFECTS.md`
- `docs/integration/PHASE-3F3-STABILIZATION.md`
- `public/js/website-messages.js`
- `resources/views/admin/contacts/index.blade.php`
- `resources/views/admin/contacts/view.blade.php`
- `resources/views/admin/notifications/index.blade.php`
- `resources/views/admin/products/edit.blade.php`
- `resources/views/admin/products/index.blade.php`
- `resources/views/admin/services/edit.blade.php`
- `resources/views/admin/services/index.blade.php`
- `resources/views/components/front-layout.blade.php`
- `resources/views/components/page-layout.blade.php`
- `resources/views/frontend/contact.blade.php`
- `resources/views/frontend/insights/index.blade.php`
- `resources/views/frontend/product.blade.php`
- `resources/views/frontend/services/index.blade.php`
- `resources/views/frontend/services/show.blade.php`
- `resources/views/layouts/admin.blade.php`
- `routes/console.php`
- `routes/web.php`
- `tests/Browser/website-fixture.php`
- `tests/Browser/website-integration.py`
- `tests/Feature/Integration/WebsiteStabilizationTest.php`
- `tests/Integration/concurrency-runner-controls.php`
- `tests/Integration/contact-mail-admission.php`
- `tests/Integration/staff-mail-admission.php`
- `tests/Integration/website-concurrency.php`
- `tests/Support/ConcurrencyScenarios.php`
