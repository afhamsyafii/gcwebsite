# Phase 3E — Knowledge Center and FAQ Management

## Scope and source

Based on `main` at `4846b76cc3c19f2cf7de272fac2fdfc7c9c75c08` (merged Custom Forms PR #10). Working branch: `feature/knowledge-center-faq`. Only Knowledge-related source was extracted from `added-new-feature` at `1e077c083b99ba46cf23593c300b6a631abddc5a`; that branch was not merged or rewritten.

Reused and adapted the reference models/relationships, category tree validation, parameter-bound search/ranking, related-content selection, request definitions and public controller queries. Replaced its incompatible authorization/storage assumptions with current main's RBAC mutation services, private media handling, HTMLPurifier and SEO catalog. Admin and public screens use the existing theme and bundled TinyMCE. No new Composer/npm packages or lockfile changes.

Implemented article/FAQ create/edit/preview, publication, scheduling, unpublication, archive/soft deletion, ordering, featured selection, categories, related content, safe media, public discovery, suggestions and private feedback administration. Categories support three levels, cycle prevention, images/icons, visibility and counts. Existing slugs remain unchanged when the edit slug is blank; intentional new slugs are validated and unique, including retained records. Intentional Knowledge slug changes do **not** create redirect history: editors must update external links, or keep the existing slug.

## Permissions and security boundary

The catalog now has **90 definitions**, with the existing five default roles retained:

| Group | New permissions |
| --- | --- |
| Articles | `knowledge.view`, `.create`, `.update`, `.publish`, `.delete` |
| Shared management | `knowledge.categories`, `.media`, `.feedback` |
| FAQs | `faqs.view`, `.create`, `.update`, `.publish`, `.delete` |

The migration installs definitions only. It does not synchronize any role, user, `is_admin`, `rbac_managed` or `auth_version`. Fresh default Administrator/Editor/Author/Viewer roles receive no Knowledge/FAQ permissions, and legacy administrator fallback does not grant them. The pre-existing active Super Admin authority remains effective; this is the existing root security boundary, not a new role assignment.

A trusted Super Admin must explicitly review and assign new permissions through existing Role Management. Suggested custom draft-editor role: `dashboard.view`, article/FAQ `view/create/update`, and only needed shared permissions. Add the respective `publish` permission for publication or modification of approved content. `delete` alone cannot unpublish approved content. Media changes require `knowledge.media` plus owner update/category and applicable publication authority. Private asset previews also require owner view/category access. Existing RBAC role changes continue to revoke sessions through `auth_version`.

All new CMS routes require authentication, `can:admin` and a catalogued module permission. Sensitive services acquire the existing singleton RBAC mutex, reload/lock the actor, compare the request's authentication version and recheck current gates. They lock the current content row and reject stale `_version` edits with 409; a newly published/scheduled record requires publishing authority even if the pending request began as a draft edit. Category changes recheck approved descendant articles/FAQs and require their publication permissions. Changing a shared article/FAQ relationship advances the opposite record revision so another open form cannot silently remove the new link. Already-retained archived relationships may remain during unrelated edits, while new archived selections are rejected. The same boundary protects media deactivation and feedback deletion. Content/category/relationship/media changes and their security audit entries commit or roll back together. Audit records contain identifiers/status/version, not article bodies, feedback reasons, upload bytes, passwords or tokens.

The service boundary is the supported writing API. Direct SQL or unreviewed model writes from future code are outside this boundary and require separate review. The global mutex favors correctness and can serialize high volumes of writes/media requests; monitor staging load before scaling.

## Publication and public behavior

`draft`, `published`, `scheduled`, `archived` are explicit states. Public eligibility requires an approved published/scheduled state, `is_public`, a non-null elapsed `published_at`, a non-deleted record and visible category ancestry. All public details, related items, search, suggestions, media and SEO discovery use these shared scopes. Future-dated published records also remain inaccessible. A scheduled record becomes eligible when its approved deadline arrives; no scheduler job or automatic status rewrite is needed.

Dates are interpreted and displayed using `config('app.timezone')` (currently UTC); the editor explicitly labels this timezone. Staging must verify application/database clocks. Hiding an ancestor withdraws all descendant content/media, without deleting records. Archive saves the archived state and soft-deletes the record, retaining relationships, feedback, private files and uniqueness. The list shows retained records; restoring a soft-deleted item is a future reviewed maintenance workflow rather than an unguarded restore endpoint.

Public routes include `/knowledge-center`, `/knowledge-center/{slug}`, `/knowledge-center/category/{slug}`, `/knowledge-center/search`, `/knowledge-center/search/suggestions`, `/faqs`, `/faqs/{slug}` and guarded `/knowledge-center/media/{id}`. Search uses escaped, bound LIKE expressions and a fixed-column union suitable for SQLite and MariaDB; suggestions return relative URLs and use DOM `textContent`. Search/suggestions are rate-limited to 60/minute; feedback to 10/minute. Search is nonindexable. New screens use scoped Knowledge CSS/JS; existing homepage, heroes, public theme sources and branding remain unchanged.

Feedback requires CSRF and current public eligibility, stores an HMAC of a random session key (not IP/user agent/email), and retains the first vote for each item/session. It does not provide identity-level duplicate prevention; clearing cookies permits another vote. Optional reasons are private to explicitly authorized feedback administrators, with a visitor notice not to include personal information. Helpful counts are shown on eligible details and drive a homepage section only when positive feedback exists; administration shows filtered helpful/not-helpful totals.

## Rich text, FAQ reuse and SEO

Both write and legacy-read paths apply the existing HTMLPurifier allowlist. Approved headings, paragraphs, tables, lists, links and code blocks remain; scripts, event handlers, unsafe schemes and editor iframes are removed. Inline images must use guarded Knowledge media URLs. PHP/Blade-like text is never passed to Blade evaluation. Arbitrary uploaded HTML/JS is not supported in this module.

Explicit standalone paragraph markers:

- `<p>[[faq:approved-faq-slug]]</p>`
- `<p>[[faq-category:visible-category-slug]]</p>` (up to 20 eligible FAQs per marker)

These work in WYSIWYG Custom Pages alongside existing `[[form:slug]]` markers; Knowledge article bodies also support FAQ markers. Expansion is a single pass: inserted answers are not recursively interpreted, and no FAQs are automatically inserted on unrelated pages. Static uploaded Custom Pages keep their reviewed sandbox. Forms' marker constant, noindex behavior and private storage/mutation services are preserved.

Existing SEO Management lists eligible Knowledge categories/articles/FAQs and the two landing pages. Authorized settings managers can edit metadata, canonical/OG/indexing/sitemap settings and allowed schema overrides through the existing protected SEO workflow; eligible article/FAQ edit forms link to it. Draft content uses title/excerpt defaults and does not accept an SEO write payload that could bypass `settings.update`.

Canonical origin remains `https://goldcheers.com.my`. Structured data includes Knowledge breadcrumbs and Article/TechArticle where appropriate. FAQ schema describes answers actually included in the rendered detail/list/category/explicit-marker section, using the same eligibility and pagination/filter ordering. It does not advertise hidden FAQ records. Social images accept only checked existing public corporate rasters, including currently eligible unrestricted Knowledge images; no remote fetches. Stored SEO overrides become ineffective for public discovery while their content/image becomes ineligible, and are retained for later authorized publication. Search indexing and Google rich-result eligibility are separate external decisions.

## Private media and failure recovery

New local private disk `knowledge_uploads`: `storage/app/knowledge-private`. No public symlink. Images: matching extension/MIME JPEG/PNG/WebP, 5 MB, at most 6000 pixels per side and 20 megapixels. Documents: PDF/plain text, 10 MB each; at most five attachments and 30 MB combined per request. Images may also be attachments. No SVG, executable, HTML, ZIP or office document upload types are accepted here.

Files receive generated UUID paths. A durable staging journal precedes writing; bytes are read back and SHA-256 verified before attachment. The current preparation and file size are rechecked in the protected attachment boundary. A failed write, validation, authorization, stale version or audit insertion preserves existing database references and files. Successful featured-image replacement demotes the previous image to an attachment so previously embedded URLs remain intact. Explicit media deactivation requires owner/version/publishing checks and retains historical bytes while denying delivery.

Public delivery rechecks current ownership/eligibility under the same security mutex; restricted/inactive/ambiguous-owner media returns 404. Paths are allowlisted, segment symlinks rejected and real-path containment checked. Documents download as attachments. Responses use fixed MIME, nosniff, CSP sandbox, private/no-store, no-referrer and noindex headers. Administration previews require a current authenticated epoch and appropriate media/owner permission. Form documents and Custom Page storage are unchanged.

Interrupted preparations may leave private, unreferenced files. Preview `php artisan knowledge:cleanup-media`; only after reviewing its output run `php artisan knowledge:cleanup-media --apply`. It considers preparations/files older than 24 hours, retains every database-referenced file (including historical/inactive assets), and serializes deletion against attachment. Cleanup failures retain the journal for retry. This is not a historical-media purge command. Back up the entire private directory and database together.

## Migration, reconciliation and rollback

No deployment or production database operation was performed.

1. Review the draft diff and CI, then take and verify a database/private-storage backup in the separately authorized staging/deployment process.
2. Inspect migration history and `SHOW CREATE TABLE` for all eight Knowledge tables before migration: categories, articles, FAQs, two relationship pivots, assets, feedback and asset stages. Review available filesystem space and private directory permissions.
3. On a baseline without these tables, run normal additive `php artisan migrate --force` in staging. No data seed or sample publication is included. Existing roles/settings/forms/pages are preserved.
4. If **any** table already exists, the migration fails before creating/changing a table. Do not drop/recreate tables, use `migrate:fresh`, or simply mark the migration complete. A separately reviewed reconciliation must compare columns/indexes/FKs, preserve IDs/relationships/data, add missing versions and asset journal/FAQ owner/restriction columns, migrate existing files to verified private paths, and review legacy publication/visibility/ownership. Retain old paths until copy verification and reference cutover succeeds. Review any legacy per-record SEO separately before importing it through existing SEO authorization.
5. MySQL DDL is not globally transactional. A failure partway through first creation can leave partial tables even though migration history was not recorded. Resolve under maintenance from the verified backup or an explicit data-preserving schema reconciliation, then retry; the preflight intentionally blocks blind retries.
6. After migration, explicitly assign reviewed new permissions, reauthenticate changed accounts, validate the clock/timezone and public eligibility/media before enabling navigation/content. No CMS data is published automatically.
7. Prefer application rollback with additive schema/private files retained. Old code ignores the new tables; stop new module writes and remove new public menu links/markers during an authorized rollback. Keep all backups and historical files. Old code will not render FAQ markers.
8. Migration `down()` refuses to drop **any populated module table**, including journal/pivots, before dropping anything. Only an empty-module rollback can remove tables. Permission definitions are deliberately retained rather than cascading away assignments/audit history. Any populated-data removal requires a separate approved export/retention plan.

## Validation and acceptance

Focused and full Laravel results, browser results and real MariaDB evidence are recorded below. PHP 8.2/8.3/8.4 functional CI, existing runner negative controls, the existing 45 MariaDB scenarios, all prior browser suites and a new mandatory twelve-scenario Knowledge suite remain required. The new concurrency ledger is checked for exact commit, exact scenario identities/count, zero skips and zero failures. No CI gates, scanners, protection settings or acceptance exceptions were weakened.

New real-transaction scenarios cover each article/FAQ draft race, stale-root edit, revoked session and row lock acquired independently of the RBAC mutex, plus competing category cycles, category visibility after concurrent publication and stale opposite-side editors after shared article/FAQ link changes. Local MariaDB 11.4.13 ran at REPEATABLE-READ using independent PHP workers and observed lock-attempt barriers; SQLite tests are not claimed as MariaDB lock evidence.

Staging acceptance: restore a representative **sanitized** backup, reconcile any old Knowledge tables explicitly, verify private media paths/no public symlink, assign least-privilege roles, exercise scheduled publication and ancestor hiding through details/search/media/sitemap, test rich text and explicit FAQ+Form reuse, verify metadata/schema and responsive pages, test stale/revoked writers and failed replacement recovery, rehearse application rollback with preserved data, and monitor latency/storage/feedback volume. Verify production-specific hosting/cache/queue/database configuration separately before a separately authorized deployment. This work does not establish Hostinger incident recovery or production cleanliness.

## Results

- Complete local Laravel suite, PHP 8.4.24: **403 passed / 3,338 assertions**, including 30 new Knowledge cases; 176.77 seconds. Tests use isolated SQLite, synthetic data and fake/private disks.
- Seven new Knowledge Playwright workflows and six existing SEO workflows passed on Chromium, desktop 1440px and mobile 390px. Safe screenshots/PASS summaries were captured locally; CI retains the same workflows together with prior Staff/Custom Page/SEO/Forms evidence. Synthetic fixture company logos are intentionally unconfigured, so their missing images are not a changed production asset.
- Twelve new MariaDB 11.4.13 concurrency scenarios: expected/executed/passed **12/12/12**, failed/skipped **0/0**, REPEATABLE-READ, separate connections and real held transactions. The local run was before commit; exact-head proof is mandatory in CI.
- Composer, npm and vendored TinyMCE 8.10.2 advisory scans: **zero advisories** at assessment time. Lockfiles/dependency versions unchanged; future advisories still gate CI.
- Production Vite build passed. Route cache, Blade cache, PHP lint/Pint, JavaScript syntax, workflow actionlint and fail-closed runner controls passed.
- Existing homepage/hero/public layout/style/JS source, User Management/account recovery, Custom Page asset/publishing services and Forms private-file/mutation services have no diff. The only Forms integration is the explicit FAQ marker dispatch in its existing rich-content rendering service; integration and prior regression tests pass.
- GitHub PHP matrix, the three prior MariaDB suites, all prior browser workflows and exact-head new concurrency verification must pass on the draft PR before merge. CI status should be read from the PR's actual head, not inferred from this local evidence.

No production testing, real mail, deployment or incident-recovery claim. Independent code review and the staging acceptance checks remain required before deployment.

## Modified-file inventory

69 files; complete inventory of module additions and necessary shared integrations:

```text
.github/workflows/tests.yml
app/Console/Commands/CleanupKnowledgeMedia.php
app/Http/Controllers/Knowledge/ArticleAdminController.php
app/Http/Controllers/Knowledge/AssetController.php
app/Http/Controllers/Knowledge/CategoryAdminController.php
app/Http/Controllers/Knowledge/ContentAdminController.php
app/Http/Controllers/Knowledge/FaqAdminController.php
app/Http/Controllers/Knowledge/FeedbackAdminController.php
app/Http/Controllers/Knowledge/FeedbackController.php
app/Http/Controllers/Knowledge/PublicController.php
app/Http/Controllers/Seo/AdminController.php
app/Http/Middleware/CmsPermission.php
app/Http/Requests/Knowledge/CategoryRequest.php
app/Http/Requests/Knowledge/ContentRequest.php
app/Models/Faq.php
app/Models/KnowledgeArticle.php
app/Models/KnowledgeAsset.php
app/Models/KnowledgeCategory.php
app/Models/KnowledgeFeedback.php
app/Security/Rbac.php
app/Services/Forms/CmsFormBlocks.php
app/Services/Knowledge/Access.php
app/Services/Knowledge/Categories.php
app/Services/Knowledge/CategoryTree.php
app/Services/Knowledge/FaqSections.php
app/Services/Knowledge/Media.php
app/Services/Knowledge/Publishing.php
app/Services/Knowledge/RelatedContent.php
app/Services/Knowledge/RichContent.php
app/Services/Knowledge/Search.php
app/Services/Seo/ContentCatalog.php
app/Services/Seo/SocialImage.php
app/Services/Seo/StructuredData.php
config/filesystems.php
config/rbac.php
database/migrations/2026_11_19_700000_create_knowledge_center.php
docs/security/PHASE-3E-KNOWLEDGE.md
public/css/knowledge.css
public/js/knowledge.js
resources/views/admin/knowledge/categories.blade.php
resources/views/admin/knowledge/category-form.blade.php
resources/views/admin/knowledge/edit.blade.php
resources/views/admin/knowledge/feedback.blade.php
resources/views/admin/knowledge/index.blade.php
resources/views/admin/knowledge/navigation.blade.php
resources/views/knowledge/article.blade.php
resources/views/knowledge/breadcrumbs.blade.php
resources/views/knowledge/cards.blade.php
resources/views/knowledge/category.blade.php
resources/views/knowledge/faq-section.blade.php
resources/views/knowledge/faq.blade.php
resources/views/knowledge/faqs.blade.php
resources/views/knowledge/feedback.blade.php
resources/views/knowledge/index.blade.php
resources/views/knowledge/nav.blade.php
resources/views/knowledge/search-form.blade.php
resources/views/knowledge/search.blade.php
resources/views/layouts/admin.blade.php
routes/knowledge.php
routes/web.php
tests/Browser/knowledge-fixture.php
tests/Browser/knowledge-management.py
tests/Browser/seo-management.py
tests/Feature/CustomPages/StabilizationTest.php
tests/Feature/Forms/ManagementTest.php
tests/Feature/Knowledge/KnowledgeManagementTest.php
tests/Feature/Seo/ManagementTest.php
tests/Integration/knowledge-concurrency.php
tests/Support/ConcurrencyScenarios.php
```
