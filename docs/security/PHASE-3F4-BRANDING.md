# Phase 3F.4 — Company branding and media safety

## Baseline and original P1

Branch `fix/company-branding-media-safety` starts at latest main `d1f7965427309e395c22ff96f662f6d22dfc4364`, including merged PR #14 and the owner's `9a9e68f` homepage Approach Section work. That homepage work, hero components/styles, public navigation, existing models/schema, other CMS implementations and role assignments are preserved.

The original defect is confirmed in [baseline CompanyDetailController.php](https://github.com/afhamsyafii/gcwebsite/blob/d1f7965427309e395c22ff96f662f6d22dfc4364/app/Http/Controllers/Admin/CompanyDetailController.php#L82): logo/favicon deletion precedes replacement storage, verification and database success. A false/partial write, second-file failure or later persistence error can destroy the bytes referenced by the existing record. The route also had no protected current-actor/persisted-version mutation boundary, and first-time submissions could independently create multiple profiles.

This PR resolves that P1 for the Company Settings HTTP writer. It does not perform broad media-management work, delete historical assets, access production, publish fixtures, send mail or establish Hostinger incident recovery.

## Controlled save workflow

1. Existing `auth`, administrator and CMS permission middleware remain authoritative. Request validation preserves all existing text/URL rules and validates optional real files with a dedicated branding rule. No arbitrary path string is accepted as a file.
2. The controller captures the request's actor/authentication epoch before image processing. `CompanyProfile` enters `Rbac::mutate`, reloads current authorization (`settings.update`), checks the actual profile count and persisted version, then releases the transaction before expensive file preparation.
3. Every supplied image validates before the first public write. `Branding\Uploads` uses the approved local public disk and existing `company/` namespace, generated UUID filenames, canonical location checks and private-disk separation. Exclusive file reservation prevents a UUID collision from overwriting another candidate or live image. The existing public storage mapping is unchanged.
4. Prepared writes must return the expected path and match actual file existence, size, location and SHA-256. Symlinks and changed/missing/incomplete files fail verification. Client filenames are used only to validate their extension.
5. The final protected transaction reloads the current actor and original epoch, rechecks permission, locks the current company record(s), rechecks the submitted version and re-verifies prepared bytes. Only supplied text fields and verified supplied file references are adopted.
6. Record persistence and `company.created`/`company.updated` audit commit atomically. Audit contains actor/record identity and field names, without company email/address/URLs, file content, tokens or environment values. Database/audit rollback leaves original data and references intact.
7. All historical and prepared files are retained conservatively. Neither successful replacement nor any failure invokes deletion. This avoids guessing whether arbitrary legacy CMS HTML or another record references an image.

Replacing one image cannot remove the other. Empty file inputs and text-only saves preserve image references. Omitted text fields and unknown legacy columns retain their persisted values; no URL normalization, record backfill, permissions reset or branding substitution runs automatically. Only explicit valid uploaded replacements create new references. Other input fields are whitelisted for persistence.

Web validation uses the normal validation messages/redirects (422 for JSON). Missing/invalid version is rejected. Validation redirects retain the version associated with the submitted old field values, including the `new` sentinel; they never issue a current version for stale input. Invalid/missing old versions render an unusable empty token until an explicit reload. This closes a reproduced retry edge case where correcting an invalid upload could otherwise overwrite a concurrent save. Stale edits and duplicate profiles return 409. Revoked sessions/permissions fail through existing authentication/authorization handling. Operational storage/database failures return a generic 503 explaining that existing branding was retained; no SQL bindings or filesystem details are returned. Reload/review before retrying a failed save.

## Singleton and concurrency

No database migration is required. The already-existing, validated `rbac_state` singleton row is locked by every reviewed Company save transaction **before** profile lookup/creation. This serializes initial creation even when there is no company row; locking a nonexistent company row alone would not suffice. The initial form uses the explicit `new` version, which is rejected as soon as another request creates a profile. Existing records use the full persisted-record hash, including ID and raw original values.

The final check repeats after preparation, so another administrator's save, permission/session revocation, duplicate legacy insertion, changed candidate or audit failure cannot be bypassed by a previously authorized request. Missing/invalid RBAC state continues to fail closed.

Existing multiple profiles cause 409 for settings read/save; no record is selected for modification or silently consolidated. Back up and reconcile their fields/references under an owner-reviewed maintenance plan before editing. Public layouts retain their existing read behavior. No new universal model/database singleton constraint is claimed: privileged raw SQL or deployment-only direct ORM writers can still create duplicates. All Git-tracked application settings writes now use the protected service; maintenance/extensions must follow the same boundary or an independently reviewed process.

## Format and storage validation

The Service/Product helper is deliberately unchanged: its folders, sizes and formats do not support the Company contract. Branding gets a narrow dedicated validator/preparer.

- Logo: existing JPEG/JPG, PNG and GIF extensions, maximum **2 MiB**. Favicon: existing JPG, PNG, GIF and ICO extensions, maximum **1 MiB**. Server checks actual MIME and bounded actual bytes rather than client MIME or original path.
- Raster dimensions: maximum **6,000 pixels per side / 20 million pixels** before decode. PNG checks chunk bounds/CRC and terminal data plus native GD decoding; JPEG checks complete boundaries and native decoding. Native warnings invalidate a candidate.
- GIF: bounded container/sub-block validation and native decoding of each image frame, maximum 64 frames and 20 million cumulative decoded canvas pixels. Uploaded bytes are not re-encoded or edited.
- ICO: type-1 icon directory, 1–64 entries, bounded offsets/sizes, no overlapping entries or nonzero unexplained trailing bytes, and dimensions at most 256×256 per entry. Embedded PNG dimensions must match before decoding. PNG-backed icons and standard uncompressed 40-byte Windows BITMAPINFOHEADER DIB icons (1/4/8/16/24/32-bit with bounded palette/row/mask sizes) are supported. Compressed/exotic DIB headers or cursor files must be exported as a supported standard ICO or PNG. GD's generic raster parser is not used as an ICO parser.
- Storage root must already exist, use the local public disk, and be separate from application, Forms and Knowledge private disks. Root/company/candidate symlinks or escapes are rejected. Files remain under `company/<UUID>.<approved-extension>`; no PHP/executable upload extension is accepted. Stored content is checked again immediately before adoption.

PHP **GD** is a genuine new platform prerequisite for decoding complete images, declared as `ext-gd` in Composer and explicitly enabled in CI. No Composer/npm package version changes are introduced; the lockfile changes only its content hash/platform requirement. Enable a maintained GD extension for each application PHP runtime before Composer install, including CLI/workers. Fileinfo and normal local filesystem support remain required. This is image-format validation, not antivirus or production server recovery.

## UI and frontend compatibility

The existing Company Profile cards, two-column grid and fields remain. The form now validly wraps both columns; all fields have labels, the hidden version travels with the actual submission, previews use the existing safe public-image helper, upload instructions reflect actual limits/ICO support, and Save is permission-aware. Company/brand names, email/phone, address/hours, SEO text, map and social settings remain available.

Admin chrome uses the same existing safe branding URL helper as the frontend. Valid file URLs and styling are preserved. Main navigation, footer and browser favicon continue to use the original public mapping. Existing approved fallbacks remain; missing/unsupported legacy files are not rewritten or replaced in the database, and no unrelated production image is downloaded or installed. The homepage, Approach Section, heroes, public layouts and typography source are unchanged.

## Failure and interruption recovery

All old bytes remain untouched throughout validation, preparation, commit and failure. A process stopped before commit can leave only an unadopted UUID candidate (possibly zero/partial bytes); its old settings remain live. If a connection is lost while a commit acknowledgement is uncertain, the database may already contain the verified new references: the 503 deliberately says the outcome could not be confirmed. Reload/review before retrying, and never delete a candidate based only on an error response. After commit, verified new references are live and old files still exist. Failed candidates are never published through a model reference.

No automatic candidate or historical cleanup is included. A complete reference inventory cannot be proven from Company columns alone because legacy pages/content can embed public paths. Retain uncertain files, monitor capacity, and inventory candidates against **all** deployed references, HTML, backups and history before any separately authorized cleanup. Do not simply delete files absent from the current logo/favicon columns. Do not delete a current referenced file to reclaim space. This conservative policy avoids introducing a broad cross-module media system in this remediation.

For a failed save: preserve the originals, restore storage/database/audit availability, reload the latest settings/version, review newer changes and reselect uploads. Resolve duplicate profiles or private-root/symlink configuration before retrying. Never bypass version/authorization checks to force adoption.

## Validation and evidence

Tests use isolated synthetic databases/files, array mail and localhost-only browsers. No real applicant, company production record or hosting/DNS setting is accessed. New MariaDB scenarios use separate PHP connections and explicit held/staged barriers; SQLite is not treated as evidence of row-lock correctness.

Final local results:

- Complete Laravel suite on PHP 8.4: **521 tests / 4,187 assertions passed**.
- Five Chromium workflows passed, with desktop/tablet/mobile captures: first setup/form fields, text-only retention, independent replacements/history, invalid/stale saves, permissions/revocation and public/admin rendering.
- Production Vite build, route/Blade caches, PHP syntax/Pint, Composer validation, Python syntax and actionlint passed.
- Branding focused coverage: **45 tests / 294 assertions passed**. Covers independent/simultaneous replacement, standard ICO variants and multiple entries, GIF frames, malformed/disguised/truncated/appended/oversized formats, dimension limits, partial/failed/hash writes, database/audit rollback, revoked session/permission after staging, text-only saves, first setup, stale/duplicate state, unauthorized users, symlinks/private disks, shared/historical retention, interruption, safe rendering, collision refusal, validation-redirect stale retries for existing/first profiles and malformed/missing old version tokens. The two stale-retry cases failed before the form correction and pass afterward.
- The combined focused branding/existing security run passed **89 tests / 922 assertions** before the final four added branding cases; the final complete suite supersedes this subset. Existing map assertions only receive the required version fixture field; no assertion is weakened or removed.
- All **8 real MariaDB 11.4.13 / REPEATABLE READ scenarios passed** on the final file-preparation path: concurrent initial creation, stale text update, competing file edits, session revocation while staged, permission revocation while staged, changed prepared bytes, atomic audit rejection and legacy duplicates appearing during preparation. Zero failed/skipped/missing cases.
- All **33 concurrency-runner controls** passed, retaining existing controls and adding Branding prerequisite/post-bootstrap negative controls.
- Composer/npm/vendored security scans returned no advisories. Native PHP/GD provider maintenance is outside those package-advisory scopes.

CI preserves all previous suites and adds Branding concurrency plus five browser workflows. Expected combined evidence: **90 MariaDB scenarios** and **57 browser workflows**, with PHP 8.2/8.3/8.4 full-suite runs, queue-failure checks, build, route/Blade caches and dependency gates. Final PR-head logs, exact-commit ledgers and browser manifests will be linked in the PR; no failing gate is bypassed.

## Staging prerequisites and rollback

1. Back up Company records, all branding/public/private assets and migration/application history together; verify restoration on an isolated copy. Inspect actual deployed code, profile count, columns, paths, permissions and storage mapping. Reconcile duplicate profiles explicitly without destructive automatic cleanup.
2. Enable maintained PHP GD in supported CLI/web runtimes (including JPEG/PNG/GIF/BMP decoding) and install the updated Composer platform requirements. Keep the original public storage mapping; verify root/company directory ownership, no symlinks/private overlap, non-executable public upload serving, appropriate HTTP/upload/memory limits (allow multipart overhead above 3 MiB combined files), transactional InnoDB tables for Company/RBAC/audit, and no directory listing. These are staging/operator checks, not changes performed here.
3. Deploy the reviewed code/UI together in staging, build assets and verify/rebuild route/Blade caches. No migration, data reset, role change or automatic file relocation is necessary. Restart long-lived processes if deployment practice requires it.
4. With synthetic data, test first setup and two simultaneous creators; current/limited/read-only/ordinary/guest accounts; revocation during preparation; stale forms and validation-error/corrected-upload retries across concurrent saves (including first setup); both-file failures; audit/database/storage faults; supported real company logo/ICO samples; safe error responses; and retention of all previous files. Check field values, map/social links and all form controls after edits.
5. Verify desktop/tablet/mobile Settings, public/admin logos, favicon, footer, existing fallbacks, the preserved homepage Approach Section/heroes and previously completed modules. Confirm unsupported exotic ICO variants can be exported appropriately rather than weakening validation. Browser fixtures cannot certify production branding/configuration.
6. Review capacity and the intentionally retained candidate/historical file policy. Cleanup remains a separate authorized plan. Supply the appropriate current version in any deployment-only settings clients; old tabs should reload and direct ORM writers need review.

Rollback retains **all records and files**; there is no schema rollback. A blind return to the baseline writer reintroduces the original P1 and must not be used for replacement operations. Prefer a reviewed roll-forward or temporarily stop settings writes while retaining this protected writer. Keep dependency/runtime and controller/UI versions compatible; never remove the version check, restore old delete-before-write behavior, or delete the new image to simulate rollback. To intentionally restore a historical logo, upload its backed-up bytes through the verified workflow under current authorization/version rather than editing raw paths or deleting current assets.

Other legacy media writers (Partners/Clients/etc.), broad public-media garbage collection, infrastructure execution policy and the Hostinger incident investigation remain separate follow-ups. No wider media rewrite or claim that all unrelated writers are now hardened is made. Independent review and owner staging acceptance remain required before any production deployment.

## Changed-file inventory

- `.github/workflows/tests.yml`
- `app/Http/Controllers/Admin/CompanyDetailController.php`
- `app/Rules/BrandingImage.php`
- `app/Services/Branding/CompanyProfile.php`
- `app/Services/Branding/Images.php`
- `app/Services/Branding/Uploads.php`
- `composer.json`
- `composer.lock`
- `docs/security/PHASE-3F4-BRANDING.md`
- `resources/views/admin/company_setting/index.blade.php`
- `resources/views/layouts/admin.blade.php`
- `tests/Browser/branding-fixture.php`
- `tests/Browser/branding-settings.py`
- `tests/Feature/Branding/CompanyBrandingTest.php`
- `tests/Feature/Security/ReviewRemediationTest.php`
- `tests/Integration/branding-concurrency.php`
- `tests/Integration/concurrency-runner-controls.php`
- `tests/Support/BrandingFixtures.php`
- `tests/Support/ConcurrencyScenarios.php`
