# Gold-Cheers homepage verification and remediation

## Phase 2 — Baseline regression remediation and release validation

**Review range.** The untouched homepage redesign is `b4a8a84`, the previous draft candidate is `9a0a4ab`, and the Phase 2 application changes end at `44cfd28`. Validation used synthetic fixtures, local SQLite and MariaDB databases, and the draft's GitHub Actions runs.

### Release recommendation

- **Merge readiness — GO** for maintainer review. The release checks pass and the PR remains in draft.
- **Staging deployment — GO** for the normal staged release validation.
- **Production deployment — NO-GO pending staging verification** of the deployed role assignments, static media, public storage and retained historical Accomplishments files.

### Findings and root causes

| Severity | Finding | Remediation |
| --- | --- | --- |
| High | Existing service edit and image-staging tests stopped at validation. The Website browser workflow could not save a historical service. | The upload-to-icon transition in `16b77e9` made the text field mandatory and accepted arbitrary class names. The application now accepts only glyph names present in the locally bundled Bootstrap Icons stylesheet, normalizes them to `bi bi-…`, and uses `bi bi-briefcase` for missing or invalid stored values. An omitted field on edit preserves a valid saved icon. An explicitly cleared field resets to the default. Invalid submitted classes produce a field error and retain the typed values. |
| High | Accomplishment mutations lacked audit entries and could store SVG files in public storage. The module also inherited the legacy administrative fallback. | Create, update and delete now recheck the current actor and the specific grant under the existing RBAC mutation lock and write an audit entry in the same transaction. New images use the guarded JPEG and PNG staging path with the existing 4 MiB ceiling. Rollback discards only newly staged, unreferenced files. Older bytes are retained for reviewed asset reconciliation. Accomplishments requires an explicit grant for non-Super Admin staff, including during the legacy rollout. |
| Medium | Thirteen unrelated suite cases assumed the catalog contained exactly 90 permissions. | The existing catalog has 94 entries across 27 modules. The four added keys are `accomplishments.view`, `accomplishments.create`, `accomplishments.update` and `accomplishments.delete`. The four suites now verify their own permissions as well as their existing access behavior. A dedicated test checks that the catalog is unique and matches the installed web-guard permission set. |
| Medium | The final CTA text had a 3.76:1 lightened contrast ratio at 390 and 1440 px. | The CTA uses the same blue hue at full opacity on white, yielding 6.37:1 against the 4.5:1 WCAG AA threshold for normal text. A 2 px keyboard focus outline adds a visible focus state. |
| Medium | The previous draft and the first Phase 2 GitHub run reached the homepage media test without presenting working playback controls. | The hero previously offered only the MP4. Video now starts with a smaller VP9 WebM wherever supported, retains the MP4 as a compatibility source, and falls back to the same poster if neither source plays. The browser check waits for actual playback progress and records the media state if playback fails. |

### RBAC registration and authorization

- The 94 unique keys are registered on the web guard. The added module maps index and the detail route to view, create and store to create, edit and update to update, and destroy to delete. All routes retain authentication, the active CMS-admin gate and the existing per-route CMS permission middleware.
- Fresh role setup assigns the four Accomplishments permissions to Super Admin, Administrator and Editor. Author and Viewer receive none. Installation registers missing definitions and leaves existing role grants intact. Staff with view-only access see the navigation entry and list without mutation controls. Users without the explicit grant see neither the entry nor the routes. The module tests verify revocation, unauthorized requests, allowed CRUD and actor-attributed audit entries.
- The owner invariant, session revocation mechanism and transaction lock are shared with the existing RBAC workflows and retain their existing test coverage. [Full registered permission inventory](evidence/phase-2/rbac-inventory.json)

### Before and after

| Check | Untouched baseline `b4a8a84` | Previous draft `9a0a4ab` | Phase 2 `44cfd28` |
| --- | --- | --- | --- |
| Full Laravel suite | 507 passed, 17 failed, 4,207 assertions each on PHP 8.2, 8.3 and 8.4 | 511 passed, 17 failed, 4,253 assertions on each matrix runtime | 537 passed, 0 failed, 4,581 assertions each on PHP 8.2, 8.3 and 8.4 |
| Website browser workflow | Stopped at the existing service-edit save | Same service-edit failure | All six groups passed, including the blocked edit and deletion steps |
| Other existing Chromium workflows | Seven workflows passed before the Website failure stopped the shared job. Branding and Admin were not reached. | Nine workflows passed 55 recorded groups | All nine passed their 55 groups. Admin checked 73 module destinations. |
| Homepage Chromium | Phase 1 comparison exposed eligibility, media and layout regressions. There was no homepage-specific GitHub job. | Nine local widths and 32 public route checks passed. The GitHub playback check failed. | Nine widths and 32 public route/viewport combinations passed locally. The GitHub homepage job also passed playback and fallback. |
| MariaDB concurrency | 78 passed outside Website. The Website ledger recorded 9 passes and 1 failure before 2 scenarios went unexecuted. | Same hosted ledger results. | 90 passed with all scenarios executed and zero failed or skipped across all eight suites. |
| Runner controls and queue-admission gates | The hosted PHP jobs stopped at the full-suite failures, before these gates. | 33 runner controls passed locally | 33 fail-closed runner controls passed. The real post-commit staff and contact queue-admission gates passed in the PHP matrix. |
| Dependency audits and production compilation | Hosted dependency checks and Vite build passed. The hosted cache step was not reached. | Candidate Composer, npm and maintained vendor audits passed. Production assets and Blade compiled. | Composer, npm and the maintained TinyMCE audit reported zero advisories. A clean Vite build, Blade precompilation and route caching passed. |

The 13 catalog cases and four service cases now pass with their permission, rollback, stale-edit, cleanup and in-flight authorization assertions intact. All 14 GitHub Actions jobs passed on the Phase 2 application revision. [Phase 2 application validation](https://github.com/afhamsyafii/gcwebsite/actions/runs/45578841586) · [Previous draft validation](https://github.com/afhamsyafii/gcwebsite/actions/runs/45576016665) · [Untouched baseline validation](https://github.com/afhamsyafii/gcwebsite/actions/runs/45569633160)

On the same synthetic data, guest homepage SQL remained at **17 queries**, compared with 27 on the untouched redesign.

The poster was the LCP element in all Phase 2 samples. The 390 px median was higher than the previous draft in this small desktop-browser comparison. At 1440 px it was slightly lower. The media payload shrank and CLS matched the previous draft at both widths.

| Local viewport | Baseline LCP / CLS | Previous draft LCP / CLS | Phase 2 LCP / CLS |
| --- | ---: | ---: | ---: |
| 390 px | 716 ms / 0.0000 | 532 ms / 0.0000 | 756 ms / 0.0000 |
| 1440 px | 844 ms / 0.0003 | 592 ms / 0.0014 | 580 ms / 0.0014 |

The table uses three fresh, unthrottled loopback Chromium contexts per revision and width from one measurement run with matched synthetic data. Third-party traffic was blocked, with a saved copy of baseline Swiper. These lab measurements do not determine field performance.

### Browser and accessibility evidence

- Chromium exercised the homepage at 320, 375, 390, 480, 768, 1024, 1280, 1440 and 1920 px. Tested the existing Services bento, active flagship selection, Trust & Security composition, independent three-logo Swipers, eligible Insights, CMS fallbacks, hero video and image modes, keyboard navigation, reduced motion and 32 public route/viewport combinations.
- The Website workflow passed all six groups, including invalid-icon error recovery, historical default rendering, stable service URLs, rich text, icon normalization and contact deletion. All ten existing browser workflows completed their checks. [Service edit validation](evidence/phase-2/service-icon-validation.webp)
- Axe-core 4.11.1 at 390 and 1440 px found two violation rules on the untouched baseline, the remaining CTA contrast rule on the previous draft, and zero violations on Phase 2. Computed contrast and the keyboard focus outline passed at both widths. Axe left some gradient and ARIA checks for manual review. The automated pass is limited to the rules and views exercised. [Axe results](evidence/phase-2/accessibility-results.json) · [Mobile focus](evidence/phase-2/cta-390.webp) · [Desktop focus](evidence/phase-2/cta-1440.webp)
- The hero poster remains 257,798 bytes. The preferred WebM is 930,015 bytes, compared with the retained 1,886,481-byte MP4. A browser that plays WebM transfers one video source, approximately 51% fewer video bytes than the previous draft. A reduced-motion or image-mode visit requests only the poster. Chromium 151 and 156 played the preferred source and the MP4 after a simulated WebM failure. [Final media and public-route evidence](evidence/phase-2/homepage-results.json) · [Mobile homepage](evidence/phase-2/homepage-390.webp) · [Desktop homepage](evidence/phase-2/homepage-1440.webp) · [Hero playback](evidence/phase-2/homepage-video-1440.webp)

### Phase 2 changed-file manifest

| Area | Files |
| --- | --- |
| RBAC and Accomplishments | `app/Security/Rbac.php`, `app/Http/Controllers/Admin/AccomplishmentController.php`, `app/Services/Website/PublicImageUploads.php`, `resources/views/admin/accomplishments/create.blade.php`, `resources/views/admin/accomplishments/edit.blade.php`, `tests/Feature/Security/AccomplishmentsAccessTest.php` |
| Catalog regression expectations | `tests/Feature/CustomPages/StabilizationTest.php`, `tests/Feature/Forms/ManagementTest.php`, `tests/Feature/Knowledge/KnowledgeManagementTest.php`, `tests/Feature/Seo/ManagementTest.php` |
| Service icons and edit workflows | `app/Http/Controllers/Admin/ServiceController.php`, `app/Models/Service.php`, `app/Support/ServiceIcon.php`, `resources/views/admin/services/create.blade.php`, `resources/views/admin/services/edit.blade.php`, `resources/views/frontend/services/index.blade.php`, `resources/views/frontend/services/show.blade.php`, `tests/Feature/Integration/WebsiteStabilizationTest.php`, `tests/Integration/website-concurrency.php`, `tests/Browser/website-fixture.php`, `tests/Browser/website-integration.py` |
| Homepage contrast and media | `resources/css/style.css`, `resources/js/homepage.js`, `resources/views/frontend/home.blade.php`, `config/homepage.php`, `public/videos/hero-background1.webm`, `tests/Browser/homepage-verification.py`, `tests/Feature/Homepage/HomepageRenderingTest.php` |
| Evidence | This report and `docs/homepage/evidence/phase-2/` |

### Remaining risks and limitations

Validation covers synthetic content, the tested Chromium versions and the selected automated accessibility rules. Confirm the actual hosting stack's static media MIME types, range requests, CSP, storage links and current CMS content on staging. For upgrades from an installation that predates the Accomplishments definitions, use the reviewed RBAC installation path, then confirm the intended role grants. The installer leaves existing grants alone. Review retained legacy Accomplishments files with the site operator, particularly historical SVGs that may still be reachable at direct storage URLs. Live storage and access assignments were outside the validation environment.

## Phase 1 — Previous candidate record

The following sections preserve the earlier findings, measurements and screenshots for comparison with `9a0a4ab`. Findings marked open below describe that candidate.

**Production recommendation: NO-GO.** The homepage remediation is ready for review. The supplied deployment baseline and candidate both fail existing RBAC catalog and service creation/update regression gates. Resolve those failures in their owning areas and verify the resulting release candidate before deploying.

Review baseline and branch point: `b4a8a8487386ba0607d73b6d1782819dea14473b` on `main`. All execution against application data used fresh synthetic SQLite databases or existing synthetic test fixtures on loopback.

## Findings and root causes

| Severity | Finding | Root cause and resolution |
| --- | --- | --- |
| Critical dependency advisory | The homepage loaded Swiper 11 directly from a CDN, within the affected range for prototype pollution. | The public layout used a floating major version. Swiper 12.1.2 is now pinned in the lockfile and bundled through Vite. The candidate npm audit reported zero advisories. This review assessed dependency exposure and did not establish site-specific exploitability. [Advisory](https://github.com/advisories/GHSA-hmx5-qpq5-p643) |
| High | Future-dated and otherwise ineligible Insights could appear on the homepage. The featured article could be the wrong one. | Two parallel queries used the raw published status and creation date. One bounded query uses `Insight::published()`, effective publication date and descending ID for ties. Cards use `publicDate()`, `category.name`, and the existing presentation helper. |
| High | Inactive products could appear and take the flagship position. | The limited product query had neither an active filter nor a stable order. The homepage now uses `Product::active()` and ascending ID. The lowest active ID remains the implicit flagship while the catalog has no flagship field. |
| High, open | Four service regression tests fail on both baseline and candidate. | Existing service create/update validation added a mandatory `service_icon` in `16b77e9`. Requests without it stop at validation before reaching expected image-staging and concurrency behavior. This release gate requires a separate service-workflow decision. |
| Medium, open | Thirteen RBAC catalog assertions fail on both baseline and candidate. | `16b77e9` added four Accomplishments capabilities. The catalog has 94 entries and the existing Custom Pages, Forms, Knowledge and SEO tests assert 90. The expected permission inventory needs to be reviewed against the current catalog. |
| Medium, open | The final homepage CTA falls below WCAG AA text contrast on both revisions. | The original CTA uses translucent blue text on white. Axe identified the same button at 390 and 1440 px. Its palette is retained for this remediation. |
| Medium | Image mode and media failures could leave the hero with a flat background. CSS-only reduced motion could still fetch or start the video. | The CSS referenced an unset image variable and the video source was available immediately. Both modes now render a durable poster. Video loads after the poster can paint and only while playback is eligible. A keyboard-operable control pauses or resumes it, and the static image remains available on video failure. |
| Medium | Missing CMS media produced broken images and the homepage read the wrong article category field. | Templates assembled storage URLs directly. Product, partner, service and award images use the existing safe public-storage resolver. Insights use the existing presentation resolver and a same-origin path. Missing assets use the design's placeholder or fallback treatment. |
| Medium | Carousel behavior depended on collection size, CSS visibility and a shared CDN script. | The homepage now initializes each carousel with its own navigation. Each partnership group shows three unique logos when available, and keeps one or two visible when fewer are present. Small groups have no redundant controls. Larger groups can autoplay and be paused. Reduced motion leaves manual navigation available. |
| Medium | Shared frontend code generated avoidable network and JavaScript errors. | The layout linked a missing static stylesheet alongside Vite. The public entry also initialized unused elements unconditionally and duplicated the lightbox initialization. The stale request and dead paths were removed, and the remaining lightbox hook is conditional. |
| Low | The Services listing was 32 px wider than the viewport at 320 px. The CMS custom-page template exposed two main landmarks. | The Services grid set a 320 px minimum track inside a padded container. Its minimum now caps at the container width. The custom-page template used a second `<main>` inside the shared page layout. The inner wrapper is now a `<div>` with the same classes. |
| Low | The page performed redundant data reads and repeated CSS declarations. | An unused taxonomy eager load, a second partner query, and repeat desktop/mobile menu queries added work. The controller shares logo data and the layout reuses eager-loaded menu trees. Removed 26 exact duplicate homepage declarations while retaining the last matching declaration at each breakpoint. |

## Baseline commit audit

| Baseline file | Review result |
| --- | --- |
| `public/videos/hero-background1.mp4` | The source clip was 4K H.264 with an AAC stream, although the background was always muted. The same clip is served in 1080p H.264 with fast-start metadata and no audio track. |
| `resources/css/style.css` | Reviewed hero stacking and crop, bento breakpoints, product and trust layouts, partner sizing, editorial split, reduced motion and shared layout rules. Kept the existing visual system and removed exact duplicate declarations. |
| `resources/views/components/front-layout.blade.php` | Reviewed Swiper initialization, navigation, shared asset loading and public chrome. Kept the existing navigation structure, re-used its data in both menu presentations, and bundled the audited carousel library. |
| `resources/views/frontend/about.blade.php` | Checked the changed section-heading alignment and the existing lightbox route markup. |
| `resources/views/frontend/careers/index.blade.php` | Verified the removed inline breadcrumbs were redundant with the shared page layout and checked the landing, detail and application pages. |
| `resources/views/frontend/home.blade.php` | Verified the Services Bento Grid, Products Ecosystem Showcase, Trust & Security editorial section, independent partner carousels, and Insights editorial split. Corrected the data, media and interaction paths while retaining those compositions. |
| `resources/views/frontend/insights/index.blade.php` | Verified the shared breadcrumb remains and checked the list and article detail paths. |
| `resources/views/frontend/product.blade.php` | Reviewed the changed section-heading alignment and checked the public product catalog separately from the homepage active-products limit. |

## Security and compatibility

The homepage reuses public eligibility and safe URL helpers. It renders CMS values as escaped Blade output and never requests external Insight media. Approved historic Insight image references are resolved to same-origin storage. External product links retain opener isolation and unsupported targets fall back to the catalog. The existing public route permissions, CMS mutation handlers, upload rules, custom-page sandbox and private-download policies use their original paths.

The hero poster, clip and new JavaScript load from the application origin. The application-level sandbox policies for uploaded pages and private responses are unchanged. The local browser run covered same-origin asset loading and the existing custom-page and private-file suites. The production reverse-proxy policy, live network behavior and physical device video decoding are outside the local result.

## Automated regression results

| Suite | Result |
| --- | --- |
| Homepage Laravel tests | 4 passed with 46 assertions. Covers public eligibility, the bounded Insight query, effective dates and ordering, active product order and links, missing media, empty CMS data, and hero configuration. |
| Untouched baseline Laravel suite, PHP 8.4 | 507 passed, 17 failed, 4,207 assertions. |
| Candidate Laravel suite, PHP 8.2, 8.3 and 8.4 | 511 passed, 17 failed, 4,253 assertions on each runtime. The 17 failing test locations and their repetition counts match the baseline. |
| Existing Chromium workflows | Staff, Custom Pages, SEO, Forms, Knowledge, Insights, Careers, Branding and Admin passed all 55 recorded checks. The Admin suite visited 73 module destinations and checked permissions, sign-out and representative layouts. |
| Existing Website workflow | Both revisions stopped at the same service-edit save, waiting for an `/admin/services` redirect that requires valid input under the current service-icon rule. Scenarios after that step remain unverified in this workflow. |
| MariaDB concurrency suites | 78 passed across RBAC, Insight views, Publishing, Branding, Careers, Knowledge and Staff. |
| Concurrency runner controls | 33 passed. |
| Dependency and maintained vendor asset audits | npm, Composer and the maintained TinyMCE vendor audit reported no advisories for the candidate. |
| Production artifacts | Vite production compilation, Blade precompilation and route caching succeeded. |

The RBAC failures are one Custom Pages, four Forms, one Knowledge and seven SEO assertions. The four other failures are in `tests/Feature/Integration/WebsiteStabilizationTest.php`. The report and PR keep the original test expectations and service validation visible for release review.

## Request and asset measurements

Both versions returned HTTP 200 on the same synthetic guest homepage request. Laravel query logging started after application bootstrap with file sessions and an array cache.

| Query group | Baseline | Candidate |
| --- | ---: | ---: |
| All SQL queries | 27 | 17 |
| Insights | 3 | 1 |
| Insight categories | 3 | 1 |
| Partners | 2 | 1 |
| Menus | 4 | 1 |
| Menu items | 4 | 2 |
| SEO entries and settings | 5 | 5 |

| Hero asset | Baseline bytes | Candidate bytes |
| --- | ---: | ---: |
| MP4 video | 6,058,570 | 1,886,481 |
| Image used as the poster | 9,309,547 | 257,798 |
| Combined source asset size | 15,368,117 | 2,144,279 |

The original PNG was present in the repository, but the redesigned baseline did not wire it to the hero. The combined figure compares source assets. A candidate image-mode or reduced-motion visit requests the 257,798-byte poster and skips the MP4. Images farther down the page remain lazy-loaded. CMS asset dimensions are reused where available to reduce late layout changes.

### Browser performance

| Width | Baseline median LCP | Candidate median LCP | Baseline median CLS | Candidate median CLS |
| --- | ---: | ---: | ---: | ---: |
| 390 px | 1,044 ms | 448 ms | 0.0000 | 0.0000 |
| 1440 px | 1,072 ms | 696 ms | 0.0003 | 0.0014 |

Three fresh unthrottled Chromium contexts loaded each revision at each width on loopback with the same synthetic data. Collection ran from navigation through 900 ms after load and the appearance of the first LCP entry. The candidate poster was the final LCP element in all six candidate samples. The baseline used the video for LCP. Desktop CLS increased by 0.0011 in these samples. Browser routing blocked third-party requests except for the saved baseline Swiper files. That intentional blocking accounts for the console resource failures. The candidate recorded no uncaught JavaScript errors or local HTTP errors on the ordinary homepage and public-route visits. The failed-media scenario supplied its own 404 to exercise the fallback. [Raw samples and route coverage](evidence/browser-metrics.json)

## Responsive and accessibility evidence

Chromium passed homepage checks at **320, 375, 390, 480, 768, 1024, 1280, 1440 and 1920 px**. The paired captures were reviewed for section alignment, visual hierarchy, image crop, card height and transitions. The Services bento, product feature, trust editorial composition, paired partner groups and editorial Insight split retain the baseline layouts. The intentionally different content reflects correct product and Insight eligibility and the restored hero background.

- Public smoke checked 16 additional routes at both 320 and 1440 px, including Services and its detail page, products, careers, Insights, Knowledge, FAQ, Contact and a CMS custom page. All 32 combinations returned HTTP 200, displayed the main landmark and fit their viewports.
- Tested mobile navigation with Enter and Escape, carousel navigation with Enter, focus return, reduced motion, independent carousel states, autoplay pause, empty collections and 1, 2, 3, 4, 8 and 9 records. Each partner group with at least three records displayed exactly three unique logos. Video covered real playback, keyboard pause/resume, static image mode and failure recovery.
- Axe-core 4.11.1 checked WCAG 2.0 and 2.1 A/AA rules on the homepage at 390 and 1440 px. It reported 24 passing rules and one remaining contrast finding on each candidate viewport. The baseline additionally reported five unnamed links in the footer, resolved by naming the footer logo and social links. Automated rules and keyboard scenarios cover part of accessibility conformance.

| Capture | Baseline | Candidate |
| --- | --- | --- |
| Desktop homepage, 1440 px | [Full page](evidence/baseline-1440.webp) | [Full page](evidence/homepage-1440.webp) |
| Mobile homepage, 390 px | [Full page](evidence/baseline-390.webp) | [Full page](evidence/homepage-390.webp) |
| Desktop hero during playback | | [Viewport](evidence/homepage-video-1440.webp) |
| Services listing, 320 px | | [Full page](evidence/services-320.webp) |

## Changed-file manifest

| Area | Files |
| --- | --- |
| Homepage route and CMS data | `routes/web.php`, `app/Http/Controllers/Frontend/HomeController.php`, `app/Support/PublicImages.php`, `config/homepage.php` |
| Public templates | `resources/views/frontend/home.blade.php`, `resources/views/components/front-layout.blade.php`, `resources/views/frontend/custom-pages/show.blade.php` |
| Styles and interactions | `resources/css/style.css`, `resources/js/main1.js`, `resources/js/homepage.js` |
| Carousel dependency | `package.json`, `package-lock.json` |
| Hero media | `public/img/homepage-hero-poster.webp`, `public/videos/hero-background1.mp4` |
| Regression coverage | `tests/Feature/Homepage/HomepageRenderingTest.php`, `tests/Browser/homepage-fixture.php`, `tests/Browser/homepage-verification.py`, `tests/Browser/run-homepage.sh`, `.github/workflows/tests.yml` |
| Evidence | This report, six WebP captures and `evidence/browser-metrics.json` |

## Remaining limitations and release decision

**NO-GO for production.** The release candidate still fails 17 automated tests and the Website browser workflow reproduces the existing service-edit failure. The original final CTA contrast also remains open. Local observations cover Chromium and synthetic content. Field LCP/CLS, a live CMS dataset, Safari and Firefox behavior, device-specific video decoding and reverse-proxy CSP remain unverified.

## Reproduce the targeted checks

Run Laravel against an isolated test database and build production assets before browser validation. The browser runner uses new temp databases, loopback-only PHP servers and array mail. It expects an application key in the test environment or local `.env` and Chromium installed through Playwright or the OS.

```sh
php artisan test tests/Feature/Homepage/HomepageRenderingTest.php
npm ci
npm run build
php artisan view:cache
bash tests/Browser/run-homepage.sh
```

Set `HOMEPAGE_HERO_MODE=image` in an isolated staging release to verify the static variant. The default is video. If the deployment caches configuration, rebuild that cache when changing the setting. The poster and video paths are defined in `config/homepage.php`.

Run `git diff --name-status b4a8a84..HEAD` for the exact changed-file manifest.
