# Phase 3B — Clean Custom Page implementation

Date: 19 November 2026 (Asia/Kuala_Lumpur). Working branch: `feature/custom-pages-only`.

- Base: latest main, `af0d0bcad6a1b00d75429f5be5a21fb0ac4a5e05`.
- Extraction source: PR #7 / feature/custom-page-stabilization at `4f0df7ae78277205753863c88eb35ad26e433778`.

## Clean branch and scope

Created directly from main and copied an explicit Custom Page file allowlist. No source-branch merge or history is included, so there were no merge conflicts. The original added-new-feature and feature/custom-page-stabilization branches and main are unchanged.

Includes Page Groups, WYSIWYG/HTML/ZIP pages, protected publishing, private assets, sandbox delivery, safe replacement, compatibility routes, URL history, three required migrations, CLI recovery/import, UI and tests. Both migration files from 18 November begin directly with `<?php`, without leading whitespace.

**All unfinished SEO Management, Custom Forms and Knowledge Center implementation is excluded**, including controllers, models, services, middleware, requests, jobs, routes and pending migrations. Custom Page rendering does not reference those modules. The unchanged existing purifier, RBAC, Bootstrap, Bootstrap Icons and bundled TinyMCE provide the required dependencies; no new Composer/npm dependency or permission is introduced.

Main's five roles/66 permissions, staff/account/session security, homepage/hero and public styling are retained. Both Custom Page route families use existing pages.* gates and the protected CmsPublishing mutation boundary. Source-only Tailwind directives and the Font Awesome CDN are excluded; the page listing uses existing theme classes/icons with named Edit/Delete actions. The shared admin layout changes only its Custom Page navigation link.

## Functionality completed

- Group list/create/edit/delete with validation, errors, stable slugs, conflict tokens and audit logging. Presentation-only page counts do not invalidate edit tokens.
- Standalone/grouped page create/edit/delete, publish and deactivate. Published Page or affected group changes require publisher authority; current actor/epoch is rechecked inside the protected mutation. Default Author remains create-only/draft; Editor/Administrator/Super Admin publication remains supported.
- New edit UI submits a content-version token. Main's sparse/API update compatibility remains; omitted publication state does not unpublish content.
- WYSIWYG formatting uses main's get/set HTML sanitizer and the existing bundled editor. No unfinished Forms block rendering or SEO document assembly is activated.
- HTML/ZIP replacements are prepared separately. A new/changed upload type requires a matching file; same-type metadata edits may retain it. Validation/storage failures, stale authorization, late persistence/audit rejection and outer rollback preserve original files/references.
- No extractTo: bounded entry-by-entry ZIP processing rejects traversal, absolute/drive/backslash/encoded/hidden/duplicate paths, symlinks/special entries, executable/unlisted types, encryption/unsupported compression, missing index and invalid sizes/CRC. One wrapper directory is supported identically on create and replace.
- Private UUID versions and SHA-256 verification precede reference replacement. Before-write tasks plus a private-directory recovery scan cover interruption. Old files retire only after the outermost commit. Cleanup failure remains retryable and does not falsely fail an already-committed update.
- Unrelated edits retain slugs. Intentional changes validate uniqueness against current/deleted records and other pages' historical URLs. Old URLs redirect directly to the current active URL; exact local menu destinations update atomically. Inactive/deleted pages serve neither content nor assets through aliases.
- Source SoftDeletes behavior is retained. HTTP deletion also sets is_active=false; migration normalizes already-deleted source rows to inactive so old code without SoftDeletes does not republish them. Private bytes and records remain retained. Group deletion refuses current children; retained deleted children can be detached with URL history preserved.

## Uploaded content trust boundary

Uploaded HTML/JavaScript is **not trusted application code**. New versions are outside public/ on the private local disk. Their body/head/scripts are never merged into the corporate document. Both iframe and HTTP response enforce **sandbox allow-scripts**, without allow-same-origin, forms, popups or top navigation. Direct HTML/SVG asset navigation receives the sandbox policy as well.

CSP limits resources to local assets/data images/fonts, blocks connect/object/frame/form actions and base overrides, and permits framing only by this application. Fixed MIME, nosniff, no-store and no-referrer headers apply. Anonymous CORS supports opaque-frame resources without credentialed reads. Every lookup checks active/nondeleted state, path/type, version, realpath containment and links. Retired-version URLs return 404.

Chromium verifies uploaded CSS/JS execute while parent DOM, document.cookie and fetch are blocked. HTTP tests check direct document headers. Proxy/header preservation and other supported browsers remain staging checks.

Limits: HTML **5 MB**; ZIP **50 MB compressed**, **100 MB expanded**, **1,000 entries**, **10 MB per file**, **100:1** ratio. Reject invalid UTF-8/null text, PHP opening tags, external entity declarations, base elements and meta refresh. DOM parsing is non-network and does not execute scripts. Allowed resources: HTML/HTM, CSS/JS, JSON/map/text, JPG/JPEG/PNG/GIF/WebP/SVG/ICO, WOFF/WOFF2/TTF/OTF and MP4/WebM.

Use UTF-8 HTML and relative assets. Server-side code, root-absolute asset paths, external CDNs/APIs/forms, account-session integration and automatic frame-height bridging are not enabled. If needed, the owner must choose a separately reviewed isolated-origin/integration design. Isolation prevents uploaded styles/scripts controlling the surrounding corporate layout. Per-request PHP serving and no-store also have performance tradeoffs to verify under expected load.

## Public routes and compatibility

- `/page/{slug}` retains main's active-page response, including grouped pages; historical slugs redirect.
- `/pages/{groupSlug}/{pageSlug}` and standalone `/pages/{pageSlug}` remain. Grouped pages requested via the standalone alias redirect to the group URL.
- Versioned `/page-assets/{pageId}/v/{version}/{assetPath}` serves prepared assets. Grouped relative paths, `/page-assets/{pageId}/{assetPath}` and legacy `/custom-pages/{pageId}/{assetPath?}` support existing consumers. Legacy index URLs redirect to the Page wrapper.
- `/admin/pages` remains available alongside `/admin/page-groups` and `/admin/custom-pages`.
- Repository public/.htaccess routes legacy custom-pages requests through Laravel **before physical-file checks**. This does not certify live hosting configuration. Non-Apache servers and development-server physical-file shortcuts require private migration/removal or equivalent routing before release.

## Migration and legacy files

The two Custom Page migrations add groups and group/type/file fields. Stabilization adds custom_page_urls and custom_page_file_tasks, and normalizes only already-deleted rows to inactive. All three refuse destructive down operations once Custom Page data is populated. Retain additive schema/data/history for application rollback.

This clean branch contains no unfinished module migrations or database/pending-migrations directory. If a development database previously ran migrations from another feature branch, use a fresh isolated database for validation; do not drop legitimate tables or flags. Reconcile such migration history separately before any approved release. No production migration or data change was performed.

On an approved staging clone:

1. Review migrate:status and back up Page/group/menu records and both disks before normal migration. Review existing source-only role assignments; do not automatically grant pages.* to replace unknown custom-pages permissions.
2. Under maintenance, inventory actual public/custom-pages files, including hidden files and links. Do not execute their content or assume deployment equals Git.
3. `php artisan custom-pages:import-legacy` previews. `php artisan custom-pages:import-legacy --apply --reviewed` validates/copies privately, verifies writes, checks the current Page version before changing references and audits atomically. It never deletes public originals. Unsafe files stop for manual review; failure retains originals/reference.
4. Verify private copies, wrappers/assets, hashes and inactive/deleted denial. Back up and **remove/quarantine physical public originals** or verify the exact serving policy before release. Copying privately alone does not revoke a web server's access to old copies. This is an owner/operator deployment prerequisite.

Legacy references can use guarded compatibility controllers during migration, with sandbox headers. They are not new upload targets. An original physically exposed file remains a hosting concern until removed or correctly routed; the application cannot fix alternate web-server bypasses by inspecting Git.

`php artisan custom-pages:cleanup` previews unreferenced private versions older than 24 hours; `--apply` retries deletion. Referenced versions, including deleted Page references, and recent staging are protected. A private-directory scan covers interruption before journal commit. No public/unknown directory is guessed for deletion. Arrange monitored invocation later if needed; no production cron was configured.

## Rollback and acceptance

Prefer a forward fix. Application rollback requires maintenance, retained schema/history/private files, safe asset routing and sandbox headers. Older main has no uploaded-page/group routing and ignores SoftDeletes; normalized inactive flags prevent automatic republishing of deleted rows, but operators must review all active/uploaded content before old code resumes. Do not restore unsafe raw rendering or public files for compatibility. Do not run migrate:fresh or destructive down on legitimate data.

Staging acceptance:

- Verify five roles/66 definitions, current sessions/recovery/last-root and no unintended privilege mapping.
- Group/Page CRUD, publication/deactivation, current-child deletion guard, retained deleted children, conflicts, duplicate/history/menu links and legacy URLs.
- WYSIWYG formatting plus HTML/ZIP/type changes; invalid/failed writes, DB/audit/revocation and outer rollback retain originals; orphan/retirement retries work.
- Actual ZIP support, permissions/free space, PHP upload/post/time/memory limits and proxy behavior.
- Actual direct-asset headers and denial on the serving stack; required Safari/Firefox/mobile behavior and multi-page relative resources.
- Existing CMS/staff/public homepage/heroes/branding with approved representative data. Synthetic missing company logos are not production-data or pixel-exact certification.
- Legacy physical-file removal, migration-history reconciliation, backups/rollback and owner review of isolation compatibility/dependency disposition. Hostinger incident recovery remains separate.

## Verification

Clean-branch evidence is outside Git in /tmp/gc-custom-pages-only-* files. The final SHA and CI conclusions are recorded in the replacement Draft PR. Results below are updated from validation of this extraction, not assumed from PR #7.

- Focused Custom Page suite: **50 cases**; final whole-suite evidence includes deletion-flag assertions and earlier main regressions.
- Full Laravel suite: **285 passed / 2,233 assertions locally**; existing staff/RBAC/session/publishing regressions are included. Final-head CI is recorded separately in the PR.
- **Nine existing staff browser groups** and **six new Custom Page browser groups** passed using synthetic accounts/fake mail and blocked external requests. Actual local CSS/JS and isolation boundaries are exercised; screenshots cover desktop/mobile and public hero smoke.
- Production Vite build, route/Blade caching and clear, targeted Pint, whitespace and actionlint passed. Local Composer, npm and vendored-asset scans report no advisories.
- Scope checks: all 57 unfinished-module source blobs from PR #7 are absent, including three pending migrations. Public/home/hero/style/JS/staff/RBAC/lockfile sources match main. Only the Custom Page navigation destination changes in the shared admin layout.

The workflow retains PHP 8.2/8.3/8.4, mandatory MariaDB scenarios, fail-closed ledgers and a separate dependency scan. It now also runs the custom-page fixture/browser script. No scan suppression, continue-on-error or protection bypass. No dependency versions or lockfiles changed. Current scan results are recorded in the PR; no advisory exception or broad audit is introduced.

The Custom Page browser step retains an independent SQLite database and synthetic staff fixture because existing staff scenarios deliberately revoke Viewer memberships. No revoked privileges are restored and application authorization remains unchanged.

## Correction to the prior static audit

The current browser evidence confirms that Custom Page titles/breadcrumbs render through inherited Blade attributes while the public page-layout components remain byte-identical to audited main. The earlier Phase 3A N05/U16 claim that absent explicit prop forwarding necessarily breaks this path was a mistaken static inference. Treat that proposed correction as superseded for this verified path; do not change the shared layout merely to address it. Historical audit reports remain pinned to their original evidence/scope rather than being silently rewritten.

## Changed-file inventory

All changes below are relative to main; there are no inherited unfinished-module files in this PR.

```text
.github/workflows/tests.yml
app/Console/Commands/CleanupCustomPageFiles.php
app/Console/Commands/ImportLegacyCustomPages.php
app/Http/Controllers/Admin/PageController.php
app/Http/Controllers/Admin/PageGroupController.php
app/Http/Controllers/Frontend/PageController.php
app/Http/Middleware/CmsPermission.php
app/Models/Page.php
app/Models/PageGroup.php
app/Services/CmsPublishing.php
app/Services/CustomPageAssets.php
app/Services/CustomPageUrls.php
config/custom-pages.php
database/migrations/2026_11_18_040632_create_page_groups_table.php
database/migrations/2026_11_18_040703_add_page_group_and_type_to_pages_table.php
database/migrations/2026_11_19_400000_stabilize_custom_page_files_and_urls.php
docs/security/PHASE-3B-CUSTOM-PAGES.md
public/.htaccess
resources/views/admin/page_groups/fields.blade.php
resources/views/admin/page_groups/index.blade.php
resources/views/admin/pages/create.blade.php
resources/views/admin/pages/edit.blade.php
resources/views/admin/pages/form.blade.php
resources/views/admin/pages/index.blade.php
resources/views/frontend/custom-pages/show.blade.php
resources/views/frontend/custom-pages/static.blade.php
resources/views/layouts/admin.blade.php
routes/web.php
tests/Browser/custom-pages-fixture.php
tests/Browser/custom-pages.py
tests/Feature/CustomPages/StabilizationTest.php
```

## Review and release prerequisites

Request focused independent review of the publishing/asset boundary, ZIP validation, rollback/cleanup and URL history. Before release, confirm sandbox compatibility, safe legacy physical-file removal/hosting controls, backups, private import and retained-schema rollback on staging. Public hosting and incident recovery remain separate tasks. No merge, production access or deployment is authorized by this report.
