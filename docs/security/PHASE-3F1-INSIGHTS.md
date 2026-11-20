# Phase 3F.1 — Insights and Company News public frontend

## Implementation and compatibility

Branch `feature/insights-public-frontend` starts from `main` at `182e6e9` (merged Knowledge Center/FAQ PR #11). No merge from `added-new-feature`, new package, migration, permission definition or seed data is included.

The actual Insight schema is reused: `uuid`, `category_id`, nullable author text, title, unique slug, rich content, nullable featured-image path, `draft/published/archived` status, nullable `published_at`, `view_count`, `meta_title`, `meta_description`, and timestamps. Categories and tags have **names and IDs, not slug fields**; the existing pivot provides article tags. There is no featured flag, excerpt column, soft-delete column or scheduling interface.

`GET /insights` now uses the frontend controller with eager-loaded category/tags, 12-item server pagination, deterministic publication-date/ID ordering, validated category and keyword filters, safely escaped bound LIKE search, empty states and cards. A clearly labelled **Latest insight** spotlight uses the newest eligible article on the unfiltered first page; it does not pretend to represent an editor-assigned featured flag. Excerpts are derived as plain text without changing stored content. Category filters use existing IDs. Tags display as labels without inventing tag URLs.

`GET /insights/{slug}` now renders HTML through a dedicated frontend view, with the existing public layout, breadcrumb trail, publication date, author text, category/tags, verified featured image/fallback, rich content, related eligible articles and a back link. It does not call the CMS JSON action. Existing public route names and slugs remain unchanged.

The original HTMLPurifier-backed content accessor sanitizes both new and legacy HTML. Scripts, event handlers and unsafe URL schemes are removed; content is never compiled as Blade/PHP. Metadata and ordinary text use existing safe plain-text/escaped rendering. No FAQ/Form expansion or executable uploaded-page rendering was added to Insights.

Homepage, hero, shared breadcrumb/CTA, header/footer, public font/theme and JavaScript sources have no diff. New CSS is loaded only by the Insights views. Screens were checked at 1440px, 768px and 390px with keyboard controls. The synthetic fixture omits a company logo; missing fixture logos do not represent an edited production branding asset.

The administrative editor, category/tag workflows, uploads, RBAC catalog (90 definitions/five default roles), account recovery and protected `CmsPublishing` service are preserved. The only admin changes are a link from the existing reader to an eligible public article and removal of visitor-count side effects from the existing authenticated CMS JSON reader. Its JSON response and protected route remain available.

## Publication and legacy data

A single `Insight::published()` query scope is reused by listing, details, keyword/category filtering, related articles, eligible category options, view counting and SEO discovery. It requires `status=published`, a nonfuture publication timestamp (or a legacy null timestamp), a usable title/body and a safe single-segment slug. Unsafe legacy slugs are excluded instead of rewritten. Missing, hard-deleted, draft, archived and future-dated articles return 404 at public detail URLs and cannot appear in discovery.

Legacy published records with null `published_at` remain available, with `created_at` used only as a display/schema/order fallback. Existing date values and CMS model attribute types are preserved. No timestamp backfill, automatic status transition, scheduling UI, mass publication or content cleanup runs. Future-dated published records are withheld conservatively until the persisted date; this is not a new scheduling workflow. Date display uses the application timezone (currently UTC).

Current CMS deletion is a hard delete because the existing schema/model do not implement soft deletion. This PR does not change deletion semantics. Reconcile production schema drift separately before deployment; repository inspection is not production database verification.

## Images

The current public upload workflow remains unchanged. Rendering accepts existing `insights/{filename}` paths and equivalent `/storage/insights/{filename}` or canonical HTTPS corporate URLs. Validation rejects remote hosts, unsafe schemes, query/fragment payloads, traversal, encoded traversal and linked path segments; it checks local containment, existence, raster extension/MIME and actual dimensions through the existing social-image validator. No remote image fetch is performed.

Listing images have decorative empty alt text beside an accessible title link; detail images use the article title. Dimensions/aspect ratios stabilize layout, card images load lazily, and invalid/missing media uses a branded CSS fallback without deleting or rewriting data. The same verified image supplies Open Graph/Twitter metadata; existing valid SEO image overrides keep precedence.

**Existing public-disk images remain public files.** Unpublishing an Insight removes article/discovery access but does not revoke an already-public static image URL or external cached copies. This PR does not privatize legacy image storage or change other modules' media protections. Any production public-asset incident investigation remains separate.

## SEO integration

The existing SEO catalog now includes the Insights landing page and eligible `insight:{id}` records. Existing settings authorization, validation, canonical origin and override storage are reused. Override precedence is:

1. Existing SEO Management entry overrides.
2. Existing Insight `meta_title` / `meta_description` when valid/nonempty.
3. Article title/derived excerpt, then the existing site defaults.

All text passes existing safe metadata normalization. Canonicals use `https://goldcheers.com.my`. Filter/search/pagination requests inherit current noindex/query handling and a clean canonical. Draft/archived/future/nonexistent records remain outside the catalog and sitemap even if an orphaned SEO entry requests indexing. The landing uses CollectionPage; eligible details support Article/BlogPosting, author, publication/modified dates, verified images and Home → Insights → article breadcrumbs. Existing Twitter/X tags and Open Graph rendering are reused; only Insight OG type becomes `article`.

`updated_at` supplies sitemap lastmod and editorial dateModified; visitor increments do not modify it. Knowledge Center, Forms, Custom Pages and service metadata logic retain their existing branches. The old Insights-placeholder exclusion assertions were replaced with positive landing discovery and explicit absence of unpublished/nonexistent detail URLs. The obsolete Insights robots disallow rule is removed; global indexing switches and all private/Careers exclusions remain effective. Careers remains unimplemented and excluded.

## View counter and concurrency

Only successfully rendered public detail GETs initiate counting. HEAD, listings/search, images/assets and admin preview/read/JSON requests do not count. A bounded per-session map (100 IDs, 30-minute window) reduces reload duplication. It stores IDs/times in the existing server session and adds no IP, user-agent, email, tracking provider or analytics table. It is approximate, not unique-person analytics: different sessions, concurrent first requests sharing a session, bots, expiry or visiting more than 100 distinct articles can add counts.

The model performs a conditional SQL `view_count = view_count + 1` against current public eligibility, using the base query to preserve `updated_at`. Two independent snapshots cannot overwrite each other's increment. If withdrawal commits while the update waits for the row, the counter update is denied; a first-view response then returns 404. Existing editor version tokens exclude view counters and remain valid across concurrent public views. Already-rendered/network-cached public responses cannot be retroactively withdrawn; existing HTML no-store headers remain active.

The new mandatory MariaDB suite uses separate PHP connections, real transactions, held rows and observed attempted-lock barriers:

- Two concurrent views retain both increments without changing editorial lastmod.
- A pending view cannot count an article withdrawn by protected CMS publication logic.
- A protected editor save retains its valid content token after a concurrent view.

The exact-head ledger verifier requires all three cases, zero failures/skips and the expected commit. Existing 57 MariaDB cases and runner negative controls remain required. SQLite tests are not represented as MariaDB lock evidence.

## Validation

Final results are recorded below before commit; exact-head GitHub CI remains authoritative for the PHP 8.2/8.3/8.4 matrix, all prior browser/DB regressions and the new cases. No scanner, failing gate, protection rule or exception policy was weakened.

- 18 focused frontend cases cover public eligibility, legacy dates/slugs, escaped search including numeric `0`, filters, bounded eager loading/pagination, media/fallbacks, legacy XSS sanitization, related articles, view semantics, SEO/sitemap and existing admin/RBAC/stale edits.
- Six new browser workflows passed locally: published discovery, search/filter/pagination, detail/media/SEO/reload counting, desktop/tablet/mobile and keyboard use, existing CMS draft/publish/edit/stale handling, SEO overrides/permissions/archiving. External browser requests are blocked, mail uses array transport, and fixture scripts refuse non-test/nonlocal database contexts.
- Local MariaDB 11.4.13 at REPEATABLE-READ passed all 3 new scenarios, zero failures/skips, using isolated `gc_rbac_*` data. Local evidence precedes commit; the same suite is enforced against the final PR head in CI.
- Composer locked audit, npm audit and the vendored TinyMCE scanner reported zero advisories at assessment time. No lockfile/dependency changes.
- Production Vite build, route cache, Blade compilation, PHP syntax/Pint, workflow actionlint and browser-script syntax checks pass.

## Migration, rollout and rollback

**No migration, backfill or role cutover is required. No production operation was performed.**

Before a separately authorized staging/deployment:

1. Verify the database/private/public-media backup and review actual schema/status/timestamp/slug/media data, including any Hostinger-only customization. Existing `published` records will become discoverable through this completed frontend; review legacy content and metadata before enabling it publicly.
2. Confirm the application's timezone, database SQL mode/driver, public document root, normal `public/storage` mapping and existing Insight image paths. Verify that server-served static robots/sitemap files do not override the application routes. Invalid/remote/missing images fall back; they are not repaired automatically. Only MariaDB 11.4 was directly exercised here; validate the actual deployed database/version in staging.
3. Deploy to isolated staging with dependencies/assets and new `public/css/insights.css`, rebuild normal route/view caches, then exercise approved/null-date/future/draft/archived records, media fallbacks, filters, pagination, SEO overrides/canonicals/sitemap, related content, role restrictions and counter/editor concurrency.
4. Verify real corporate branding/assets/fonts in the representative environment and confirm homepage/hero, Custom Pages sandbox, Forms and Knowledge Center continue to work. Monitor search/query latency and session/counter contention on representative data; LIKE search is not a full-text search service.
5. Existing menu links to `/insights` continue to work; no menu records are created or overwritten. Deployment/search-engine submission and incident recovery require their own authorization.

Rollback restores the prior application revision/assets and rebuilds caches. Existing records, slugs, metadata, tags, images and accumulated view counts remain; there is no database down migration or destructive rollback command. Prior code restores the unfinished public Insights frontend and excludes it from SEO discovery. Keep backups; do not reset counters or delete records as rollback housekeeping.

## Final result and file inventory

- Complete local Laravel suite: **420 passed / 3,484 assertions** on PHP 8.4.24. Final focused Insights + SEO verification (including the completed module's robots discovery checks): **63 passed / 409 assertions**. These complement the exact-head CI matrix; final CI assertion totals include the latest focused assertions.
- Six new Chromium browser workflows passed, including desktop/tablet/mobile and existing CMS/SEO compatibility.
- Three real MariaDB counter scenarios passed; existing 57 scenarios are retained in CI, giving 60 mandatory cases.
- Composer/npm/vendored advisory scans: zero advisories at assessment time. Production build, route/Blade cache checks, PHP/Pint, actionlint and scripted-browser syntax passed.
- No migration, dependency, RBAC, protected `CmsPublishing`, account security, shared frontend/hero/theme source or unrelated feature changes.

The final-head draft PR requires all PHP matrix, 60 MariaDB cases, browser workflows and security checks to pass before merge. Independent review and representative staging acceptance remain necessary. No production access, real mail, merge or deployment was performed.

24 changed files:

```text
.github/workflows/tests.yml
app/Http/Controllers/Admin/InsightController.php
app/Http/Controllers/Frontend/InsightController.php
app/Http/Controllers/Seo/DiscoveryController.php
app/Models/Insight.php
app/Services/Insights/Presentation.php
app/Services/Seo/ContentCatalog.php
app/Services/Seo/SeoManager.php
app/Services/Seo/StructuredData.php
docs/security/PHASE-3F1-INSIGHTS.md
public/css/insights.css
resources/views/admin/insights/show.blade.php
resources/views/admin/seo/index.blade.php
resources/views/frontend/insights/card.blade.php
resources/views/frontend/insights/index.blade.php
resources/views/frontend/insights/show.blade.php
routes/web.php
tests/Browser/insights-fixture.php
tests/Browser/insights-public.py
tests/Browser/seo-management.py
tests/Feature/Insights/PublicInsightsTest.php
tests/Feature/Seo/ManagementTest.php
tests/Integration/insight-views-concurrency.php
tests/Support/ConcurrencyScenarios.php
```
