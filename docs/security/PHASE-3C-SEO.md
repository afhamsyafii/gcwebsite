# Phase 3C — SEO Management

Date: 19 November 2026 (Asia/Kuala_Lumpur). Branch: `feature/seo-management`.

Base: `c951d487a78386669f1b012b45de03950024f6a4` (main including merged PR #8). Reference: added-new-feature at `1e077c083b99ba46cf23593c300b6a631abddc5a`. This is an extraction/adaptation, not a merge of the reference branch.

## Scope and reuse

Reused the reference MetadataText and SeoDiagnostics helpers and SEO JSON model shape. Adapted ContentCatalog, SeoManager, SocialImage, StructuredData and DiscoveryController to actual Gold-Cheers fields/routes, the protected Custom Page storage architecture and the approved corporate origin. Replaced reference admin writes with transactional authorization/auditing and completed the missing admin views.

No Custom Forms or Knowledge Center controllers, models, middleware, routes, services or migrations are included. The reference can_manage_seo flag, raw CmsDocument head/body injection, FAQ/Knowledge helpers, IndexNow submission/key, analytics/conversion features and automatic canonical redirect are not imported. No dependency, permission catalog, role assignment, user schema, password/session service or Custom Page publishing/storage change.

## Administration and access

SEO Management appears in the existing admin navigation. The searchable, paginated catalog displays public URLs, resolved metadata, robots state, sitemap eligibility, image/description/canonical health notices and an edit action. Health notices are editorial guidance, not a ranking guarantee.

Global settings persist website/default metadata, approved domain, existing public social image, organization/logo, HTTPS social profiles, Google/Bing verification values, index/follow controls and sitemap enablement/file size. Page overrides support title/description, corporate canonical, Open Graph title/description/image, index/follow/sitemap switches and context-appropriate structured-data types. Blank overrides restore defaults.

Uses existing **settings.view** for catalog/global read and **settings.update** for edit/write, always behind auth and can:admin. Five roles and 66 permissions remain unchanged. Super Admin and Administrator retain their existing settings authority; Editor/Author/Viewer do not gain SEO access. Custom roles with settings.view can read without editing. No legacy can_manage_seo flag is consulted or migrated.

Writes enter Rbac::mutate, lock/reload the current actor and authentication epoch, reauthorize, check a content-version token against the locked SEO record, save and append an audit event in one transaction. Stale forms return 409; revocation fails authentication/authorization. Audit records contain field names, not verification values or arbitrary metadata. Audit failure rolls back persistence. Existing session revocation mechanisms are unchanged.

## Actual public coverage

Eligible static pages: `/`, `/about-us`, `/contact-us`, `/services`, `/software-solutions`. Service details require a valid slug and actual visible service content; the existing public Service feature has no publication flag. Custom Pages must be active, not deleted, have valid route slugs and renderable WYSIWYG content or a validated accessible private/legacy index document.

**Insights and Careers are excluded**: current main's Insight detail controller is a stub, its detail view is empty and both listing views are placeholders. No record URLs or JobPosting/Article claims are invented. Their existing public placeholders remain unchanged, receive noindex/nofollow and have no canonical or JSON-LD. Completing those unrelated public features is outside this milestone.

The shared public head emits one title, description, robots meta, canonical, Open Graph/Twitter set, verification values and JSON-LD graph. Defaults use Gold-Cheers, not the reference brand. Unknown/noneligible pages are nonindexable. Marketing tracking parameters canonicalize to the clean page; unknown/search/filter parameters are noindex variants. Old Custom Page aliases canonicalize to the current grouped/standalone URL; historical redirects and menu behavior remain owned by the unchanged Custom Page implementation. Explicit alternate corporate canonicals are omitted from the sitemap and flagged for editorial review, including after URL changes.

Only the head and absent-company fallbacks change in shared public views. Existing company records are not created or rewritten by rendering. Homepage/hero, CSS, JavaScript and public assets are unchanged. Empty-database fallbacks use unsaved models and preserve the existing appearance when data exists.

## Security and discovery

Canonical origin is fixed to `https://goldcheers.com.my`, independent of Host headers, APP_URL and legacy database domains. Input validation rejects other origins, credentials, ports, queries/fragments, encoded/traversal/ambiguous paths. Output revalidates legacy canonical/image/profile/verification/schema values. Social images must be existing public raster files under corporate /img/ or /storage/, within realpath roots and 10 MB; SVG, external URLs, private page assets and server-side network fetching are excluded. Image dimensions and small-image warnings are supported.

JSON-LD permits WebPage, context-appropriate AboutPage/ContactPage/CollectionPage and Service types, plus Organization/WebSite/BreadcrumbList. It accepts no arbitrary schema JSON or scripts. Values are plain text/validated URLs; JSON encoding escapes HTML delimiters. Verification fields accept provider token values, not HTML tags.

`/sitemap.xml` emits a urlset or sitemap index with `/sitemap-{part}.xml`. Settings allow 1–5,000 URLs/file. It includes only eligible, indexable, sitemap-enabled records with their own canonical and excludes drafts, deleted/missing/invalid files, alternate canonicals, private documents, admin, assets and unavailable modules. Global noindex yields an empty sitemap; disabling the sitemap returns 404 and removes the robots sitemap declaration. Catalog enumeration is intended for the current corporate inventory; large inventories need load testing and potentially precomputed/streamed discovery.

`/robots.txt` is generated from current settings, with private and unavailable prefixes disallowed. The old static public/robots.txt is removed; Apache discovery rewrites precede physical-file checks. Robots are crawler guidance, never an access-control mechanism. XML/text responses are nonstored; web HTML receives robots headers and private/no-store cache policy. No DNS change, traffic redirect, external sitemap submission or indexing request occurs.

Uploaded HTML/ZIP metadata is emitted only in the trusted surrounding corporate page. Raw iframe documents/assets get noindex/nofollow. All CSP/sandbox/CORS/referrer/cache protections remain intact; no uploaded head/body/scripts are imported into the application document. Search engines may not index opaque iframe content as ordinary page body; publishers should provide meaningful wrapper metadata rather than weaken isolation.

## Migration, reconciliation and rollback

New migration: `2026_11_19_500000_create_seo_management_tables.php`, adding seo_settings and seo_entries only. No seeders, migrate:fresh, data deletion or unrelated migrations. Before any table creation, existing SEO tables cause an explicit stop with reconciliation guidance. The down migration refuses populated tables.

If a developer/staging database already ran the old reference migration, back it up and compare BOTH tables' columns, JSON validity, indexes, stable references and singleton settings row. Review all values for obsolete branding, invalid domains, images, unknown schema and renamed/missing routes. Do not drop/recreate tables or infer permissions from can_manage_seo; any old flag is ignored. An authorized operator must reconcile schema differences additively and record the new migration as satisfied only after equivalence is verified. Partial DDL failures on MySQL/MariaDB can leave one table behind: stop and reconcile under maintenance; do not blindly rerun or delete it. This procedure is documented, not executed against an existing deployment.

Deploy only after staging review/backups. Apply migrations before serving the new code, rebuild caches/assets and verify actual public routing/headers, including removal of stale physical robots/sitemap files or equivalent front-controller handling. Prefer forward fixes; application rollback retains SEO schema/data, restores the prior application/static discovery file and clears caches under maintenance. Do not roll back populated schema or lose SEO overrides.

## Validation

- Focused SEO tests: **46 passed / 260 assertions locally**.
- Full Laravel suite: **331 passed / 2,523 assertions locally**; includes existing account/RBAC/session/Custom Page regressions.
- Six SEO browser workflow groups: **passed locally**, including global/page UI, canonical rejection, actual public HTML/JSON-LD, XML/text discovery, mobile settings, Viewer denial and opaque-frame behavior. External requests are blocked and mail is fake. Exact-head CI also retains nine staff and six Custom Page workflows, PHP 8.2/8.3/8.4 and 45 MariaDB baseline scenarios.
- Production build, route/Blade cache, targeted Pint, actionlint, whitespace and dependency scan results are recorded in the Draft PR. No gate is weakened. The browser job timeout becomes 15 minutes to accommodate its third isolated workflow suite; the other gates/timeouts remain unchanged.
- New SEO stale-write/revocation/audit tests use isolated SQLite. Existing MariaDB suites verify baseline RBAC/publishing/staff integration, not a dedicated new SEO two-connection concurrency proof.

## Staging acceptance and limitations

Review actual corporate defaults, descriptions, image dimensions, social profiles and provider verification ownership. Review every eligible route and every intentional alternate canonical. Confirm public sitemap/XML content and robots response at the real hosting layer, approved-origin metadata, cache behavior, private-file exclusion, retained sandbox headers and required browser behavior. Review legacy SEO table reconciliation, backups and retained-schema rollback if applicable. Google/Bing verification and later submission are separate owner actions; neither is performed automatically.

No production access, deployment, DNS/hosting change or merge. Repository SEO changes do not establish recovery from the separate Hostinger/search-spam incident.

## Modified-file inventory

```text
.github/workflows/tests.yml
app/Http/Controllers/Seo/AdminController.php
app/Http/Controllers/Seo/DiscoveryController.php
app/Http/Middleware/CmsPermission.php
app/Http/Middleware/SeoHeaders.php
app/Models/SeoEntry.php
app/Models/SeoSetting.php
app/Services/Seo/ContentCatalog.php
app/Services/Seo/MetadataText.php
app/Services/Seo/SeoAdministration.php
app/Services/Seo/SeoDiagnostics.php
app/Services/Seo/SeoManager.php
app/Services/Seo/SocialImage.php
app/Services/Seo/StructuredData.php
bootstrap/app.php
config/seo.php
database/migrations/2026_11_19_500000_create_seo_management_tables.php
docs/security/PHASE-3C-SEO.md
public/.htaccess
public/robots.txt
resources/views/admin/seo/edit.blade.php
resources/views/admin/seo/feedback.blade.php
resources/views/admin/seo/index.blade.php
resources/views/admin/seo/settings.blade.php
resources/views/components/front-layout.blade.php
resources/views/frontend/contact.blade.php
resources/views/frontend/services/show.blade.php
resources/views/layouts/admin.blade.php
resources/views/seo/head.blade.php
routes/web.php
tests/Browser/seo-fixture.php
tests/Browser/seo-management.py
tests/Feature/CustomPages/StabilizationTest.php
tests/Feature/Seo/ManagementTest.php
```
