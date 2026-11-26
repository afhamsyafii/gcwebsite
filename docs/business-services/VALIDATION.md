# Business Services validation

## Automated and visual checks

- The focused website feature suite passed 39 tests and 422 assertions. It adds coverage for historical data, deterministic catalogue and related ordering, CMS ordering and deletion, published and inherited FAQs, tampered child identity, stale child edits with an unchanged parent, replacement rollback, quote 503 recovery and preserved homepage selection.
- A populated MariaDB 11.4 migration preserved the legacy service, slug, image reference, overview, historical contact and quotation receipt. The new FAQ pivot and structured rows started empty, and the order default was zero.
- The website MariaDB suite passed 13 independent-connection scenarios, including a child-only edit that commits while a competing editor has a stale snapshot. GitHub Actions also runs the PHP matrix, all existing concurrency suites, and public and admin browser regressions.
- Playwright checks page identity, a single top-level heading, working local assets, visible controls, absence of horizontal overflow, and the two workflows from catalogue to quotation and service editor to public page.
- Chromium runs the feature workflow in CI. Local Firefox and WebKit results supplement it. The tested widths are 320, 375, 390, 480, 768, 1024, 1280, 1440 and 1920px. The Browser plugin was unavailable, so Playwright drove the isolated local sites.
- Keyboard checks include activation of the catalogue card and quotation anchor, opening a native FAQ disclosure, visible focus, and adding, reordering and removing CMS rows. The quote error and 503 paths preserve inputs. The new public workflow was also checked with JavaScript disabled through service discovery, FAQ expansion and arrival at the form.
- Axe reported zero violations in the catalogue, detail content with an expanded FAQ, and service form at 390px and 1440px. The service editor disables a promotional link that surfaced focus and contrast violations. [Machine-readable validation results](evidence/checks.json)
- Composer, npm and vendored TinyMCE audits, the production Vite build, Blade compilation, and route caching were run. The Composer lockfile advances four Symfony packages to 7.4.24 after the hosted audit surfaced five advisories in the baseline lockfile. Screenshots are in the [gallery](evidence/README.md).

## Performance comparison

Three cold Chromium contexts per route and viewport, at 900px height and reduced motion. The same four-service synthetic inventory, cover bytes, site navigation, platform, dependencies and browser were used before and after. Both runs preceded the lockfile patch and blocked third-party requests. Values are median local lab observations without production caching, network shaping or CPU throttling. Transfer is measured at network idle before scrolling through the page, so below-fold lazy images can be outside the measurement.

| Route | Viewport | LCP before → after | CLS before → after | Transfer before → after |
| --- | --- | --- | --- | --- |
| Catalogue | 390px | 708 → 444ms | 0.00002 → 0.00004 | 6.70 → 2.70 MB |
| Catalogue | 1440px | 728 → 400ms | 0 → 0.00017 | 6.70 → 3.06 MB |
| Detail | 390px | 436 → 500ms | 0.00002 → 0.00002 | 11.58 → 1.52 MB |
| Detail | 1440px | 668 → 460ms | 0 → 0.00001 | 11.58 → 1.52 MB |

For this fixture, the detail's mobile LCP was 64ms higher while transfers fell on both routes. These local timings are sensitive to process scheduling and use no production traffic.

| Metric | Before | After |
| --- | --- | --- |
| Catalogue SQL queries per GET | 10 | 10 |
| Detail SQL queries per GET | 15 | 13 |
| First-load CSS transfer, either route | 776 kB | 787 kB |
| First-load JS transfer, catalogue | 179 kB | 179 kB |
| First-load JS transfer, detail | 180 kB | 180 kB |

SQL counters instrumented the Laravel request lifecycle in isolated checkouts. Controller data reuse removes redundant SEO detail lookups and shares the company record with the front layout. Service sections and eligible FAQs load as bounded collections without a per-item query.

The new public stylesheet is approximately 11.5 kB minified and 3.1 kB gzipped. The detail enhancement is 0.3 kB minified. Catalogue cards lazily load their covers with a reserved aspect ratio. The catalogue hero uses 560px and 1120px derivatives, and both heroes load eagerly. The new layout replaces the generic banner and consultation background with simple colour surfaces.
