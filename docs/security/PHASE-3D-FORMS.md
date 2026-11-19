# Phase 3D — Custom Forms Management

Date: 19 November 2026 (Asia/Kuala_Lumpur). Branch: feature/custom-forms-management.

Base main including PR #9: `226f88d873fbc79a61e56820082342ddc17a8a76`. Reference added-new-feature: `1e077c083b99ba46cf23593c300b6a631abddc5a`. Only Forms code is extracted/adapted; the reference branch is not merged or rewritten.

## Implementation and reuse

Reuses the reference field-schema validator, form/field/submission relationships and immutable value snapshots, submission-token design, form settings/request structure and parts of the controllers. Corrects both PSR-4 naming defects: Submissions now resides in Submissions.php and SaveFormRequest in SaveFormRequest.php. Completes the previously missing admin/public views and adds a visual builder with previews, field type/settings controls, ordering, removal, options/defaults, validation limits and supported earlier-field equality conditions. The JSON schema is the server-side source of truth; staff do not edit JSON manually.

Adds searchable/paginated Forms and submission lists; draft/publish, preview, duplicate and soft archive; public branded forms with required markers, safe validation feedback, availability/limits and receipt references; status/notes, CSV and private downloads; encrypted reCAPTCHA configuration; durable queued notifications and maintenance/recovery commands. Definitions can be edited without changing prior field key/label/type/value snapshots. Copies are drafts with zero submissions; archives preserve historical records.

Supported types: text, textarea, email, phone, number, date, time, select, radio, checkboxes, checkbox, file, URL, hidden server default, heading, description, divider and mandatory consent. Conditions compare an earlier scalar field to an exact value; hidden branches are removed server-side and do not become required or accept attachments. Hidden defaults are resolved on the server. Required checkboxes and consent require acceptance. Raw validation expressions, arbitrary PHP, Blade, JavaScript or unrestricted schema types are not accepted.

No Knowledge Center, registration/security-settings replacement, obsolete can_manage_forms/can_manage_form_security flags or authentication CAPTCHA is imported. No packages added. Current user-management, recovery, session revocation, last-Super-Admin and reviewed role-assignment services remain intact.

## Permissions and upgrade

The catalog grows from 66 to **77 definitions**, preserving the five default roles. The additive migration creates definitions only and does not synchronize existing roles/users. Fresh Administrator defaults and the pre-cutover legacy-administrator fallback also exclude these new modules. Existing Super Admin authority remains the reviewed all-catalog gate; no promotion or membership change is made. All other accounts require an explicit reviewed role grant through existing RBAC administration, which preserves auth_version invalidation. When cutting over a legacy account, review its complete existing CMS access rather than assigning only a narrow Forms role.

| Permission | Scope |
|---|---|
| forms.view | Listing and saved preview |
| forms.create | Create draft / duplicate (duplicate also needs forms.view) |
| forms.update | Edit definitions/settings |
| forms.publish | Publish/unpublish and any mutation/archival of already-published forms |
| forms.archive | Soft archive |
| submissions.view | Private listing/details |
| submissions.update | Status/notes and requeue pending notifications (also needs view) |
| submissions.download | Authorized private download (also needs view) |
| submissions.export | Filtered CSV export (also needs view) |
| submissions.anonymize | Block access and purge personal data (also needs view) |
| recaptcha.manage | Read/update provider settings and explicitly test verification |

Every CMS route keeps auth, can:admin and a fail-closed route permission map. Sensitive mutations reload/lock the actor, current authentication epoch and relevant records inside Rbac::mutate. Form version checks reject stale edits. A draft operator cannot overwrite/unpublish content that became published while their request was pending. No action trusts the obsolete flags. Form viewing exposes aggregate submission counts, not recent submission contents or delivery addresses.

## Public submission and private storage boundary

POST /forms/{slug} uses web CSRF and a five-per-minute visitor rate limit. Tokens are encrypted, session/CSRF-bound, versioned, time limited and carry a nonce whose digest is uniquely constrained per form. Form-row locking serializes current availability, schema/version, submission limit and duplicate detection before any file write. An accepted retry returns the same receipt before consuming another CAPTCHA or writing another file. Browser tests exercise actual CSRF rejection and exact-request retry, outside PHPUnit's CSRF bypass.

Attachments are only on the configured private local form_uploads disk at storage/app/form-private, with serve=false and private visibility. Runtime checks reject public roots and symlinks. Paths are server-derived as submissions/{formId}/{nonceDigest}/{UUID}.{approvedExtension}. Field MIME/extension/size validation plus aggregate limits precede storage; SHA-256 verified writes precede references. Defaults: at most five files / 20 MB combined, max 10 MB per file and 100 KB text. Allowed types: PDF, TXT, JPG/JPEG, PNG, WebP, DOC/DOCX. No SVG, HTML, scripts, executables or general ZIP uploads. No untrusted attachment is executed or parsed as application code.

Failed submissions retain no accepted record/count. Cleanup executes while holding the form lock, avoiding deletion of a concurrent winner's files. Commit-time interruption can leave an unreferenced private namespace; maintenance scans old namespaces under form locks. Downloads materialize verified bytes under current authority with attachment/octet-stream, nosniff, sandbox and no-store headers. No stored arbitrary disk/path is accepted. File paths and contents do not appear in public discovery or mail.

## Rendering, embedding and SEO

Public forms use the existing corporate layout. Closed/expired/limited forms show an unavailable state; draft/deleted forms return 404. Validation preserves safe text, while files must be reselected. Successful redirects show an escaped receipt banner; no response exposes another visitor's values.

WYSIWYG embedding is explicitly `<p>[[form:form-slug]]</p>`: a marker alone in an unformatted paragraph. Existing CmsHtml sanitization runs before expansion; missing/unpublished/disabled references render a neutral unavailable notice. No recursive template evaluation or Knowledge helper. HTML/ZIP Custom Page templates, asset controllers and CSP remain unchanged: no allow-forms, same-origin bridge or session access is added.

Required SEO integration adds noindex to dedicated Forms metadata and to WYSIWYG pages with the defined marker; neither appears in sitemaps. A stored indexing override cannot broaden that policy. Existing corporate metadata, origin validation, discovery, homepage/hero and styling remain unchanged for ordinary content. Public script files are new isolated assets; no existing CSS/JS source is rewritten.

## reCAPTCHA

Supports Google v2 Checkbox only. Site key is public; secret is encrypted with the application key, hidden from model serialization, never redisplayed or flashed. Settings use current authorization/version checks and field-free security audit. Hostnames are exact goldcheers.com.my / www.goldcheers.com.my values; verification uses the official fixed HTTPS endpoint with connect/request timeouts, success/error checks and a fresh challenge timestamp. Provider failures return generic validation messages without logging tokens, secrets or response bodies.

A form's requires_recaptcha=true is fail-closed when global verification or credentials are unavailable; it is not silently bypassed when the provider is disabled. Global enforcement can also require CAPTCHA for every public form. No login, registration-disabled, recovery or staff-invitation middleware is changed. All provider responses are mocked in automated tests. Browser fixtures keep real provider verification disabled; no live Google test is performed.

## Queued notifications and uncertain delivery

Acceptance commits before queue admission. A durable outbox records encrypted recipient, subject and message; queued jobs contain an encrypted delivery ID only. Administrator recipients must be active authorized submission reviewers, chosen by user ID and rechecked at transport time against current permission and email identity. Optional visitor acknowledgments use a defined email field. Subject/message templates are snapshotted at acceptance; form edits cannot change historical delivery contents. Emails contain a generic message/reference and an approved corporate admin URL, never visitor field values or attachment bytes. Logging mail transports are rejected.

A committed pending->sending claim precedes SMTP. Duplicate queue jobs cannot claim twice. Transport is serialized with revocation/anonymization under security/form/submission locks. Success becomes sent; ambiguous transport failure or a crashed/stale sending claim is uncertain and is not automatically retried. This favors avoiding duplicate messages over guaranteed notification delivery. It does not affect the accepted submission. SMTP cannot be made transactionally exactly-once; provider investigation is required before any uncertain resend.

Pending admission failures are visible via counters and can be requeued safely in the UI or maintenance command. `forms:delivery-resolve {id} --reviewed --outcome=sent|retry` is a trusted operator action only after reviewing provider evidence (pause workers during investigation). An explicitly reviewed retry can duplicate a message the provider already delivered. The command records a disposition, not an automatic send. Transport calls hold the global security mutation lock: staging must verify mail timeouts/latency and throughput; this conservative serialization is not a high-volume delivery design.

## Anonymization and retention

Anonymization first commits a blocked/pending marker and deletes outbox rows. UI/details/search/export/downloads redact/block pending data, and queued IDs can no longer send it. Private removal covers the entire nonce namespace, including abandoned files from that attempt. Only after removal succeeds does a second transaction erase values/files/notes/reviewer and mark the receipt anonymized. Failure retains blocked database data and a durable pending marker for safe retry, rather than falsely reporting erasure. Successful anonymization retains UUID/time/form/version/status metadata only. No personal values or recipients are written to audit logs.

Retention supports archive (retains personal data) or anonymize (purges it). No schedule or retention policy is silently activated. The current form policy applies to old records only when an operator applies maintenance. Existing database backups, browser-held inputs, previously downloaded exports and emails already delivered outside the application cannot be recalled by this feature and require the owner's separate retention policy.

`php artisan forms:maintenance` previews counts without personal values. `--apply` applies due retention, retries pending cleanup, removes old unreferenced private namespaces and dispatches pending outbox rows. Recent/referenced namespaces are preserved. Stale sending rows become uncertain after ten minutes; they are not automatically resent. Filesystem/queue failures produce a nonzero result for monitoring and retry. No production scheduler or worker was configured.

## Migration and rollback

New additive migration: 2026_11_19_600000_create_custom_forms.php. Adds forms, form_fields, form_submissions, form_deliveries and recaptcha_settings, with JSON snapshots, versions, soft archive, unique nonce/receipt constraints, encrypted-column capacity and pending-purge markers. Adds no user privilege flags. Down refuses populated tables and leaves code-controlled permission definitions/assignments intact. Tests use isolated databases; no destructive command is run against an existing application database.

If ANY legacy Forms table exists, migration stops before changing tables. Back up and compare every column, key/index, count, JSON schema and receipt version; reconcile additively in a separately reviewed maintenance plan. Older plaintext recipient/outbox structures need explicit encryption/hash/snapshot reconciliation, and old attachment paths need verified private copying into the guarded namespace before references change. Preserve APP_KEY to read encrypted secrets; never print secrets. Old can_manage_* flags must remain ignored and must not be converted to privileges. Do not drop/recreate tables or mark this migration satisfied merely because table names exist. Partial MySQL DDL must also be reconciled, not blindly rerun.

Deploy only after staging review: back up data/files and role assignments, apply migrations before traffic, review explicit new permission grants, build/caches, verify private storage permissions and PHP upload/post/time limits, configure a non-logging mail transport and database queue/worker with suitable timeouts, and verify owned CAPTCHA keys/hostnames. Preview maintenance before approving its schedule. Keep APP_KEY stable and logs/queue failures free of personal payloads.

Prefer forward fixes. Application rollback retains schema, outbox and private files; stop workers first, preserve pending/uncertain dispositions and clear caches. Older code lacks Forms routes/marker expansion and may restore indexing of pages containing literal markers, so disable/review those pages or retain noindex before old code serves them. Never use destructive down or migrate:fresh against legitimate records.

## Verification

- Focused Forms: **42 passed / 272 assertions locally**.
- Full Laravel suite: **373 passed / 2,903 assertions locally**, including existing account/session/RBAC, Custom Page and SEO regressions.
- Six new browser workflow groups pass with synthetic users, fake mail and independent SQLite data: visual builder/draft preview, actual CSRF + retry, validation/conditional fields/PDF, private review/download/CSV/snapshots, embedding/noindex/sandbox, anonymization and access denial, CAPTCHA secret non-redisplay, duplicate/archive and mobile.
- Production build, route/Blade caches, JS syntax, targeted Pint, actionlint and whitespace checks; Composer/npm/vendored scans report no advisories. Exact final commit CI results and artifacts are recorded in the Draft PR.
- CI retains PHP 8.2/8.3/8.4, 45 baseline MariaDB scenarios, 9 staff + 6 Custom Page + 6 SEO browser groups and adds 6 Forms groups on a fourth separate browser database. No gate is skipped or suppressed.
- New Forms behavioral/race-boundary tests use SQLite; baseline MariaDB results must not be represented as a dedicated two-connection proof for new Forms quotas/outbox/purge. Real-database Forms contention/load and real provider/mail outcome tests remain staging acceptance.

No production access, live mail, external provider test, merge, deployment, DNS or search-indexing action. No Knowledge Center implementation and no unrelated repository audit.

## Modified-file inventory

```text
.github/workflows/tests.yml
app/Console/Commands/FormMaintenance.php
app/Console/Commands/ResolveFormDelivery.php
app/Http/Controllers/Forms/AdminFormController.php
app/Http/Controllers/Forms/PublicFormController.php
app/Http/Controllers/Forms/RecaptchaController.php
app/Http/Controllers/Forms/SubmissionController.php
app/Http/Middleware/CmsPermission.php
app/Http/Requests/Forms/SaveFormRequest.php
app/Jobs/SendFormDelivery.php
app/Models/CustomForm.php
app/Models/FormDelivery.php
app/Models/FormField.php
app/Models/FormSubmission.php
app/Models/RecaptchaSetting.php
app/Security/Rbac.php
app/Services/Forms/CmsFormBlocks.php
app/Services/Forms/FieldSchema.php
app/Services/Forms/FormAccess.php
app/Services/Forms/FormAdministration.php
app/Services/Forms/PrivateFiles.php
app/Services/Forms/Recaptcha.php
app/Services/Forms/SubmissionAdministration.php
app/Services/Forms/Submissions.php
app/Services/Seo/ContentCatalog.php
app/Services/Seo/SeoManager.php
bootstrap/app.php
config/filesystems.php
config/forms.php
config/rbac.php
database/migrations/2026_11_19_600000_create_custom_forms.php
docs/security/PHASE-3D-FORMS.md
public/js/form-builder.js
public/js/public-forms.js
resources/views/admin/forms/edit.blade.php
resources/views/admin/forms/index.blade.php
resources/views/admin/forms/navigation.blade.php
resources/views/admin/forms/recaptcha.blade.php
resources/views/admin/forms/submission.blade.php
resources/views/admin/forms/submissions.blade.php
resources/views/components/front-layout.blade.php
resources/views/forms/show.blade.php
resources/views/forms/widget.blade.php
resources/views/frontend/custom-pages/show.blade.php
resources/views/layouts/admin.blade.php
routes/web.php
tests/Browser/forms-fixture.php
tests/Browser/forms-management.py
tests/Feature/CustomPages/StabilizationTest.php
tests/Feature/Forms/ManagementTest.php
tests/Feature/Seo/ManagementTest.php
```
