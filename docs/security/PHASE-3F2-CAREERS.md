# Phase 3F.2 — Careers and Job Applications

## Scope and baseline

Branch `feature/careers-applications-completion` starts at `main` commit `9b099de`, including merged Insights PR #12. This milestone completes the existing Careers and Applications modules. It does not deploy anything, contact applicants, send email, publish fixture vacancies, or establish production recovery.

The existing schema was inspected before implementation. Vacancies have `career_title`, sanitized `career_description`, stable `slug`, optional free-form `employment_type`/`work_type`, and `open`/`closed` status. Applications retain their existing identity, personal fields, private document references, dates and four statuses: `pending`, `approved`, `rejected`, `on-hold`. No status conversion, applicant backfill, permission installation, or file migration runs automatically.

## Completed functionality

- `/careers`: open vacancies only, keyword and existing employment/work-type filters, pagination, accessible empty states and confirmation feedback.
- `/careers/{slug}`: sanitized job description, actual recorded work/employment types, related open positions and application action. Closed, deleted and invalid-slug records return 404.
- GET/POST `/careers/{slug}/apply`: labelled responsive form, validation feedback, required consent/privacy link, CSRF, five submissions per minute through the existing Laravel throttle, private upload processing and generic success reference. No public applicant listing or reference lookup exists.
- Existing theme Careers administration: paginated filters, creation, read/edit, opening/closing, application counts, stable URLs and guarded deletion. A vacancy with applications must be closed instead of deleted. Title changes preserve the original slug; new slugs use a title prefix plus random suffix.
- Existing Applications administration: paginated search/status/vacancy filters, correct job title, details, all existing statuses, internal notes, safe replacement, current authorized downloads and deletion. Historical nullable fields/free-form vacancy values remain editable.
- Existing database notifications: one notification per accepted submission, protected application link and job title, without applicant name/email/phone/document paths. The existing visibility scope still requires both notification and application-view permission. There are no email acknowledgements or recruitment emails.

The original homepage, hero components, global styles, header/footer and the other CMS implementations are unchanged. New CSS/JavaScript is scoped to Careers. Shared changes are limited to routes, the applicant-storage guard, safe maintenance-path checks, existing document-service callers, and Careers entries in the existing SEO services.

## Authorization and transaction boundaries

No new roles or permissions are introduced; the existing 90-permission catalog and role assignments remain unchanged.

| Operation | Existing permission |
| --- | --- |
| Vacancy list/read | `careers.view` |
| Vacancy creation | `careers.create` |
| Edit/open/close vacancy | `careers.update` |
| Vacancy deletion | `careers.delete` |
| Applicant list/read | `applications.view` |
| Applicant editing/status/notes/replacement | `applications.update` |
| Applicant deletion | `applications.delete` |
| Private document delivery | `applications.download` |

Existing route authentication, administrator gate and granular permission checks remain in force. Sensitive services additionally enter the reviewed `Rbac::mutate` boundary, reload the current actor/authentication version, reauthorize the actual operation, and lock the current record. Permission or session revocation invalidates stale work. Admin updates/deletions require a hash of the persisted record; concurrent changes return 409 rather than overwrite newer values. Computed application counts are excluded from vacancy versions. Internal status changes and audit events commit together; audit failure rolls back the relevant records and file-reference changes. Audit payloads contain identifiers/status, not applicant content or notes.

Public submission checks the current open vacancy before staging and again under the protected mutation boundary. A closure/deletion during staging rejects acceptance and retires unreferenced prepared files. Application, consent receipt and notification are committed atomically. Failures produce a sanitized failure response; raw database exceptions containing applicant bindings are not attached to processing errors.

### Idempotency and consent

The session issues a 64-character random token per vacancy, valid for one hour, retaining at most ten vacancy tokens. A keyed digest of vacancy ID/token is the durable receipt key; raw tokens are not stored in the database. A replay returns the original opaque UUID without creating another application, notification or retained document. A receipt remains after authorized application deletion, with a null application reference, so a still-valid replay cannot resurrect that applicant. There is no cross-device identity deduplication: clearing cookies, token expiry or using another session can create a new legitimate submission. The throttle and file limits reduce abuse; this is not a bot-prevention service.

Consent version/time are recorded separately from the applicant. HR/privacy owners must approve the displayed consent and privacy wording, applicant retention, and receipt retention before release. No retention period or legal compliance claim is invented here.

## Private documents and recovery

- Public files: up to 2 MiB each, two fields (4 MiB combined file ceiling). Admin replacement: up to 4 MiB each (8 MiB combined). Text fields are separately bounded. Infrastructure must allow multipart overhead while enforcing its own total request/body limits.
- Resume: PDF/DOC/DOCX. Additional document: those formats plus JPEG/PNG. Server checks actual Fileinfo MIME, extension and size; client MIME is not trusted. Names are generated UUIDs.
- Images: validated dimensions, at most 6,000 pixels per side and 20 million pixels. DOCX: no extraction, at most 300 entries/20 MiB declared expanded size, required Word entries, no traversal, symlinks, macro binaries or executable/script entries. This is format validation, not antivirus or a guarantee that an Office/PDF reader can safely open every file. Future quarantine/AV integration requires a separate design.
- Only `resumes/<safe-name>` and `additional_docs/<safe-name>` are accepted. Local disk must be private, outside public directories; path segments cannot be symlinks. Download opens a validated file inside the current authorization boundary, streams it with attachment/octet-stream, sandbox CSP, nosniff, no-store, no-referrer and noindex headers.
- Laravel's optional signed local-disk GET/PUT routes are outside the web middleware stack. A narrow global middleware denies these two applicant namespaces even with a valid signature, while preserving unrelated local-disk serving. Applicant delivery must use the explicit CMS route.
- A durable `document_file_tasks` record is written before new bytes. Storage/hash checks precede adoption. References, task adoption, audit and retirement of old files occur together. Old documents are removed only after commit; rollback leaves original references/bytes intact. Failed cleanup remains journaled, and referenced/shared legacy files are retained.
- Existing `security:cleanup-document-files` dry run and reviewed `--apply` workflow reconcile tasks older than 24 hours. Stop writers for maintenance and investigate invalid paths, shared references, failures or long-running uploads before applying cleanup. Never delete task rows merely to silence failures.
- Existing `security:privatize-applicant-documents` remains a separate dry-run/copy-verify-then-remove maintenance operation. It now checks private destinations and rejects public source symlinks/escapes. It was not executed on deployed data. Inventory public legacy documents and backups first; reconcile in an approved maintenance window with writers stopped.

The old internal `ApplicantDocuments::replace` API is replaced by prepare/adopt/retire and the protected `Careers\Applications` service. All Git-tracked callers are migrated. Any deployment-only extension calling the old API needs review/migration; do not recreate an unguarded compatibility writer.

## SEO

The existing SEO catalog, metadata overrides, canonical/Open Graph handling and sitemap now support the Careers landing and current open job details. Filtered/paginated query pages retain existing noindex handling. Application forms are always nonindexable and absent from the catalog/sitemap. Closed jobs leave public discovery immediately.

Only accurate WebPage/CollectionPage and breadcrumb data is emitted. No `JobPosting` is fabricated: this schema lacks required location/applicant-location data and authoritative per-job employer information. Adding those fields and validating structured data is separate future work. Existing Insights, Knowledge, Forms and Custom Page SEO behavior is preserved; tests expecting the old empty Careers placeholder were updated.

## Additive migration, staging and rollback

`2026_11_20_800000_extend_career_applications.php` adds nullable `internal_notes` and `career_submission_receipts`. Receipts are necessary for durable idempotency after application deletion, plus minimal consent evidence. The receipt stores digest, UUID, nullable application/vacancy foreign keys, consent version/time and timestamps, without applicant names or contact information. Deleting an application nulls its receipt reference, preserving the tombstone. No existing fields/statuses/IDs/document paths change.

Before staging or later approved deployment:

1. Back up the database, migration history and private files together; verify restore on an isolated copy. Inspect actual schema, SQL mode, indexes and foreign keys, including any deployment-only changes.
2. Confirm neither the receipt table nor notes column already exists. The migration fails before modification if either exists; reconcile schema/history explicitly without overwriting applicants. MariaDB/MySQL DDL can partially commit if a later DDL operation fails: inspect the resulting schema, restore or complete the intended additive schema under maintenance, and reconcile migration history before rerunning. Never blindly drop a partial table or use `migrate:fresh`.
3. Verify PHP Fileinfo/ZIP extensions, private local-disk root and ownership, absence of symlink/public aliases, web server document root, storage URL configuration, body/upload limits, session store, cache/throttle backend and non-debug errors. This code expects a local private disk, not an unreviewed remote adapter.
4. Run the additive migration in staging, clear/build route and view caches, build assets, and restart long-lived application processes where applicable. Keep existing users, roles, records, slugs and permissions intact.
5. Verify guest/ordinary/Viewer denial and authorized Careers/HR workflows, including restricted download access and signed local-storage denial. Test all statuses, concurrent stale edits, revocation, closure during submission, notification/audit failure, failed replacement, shared files and cleanup recovery on synthetic records.
6. Verify responsive public listing/detail/forms, keyboard labels and errors, current theme assets, homepage/heroes, all other CMS workflows and sitemap/canonical/noindex behavior using actual staging configuration. Synthetic browser fixtures omit some company branding data and cannot certify production visual configuration.
7. Review legacy document inventory and retention/consent wording with the owner. Do not enable recruitment email automatically. Production infrastructure/incident recovery remains a separate owner-approved process.

Rollback should retain the additive schema and all receipts/notes/files. The migration's `down()` refuses to discard populated receipts or notes; empty-only rollback is supported. An application rollback must not restore old unsafe document writers or generic applicant-storage access. Prefer disabling the new public submission UI temporarily or a reviewed roll-forward while keeping storage/authorization hardening. Stop writers before changing versions; restore DB/files only as a coordinated, reviewed recovery operation. Raw SQL/model deletes bypass service-level historical-vacancy protection and audit: maintenance/import code must use the reviewed service or an explicitly reviewed process. The original cascading applicant FK is not destructively rewritten in this phase.

## Validation and evidence

All application tests use synthetic data and isolated databases; browser requests are restricted to localhost, mail uses the array transport, and no live email or actual employment application is sent.

Validation results and changed-file inventory are recorded below before commit. GitHub checks on the final PR head are authoritative for PHP matrix and full CI evidence. A local PHP run or SQLite test does not establish MariaDB lock correctness.

### Local results

- Complete local PHP 8.4 Laravel suite: **447 tests / 3,676 assertions, passed**.
- Careers feature coverage: 27 cases / 190 assertions, passed.
- Earlier combined focused Careers/security run: 74 cases / 821 assertions, passed; final complete suite supersedes this subset.
- Real MariaDB 11.4.13 / REPEATABLE READ: all ten targeted scenarios passed with separate connections and observed barriers; no skipped or missing scenarios. Catalog: close during staging, delete before acceptance, acceptance before deletion, duplicate receipt, stale status, revoked session, revoked role, delete versus update, revoked download and double delete.
- Six new Chromium workflows passed, including desktop/tablet/mobile screenshots, CSRF rejection, private upload/receipt replay, HR review/notes/status, failed replacement, closure/history protection, restricted-role denial and deletion/download revocation.
- Composer locked, npm and vendored-asset advisory scans returned no advisories; no dependency manifests/lockfiles changed.
- Production Vite build, route cache, Blade cache, Pint, actionlint, JavaScript syntax and Python parsing passed. All 29 fail-closed concurrency-runner negative/positive controls passed.

CI retains the prior test suites and runner negative controls, adding mandatory Careers MariaDB coverage and the Careers browser workflow. Expected combined CI coverage is 70 MariaDB scenarios and 46 browser workflows. Each concurrency suite must produce a complete ledger for the exact PR head with zero failed/skipped/missing scenarios. PHP 8.2/8.3/8.4 jobs run the entire Laravel suite, runner controls, real queue-admission checks, and route/Blade caches. Existing dependency gates remain enabled.

### Remaining limitations

No production schema/files/hosting, MySQL variant other than the tested MariaDB runtime, HR policy, deployment-only extensions, real mail delivery, or production incident recovery was verified. Rate limiting is best-effort application abuse control; coordinated multi-session abuse requires operational monitoring and possibly separately reviewed bot controls. The shared RBAC mutation lock intentionally serializes sensitive operations; workload and queue/storage latency need staging observation. Private documents are downloads, not safe previews. No broad unrelated repository audit was undertaken.

## Changed-file inventory

- `.github/workflows/tests.yml`
- `app/Http/Controllers/Admin/ApplicantDocumentController.php`
- `app/Http/Controllers/Admin/CareerApplicationController.php`
- `app/Http/Controllers/Admin/CareerController.php`
- `app/Http/Controllers/Frontend/CareerApplicationController.php`
- `app/Http/Controllers/Frontend/CareerController.php`
- `app/Http/Controllers/Seo/DiscoveryController.php`
- `app/Http/Middleware/ProtectApplicantStorage.php`
- `app/Http/Requests/Careers/SubmissionRequest.php`
- `app/Models/Career.php`
- `app/Models/CareerApplication.php`
- `app/Models/CareerSubmissionReceipt.php`
- `app/Services/ApplicantDocuments.php`
- `app/Services/Careers/Access.php`
- `app/Services/Careers/Applications.php`
- `app/Services/Careers/ProcessingFailure.php`
- `app/Services/Careers/SubmissionTokens.php`
- `app/Services/Careers/Vacancies.php`
- `app/Services/Seo/ContentCatalog.php`
- `app/Services/Seo/StructuredData.php`
- `bootstrap/app.php`
- `database/migrations/2026_11_20_800000_extend_career_applications.php`
- `docs/security/PHASE-3F2-CAREERS.md`
- `public/css/careers.css`
- `public/js/careers.js`
- `resources/views/admin/applications/edit.blade.php`
- `resources/views/admin/applications/index.blade.php`
- `resources/views/admin/applications/show.blade.php`
- `resources/views/admin/careers/create.blade.php`
- `resources/views/admin/careers/edit.blade.php`
- `resources/views/admin/careers/index.blade.php`
- `resources/views/admin/careers/show.blade.php`
- `resources/views/admin/seo/index.blade.php`
- `resources/views/frontend/careers.blade.php`
- `resources/views/frontend/careers/apply.blade.php`
- `resources/views/frontend/careers/card.blade.php`
- `resources/views/frontend/careers/index.blade.php`
- `resources/views/frontend/careers/show.blade.php`
- `routes/console.php`
- `routes/web.php`
- `tests/Browser/careers-applications.py`
- `tests/Browser/careers-fixture.php`
- `tests/Browser/seo-management.py`
- `tests/Feature/Careers/CareersApplicationsTest.php`
- `tests/Feature/Insights/PublicInsightsTest.php`
- `tests/Feature/Security/CriticalHardeningTest.php`
- `tests/Feature/Security/ReviewRemediationTest.php`
- `tests/Feature/Seo/ManagementTest.php`
- `tests/Integration/careers-concurrency.php`
- `tests/Support/ConcurrencyScenarios.php`
