# Phase 3B — Branch integration and Custom Page stabilization

Date: 19 November 2026 (Asia/Kuala_Lumpur). Working branch: `feature/custom-page-stabilization`.

- Source: `added-new-feature` at `1e077c083b99ba46cf23593c300b6a631abddc5a`.
- Main baseline: `af0d0bcad6a1b00d75429f5be5a21fb0ac4a5e05`.
- Reviewed merge: `c48c9068b9a269ed379e2fe473e42aea44963cf2`.

## Branch reconciliation and conflicts

Created the working branch from the source, then merged main with `--no-ff --no-commit` for inspection and committed that merge. Both histories are retained. **Zero textual conflicts.** No force-push, source-branch rewrite or direct main change. Main adds the Phase 3A audit reports; source already shares the reviewed Phase 2B.6 application baseline.

Semantic conflicts required explicit resolutions:

| Source behavior | Resolution |
|---|---|
| Custom Page writes bypassed main's protected publishing service | Restore CmsPublishing as the mutation boundary. Recheck actor, auth_version, administrator latch, module/publish authority, latest publication state and row locks inside the transaction. |
| Main's public and admin page routes removed | Retain `/page/{slug}` and `/admin/pages` alongside grouped routes. Add historical redirects and transactional local menu URL updates. |
| Separate custom-pages/page-groups permission definitions | Retain main's **66 permissions/five default roles**. Both route families use existing pages.* permissions; no broad unrelated grants or automatic mapping. |
| Raw uploaded documents entered the application through unfinished SEO/Forms helpers | Remove those calls only from active Custom Page rendering. WYSIWYG uses the existing purifier; raw uploads use isolated document responses/iframes. |
| Public extraction and delete-before-store replacement | Private immutable versions, complete validation before switching references, verified writes, commit-aware retirement and recoverable orphan tasks. |
| Unfinished Knowledge routes and unrelated migrations activated | Keep routes/knowledge.php unloaded. Relocate three unchanged unfinished migrations to database/pending-migrations, outside normal discovery. Preserve source for later approved phases. |
| Unrelated service SVG acceptance changed main's upload boundary | Restore main's normal service media validation. Other service behavior remains unchanged. |

**57 unfinished SEO/Forms/Knowledge source blobs are preserved byte-for-byte**, including the relocated migrations. None of those modules is completed or certified reviewed. Homepage/hero markup, public layouts/CSS/JS sources, staff User controller/model, RBAC core/catalog and dependency lockfiles match main byte-for-byte. Custom Page controls use the existing admin theme and bundled TinyMCE.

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

The two source Custom Page migrations add groups and group/type/file fields. Stabilization adds custom_page_urls and custom_page_file_tasks, and normalizes only already-deleted rows to inactive. All three refuse destructive down operations once Custom Page data is populated. Retain additive schema/data/history for application rollback.

Normal migration excludes three unchanged unfinished module migrations now in database/pending-migrations. If a source/development database already applied them, do not drop tables/flags: reconcile migration history during separately approved release preparation. No production migration or data change was performed in this task.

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

Local evidence is outside Git in /tmp/gc-phase3b-* files. Exact final SHA/CI job conclusions are recorded in the Draft PR after pushing; local results are not presented as exact-head CI.

- Focused Custom Page suite: **50 cases**; final whole-suite evidence includes deletion-flag assertions and earlier main regressions.
- Full Laravel suite: **285 passed / 2,228 assertions locally**; existing staff/RBAC/session/publishing regressions are included. Final-head CI is recorded separately in the PR.
- **Nine existing staff browser groups** and **six new Custom Page browser groups** passed using synthetic accounts/fake mail and blocked external requests. Actual local CSS/JS and isolation boundaries are exercised; screenshots cover desktop/mobile and public hero smoke.
- Production Vite build, route/Blade caching and clear, targeted Pint, whitespace and actionlint passed.
- Provenance checks: 57 unfinished blobs unchanged; selected public/home/hero/style/JS/staff/RBAC/lockfile comparisons equal main.

The workflow retains PHP 8.2/8.3/8.4, mandatory MariaDB scenarios, fail-closed ledgers and a separate dependency scan. It now also runs the custom-page fixture/browser script. No scan suppression, continue-on-error or protection bypass. No unrelated advisory fix or new full security audit was attempted; the prior picomatch finding remains subject to current scan evidence and owner policy, not automatic acceptance.

The first CI run exposed a fixture interaction: the existing staff browser scenario intentionally removes all Viewer memberships, so reusing that account for Custom Page checks correctly denies CMS access. The Custom Page browser step now creates its own isolated SQLite database and synthetic staff fixture. It does not restore revoked privileges or weaken application authorization.

## Correction to the prior static audit

The current browser evidence confirms that Custom Page titles/breadcrumbs render through inherited Blade attributes while the shared layout files remain byte-identical to audited main. The earlier Phase 3A N05/U16 claim that absent explicit prop forwarding necessarily breaks this path was a mistaken static inference. Treat that proposed correction as superseded for this verified path; do not change the shared layout merely to address it. Historical audit reports remain pinned to their original evidence/scope rather than being silently rewritten.

## Milestone files

The inventory below is relative to the reviewed source+main merge. The Draft PR also carries pre-existing source work relative to main; it is not claimed to contain only newly written Custom Page code.

```text
M	.github/workflows/tests.yml
A	app/Console/Commands/CleanupCustomPageFiles.php
A	app/Console/Commands/ImportLegacyCustomPages.php
M	app/Http/Controllers/Admin/PageController.php
M	app/Http/Controllers/Admin/PageGroupController.php
M	app/Http/Controllers/Admin/ServiceController.php
M	app/Http/Controllers/Frontend/PageController.php
M	app/Http/Middleware/CmsPermission.php
M	app/Models/Page.php
M	app/Services/CmsPublishing.php
A	app/Services/CustomPageAssets.php
A	app/Services/CustomPageUrls.php
A	config/custom-pages.php
M	config/rbac.php
M	database/migrations/2026_11_18_040632_create_page_groups_table.php
M	database/migrations/2026_11_18_040703_add_page_group_and_type_to_pages_table.php
A	database/migrations/2026_11_19_400000_stabilize_custom_page_files_and_urls.php
R100	database/migrations/2026_11_19_100000_create_seo_management_tables.php	database/pending-migrations/2026_11_19_100000_create_seo_management_tables.php
R100	database/migrations/2026_11_19_200000_create_custom_forms.php	database/pending-migrations/2026_11_19_200000_create_custom_forms.php
R100	database/migrations/2026_11_19_300000_create_knowledge_center_tables.php	database/pending-migrations/2026_11_19_300000_create_knowledge_center_tables.php
M	public/.htaccess
A	resources/views/admin/page_groups/fields.blade.php
M	resources/views/admin/page_groups/index.blade.php
M	resources/views/admin/pages/create.blade.php
M	resources/views/admin/pages/edit.blade.php
A	resources/views/admin/pages/form.blade.php
M	resources/views/admin/pages/index.blade.php
M	resources/views/frontend/custom-pages/show.blade.php
M	resources/views/frontend/custom-pages/static.blade.php
M	routes/web.php
A	tests/Browser/custom-pages-fixture.php
A	tests/Browser/custom-pages.py
A	tests/Feature/CustomPages/StabilizationTest.php
A	docs/security/PHASE-3B-CUSTOM-PAGES.md
```

## Preserved unfinished source inventory

The following 57 source blobs are unchanged from added-new-feature; the three migrations are relocated without content changes. Other inherited Custom Page schema/model/UI and admin styling changes are reviewed within this milestone.

```text
app/Http/Controllers/Forms/AdminFormController.php
app/Http/Controllers/Forms/PublicFormController.php
app/Http/Controllers/Forms/RecaptchaController.php
app/Http/Controllers/Forms/SubmissionController.php
app/Http/Controllers/Knowledge/ArticleAdminController.php
app/Http/Controllers/Knowledge/AssetController.php
app/Http/Controllers/Knowledge/CategoryAdminController.php
app/Http/Controllers/Knowledge/FaqAdminController.php
app/Http/Controllers/Knowledge/FeedbackAdminController.php
app/Http/Controllers/Knowledge/FeedbackController.php
app/Http/Controllers/Knowledge/PublicController.php
app/Http/Controllers/Seo/AdminController.php
app/Http/Controllers/Seo/DiscoveryController.php
app/Http/Middleware/PrivateFormAdmin.php
app/Http/Middleware/SeoHeaders.php
app/Http/Requests/Forms/SaveFormsRequest.php
app/Http/Requests/Knowledge/CategoryRequest.php
app/Http/Requests/Knowledge/ContentRequest.php
app/Jobs/SendFormDelivery.php
app/Models/CustomForm.php
app/Models/Faq.php
app/Models/FormField.php
app/Models/FormSubmission.php
app/Models/KnowledgeArticle.php
app/Models/KnowledgeAsset.php
app/Models/KnowledgeCategory.php
app/Models/KnowledgeFeedback.php
app/Models/RecaptchaSetting.php
app/Models/RegistrationSetting.php
app/Models/SeoEntry.php
app/Models/SeoSetting.php
app/Services/Forms/CmsFormBlocks.php
app/Services/Forms/FieldSchema.php
app/Services/Forms/Recaptcha.php
app/Services/Forms/Submission.php
app/Services/Knowledge/CategoryTree.php
app/Services/Knowledge/FaqSections.php
app/Services/Knowledge/Highlight.php
app/Services/Knowledge/Media.php
app/Services/Knowledge/Publishing.php
app/Services/Knowledge/RelatedContent.php
app/Services/Knowledge/RichContent.php
app/Services/Knowledge/Search.php
app/Services/Security/SecuritySettings.php
app/Services/Seo/CmsDocument.php
app/Services/Seo/ContactConversions.php
app/Services/Seo/ContentCatalog.php
app/Services/Seo/FaqContent.php
app/Services/Seo/MetadataText.php
app/Services/Seo/SeoDiagnostics.php
app/Services/Seo/SeoManager.php
app/Services/Seo/SocialImage.php
app/Services/Seo/StructuredData.php
database/pending-migrations/2026_11_19_100000_create_seo_management_tables.php
database/pending-migrations/2026_11_19_200000_create_custom_forms.php
database/pending-migrations/2026_11_19_300000_create_knowledge_center_tables.php
routes/knowledge.php
```

## Decisions and remaining limits

Owner review is required for the sandbox compatibility contract, deferred-migration release packaging and legacy public-file removal/hosting controls. SEO, Forms and Knowledge Center remain unfinished. Other Phase 3A shared-site defects are not silently completed here. Request focused independent review of the publishing/asset boundary, archive validation, rollback/cleanup and URL history at the final commit.

Keep one Draft PR targeting main. No merge, deploy, production access, real email, force-push or source-branch rewrite occurred. Repository remediation does not certify production recovery.

## Complete PR file inventory against main

This includes inherited source work, the milestone corrections and this report. Preserved unfinished code is not represented as completed functionality.

```text
M	.github/workflows/tests.yml
A	app/Console/Commands/CleanupCustomPageFiles.php
A	app/Console/Commands/ImportLegacyCustomPages.php
M	app/Http/Controllers/Admin/PageController.php
A	app/Http/Controllers/Admin/PageGroupController.php
A	app/Http/Controllers/Forms/AdminFormController.php
A	app/Http/Controllers/Forms/PublicFormController.php
A	app/Http/Controllers/Forms/RecaptchaController.php
A	app/Http/Controllers/Forms/SubmissionController.php
M	app/Http/Controllers/Frontend/PageController.php
A	app/Http/Controllers/Knowledge/ArticleAdminController.php
A	app/Http/Controllers/Knowledge/AssetController.php
A	app/Http/Controllers/Knowledge/CategoryAdminController.php
A	app/Http/Controllers/Knowledge/FaqAdminController.php
A	app/Http/Controllers/Knowledge/FeedbackAdminController.php
A	app/Http/Controllers/Knowledge/FeedbackController.php
A	app/Http/Controllers/Knowledge/PublicController.php
A	app/Http/Controllers/Seo/AdminController.php
A	app/Http/Controllers/Seo/DiscoveryController.php
M	app/Http/Middleware/CmsPermission.php
A	app/Http/Middleware/PrivateFormAdmin.php
A	app/Http/Middleware/SeoHeaders.php
A	app/Http/Middleware/VerifyPublicCaptcha.php
A	app/Http/Requests/Forms/SaveFormsRequest.php
A	app/Http/Requests/Knowledge/CategoryRequest.php
A	app/Http/Requests/Knowledge/ContentRequest.php
A	app/Jobs/SendFormDelivery.php
A	app/Models/CustomForm.php
A	app/Models/Faq.php
A	app/Models/FormField.php
A	app/Models/FormSubmission.php
A	app/Models/KnowledgeArticle.php
A	app/Models/KnowledgeAsset.php
A	app/Models/KnowledgeCategory.php
A	app/Models/KnowledgeFeedback.php
M	app/Models/Page.php
A	app/Models/PageGroup.php
A	app/Models/RecaptchaSetting.php
A	app/Models/RegistrationSetting.php
A	app/Models/SeoEntry.php
A	app/Models/SeoSetting.php
M	app/Services/CmsPublishing.php
A	app/Services/CustomPageAssets.php
A	app/Services/CustomPageUrls.php
A	app/Services/Forms/CmsFormBlocks.php
A	app/Services/Forms/FieldSchema.php
A	app/Services/Forms/Recaptcha.php
A	app/Services/Forms/Submission.php
A	app/Services/Knowledge/CategoryTree.php
A	app/Services/Knowledge/FaqSections.php
A	app/Services/Knowledge/Highlight.php
A	app/Services/Knowledge/Media.php
A	app/Services/Knowledge/Publishing.php
A	app/Services/Knowledge/RelatedContent.php
A	app/Services/Knowledge/RichContent.php
A	app/Services/Knowledge/Search.php
A	app/Services/Security/SecuritySettings.php
A	app/Services/Seo/CmsDocument.php
A	app/Services/Seo/ContactConversions.php
A	app/Services/Seo/ContentCatalog.php
A	app/Services/Seo/FaqContent.php
A	app/Services/Seo/MetadataText.php
A	app/Services/Seo/SeoDiagnostics.php
A	app/Services/Seo/SeoManager.php
A	app/Services/Seo/SocialImage.php
A	app/Services/Seo/StructuredData.php
A	config/custom-pages.php
A	database/migrations/2026_11_18_040632_create_page_groups_table.php
A	database/migrations/2026_11_18_040703_add_page_group_and_type_to_pages_table.php
A	database/migrations/2026_11_19_400000_stabilize_custom_page_files_and_urls.php
A	database/pending-migrations/2026_11_19_100000_create_seo_management_tables.php
A	database/pending-migrations/2026_11_19_200000_create_custom_forms.php
A	database/pending-migrations/2026_11_19_300000_create_knowledge_center_tables.php
A	docs/security/PHASE-3B-CUSTOM-PAGES.md
M	public/.htaccess
M	resources/css/admin.css
A	resources/views/admin/page_groups/fields.blade.php
A	resources/views/admin/page_groups/index.blade.php
M	resources/views/admin/pages/create.blade.php
M	resources/views/admin/pages/edit.blade.php
A	resources/views/admin/pages/form.blade.php
M	resources/views/admin/pages/index.blade.php
A	resources/views/frontend/custom-pages/show.blade.php
A	resources/views/frontend/custom-pages/static.blade.php
M	resources/views/layouts/admin.blade.php
A	routes/knowledge.php
M	routes/web.php
A	tests/Browser/custom-pages-fixture.php
A	tests/Browser/custom-pages.py
A	tests/Feature/CustomPages/StabilizationTest.php
```
