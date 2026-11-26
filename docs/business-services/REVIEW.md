# Business Services redesign

## Baseline audit

The feature starts from main at `72a558247a30301af25138a8e0d31ff761814a3c`, the merge of PR #19.

| Area | Finding |
| --- | --- |
| Public catalogue and detail | Blade queried the service catalogue and related records directly. Both routes used the generic page banner and consultation panel. Image overlays obscured card hierarchy. The detail page repeated the title and gave most of the side column to other links and a small quotation form. |
| Administration and records | Title, stable slug, short description, sanitised overview, Bootstrap icon and public cover were already supported. The form represented none of the optional landing sections. Updates and deletions already checked permissions, revoked sessions and stale edits in a transaction. |
| Images and icons | `PublicImages`, `PublicImageUploads` and `ServiceIcon` already constrain public paths, validate actual image bytes and map to bundled icon classes. |
| Quotation | `ContactRequest`, `SubmissionTokens`, `ContactSubmissions`, and the existing quote route already support CSRF, throttling, scoped token idempotency, durable receipts and independently queued mail. The 503 path assembled its own view data. |
| Connected modules | The homepage selects the first three service IDs. SEO and sitemap use the existing public catalogue. Knowledge Center FAQs already have a direct service field and an eligibility scope. The website and MariaDB suites cover quotation acceptance, deletion and concurrent access. |

## Customer journey and design

The supplied wireframes are the approved information architecture. The catalogue follows a compact breadcrumb, white split hero, navy value strip, image-led cards, delivery process and one contact panel. The detail page uses a navy split hero, wrapping section links, overview beside benefits on desktop, a capabilities grid, ordered steps, FAQ disclosures, and a wide quotation section with alternatives at the end. The hero quote action and section links use native anchors.

| Wireframe element | Rendered decision |
| --- | --- |
| Side-by-side hero text and image | Retained at desktop widths. Below 900px, copy and actions precede the image so they remain readable and in keyboard order. |
| White catalogue, navy value strip and light supporting regions | Implemented with the shared Manrope heading stack, existing body font stack, `#005AC8` actions and `#0B1B35` section backgrounds. The content container reaches 1280px. |
| Catalogue cards | Real service images sit above readable text. The grid uses three, two or one column as space permits. Long service names and descriptions wrap. A single link makes the whole card actionable. |
| Benefits and capabilities | Benefits share the overview region on desktop. Capability tiles use the same border and corner treatment as catalogue cards. Both stack when the text needs room. |
| Detail navigation and form | Section navigation stays in flow to avoid a second fixed row beneath the corporate header. Quote labels remain visible and errors are associated with their fields. Benefits appear beside the overview, so their section link follows Overview. |
| Imagery and brand | The existing site logo, header and footer provide the corporate frame. The catalogue hero reuses `public/img/service.png` as responsive WebP derivatives. The missing-cover fallback is a WebP crop of `public/img/architecture.png`. The site makes no attribution of people in the photos. |

The catalogue and detail remain navigable without JavaScript. The quote form uses the existing POST endpoint and native validation. The existing submission script prevents repeated clicks, and the service module focuses server feedback after a response. Optional sections and their anchors appear only when there is content to show.

## Administration

1. Open **Services**, then choose **Create new** or the row's **Edit service** action.
2. Enter a title, short description and overview. Add a tagline, validated icon or cover when available.
3. Add capability, benefit and process rows. **Move up**, **Move down** and **Remove** work from the keyboard. The page announces changes and saves the list in its displayed order.
4. Choose published Knowledge Center FAQs. Direct associations established in the Knowledge Center appear as inherited links. Temporarily unavailable selections can be kept or removed without displaying private FAQ content.
5. Enter a catalogue number. Smaller numbers come first and ties use service ID. Save and follow the public URL to verify the page.

Existing URLs stay keyed to their original slugs after renames. Services remain public under the existing service authorisation model. The homepage retains its current first-three-by-ID selection. Related cards show up to three other services by catalogue order. The release adds no role or permission grants.

## Persistence and security

- `services.hero_tagline` is nullable. `services.sort_order` defaults to zero and has an index with ID for the common sorting path.
- `service_sections` stores typed, ordered capability, benefit and process rows with a cascading service foreign key and a unique key for service, type and position. Inputs use bounded plain text and checked Bootstrap icon classes. The server accepts complete ordered lists without child IDs and updates each list through its owning service.
- `faq_service` links existing FAQ and service IDs. The composite key prevents duplicates. The public query includes both existing direct associations and selected links, in FAQ order, and reapplies published, visible-category and deletion rules on every render.
- The transaction locks the service, rechecks the actor and verifies a snapshot of parent fields, children and selected FAQ IDs. It commits the record, structured rows, FAQ links and audit event together. Image preparation uses the original upload service and staged bytes are discarded on failure. A stale child edit returns 409 even when the parent record has not changed.
- The overview and FAQ answers are sanitised with existing policies. Public presentation nests saved headings under their section headings without rewriting stored content.
- Quotation rendering shares one detail-data method for normal requests and 503 responses. Recoverable failures retain input and the reusable token. Success reports database acceptance. The existing independent mail queue can complete or retry delivery.
- Existing receipt foreign keys continue to preserve historical quotations after service deletion. Stable routes, menus and sitemap coverage follow the existing public service eligibility model.

## Rollout and rollback

After visual approval, run the migration against a populated staging copy with the normal locked dependency install and asset build. Back up the database and public service images together. Run `php artisan migrate --force`, refresh Laravel's caches, and smoke-test a public service, its existing URL, the editor and a quotation with staging mail. Confirm the sitemap and homepage still list expected service records. Staff with open edit forms should reload before saving after release.

An application rollback can restore prior code and built assets while retaining the additive schema. Structured information stays stored for a later rollout. A deliberate schema rollback drops the new tagline, order, section and FAQ association data. Back up that data before a schema rollback, and coordinate it with the code version.

## Changed-file manifest

| Area | Files |
| --- | --- |
| Catalogue, detail and quotation | `routes/web.php`, `app/Http/Controllers/Frontend/ServiceController.php`, `app/Services/Seo/ContentCatalog.php`, `resources/views/frontend/services/*`, `resources/views/components/front-layout.blade.php` |
| Styles, images and scripts | `resources/css/business-services.css`, `resources/js/{business-services,service-editor,admin}.js`, `public/img/services/*`, `vite.config.js` |
| Service CMS and persistence | `app/Http/Controllers/Admin/ServiceController.php`, `app/Models/{Service,ServiceSection}.php`, `app/Services/Website/{Administration,ServiceLandingContent}.php`, `resources/views/admin/services/*`, `database/migrations/2026_11_26_000002_add_business_service_landing_content.php` |
| Validation | `tests/Feature/Integration/WebsiteStabilizationTest.php`, `tests/Integration/website-concurrency.php`, `tests/Support/ConcurrencyScenarios.php`, `tests/Browser/{business-services,website-integration}.py`, `tests/Browser/fixtures/business-services.php`, `.github/workflows/tests.yml` |

## Review and known limits

The feature is designed for a small catalogue. It preserves the existing publication permissions and reuses the catalogue cover on the detail page. The public FAQ panel displays the first 20 eligible questions in the central order. Uploaded covers keep their original validated bytes and pixel dimensions, so large historical images can still dominate an individual service page's transfer size. The site-wide header, footer, bundle and external fonts retain their current behaviour.

Keep the pull request in draft for visual approval. Use the [validation report](VALIDATION.md) and [screenshot gallery](evidence/README.md) as the review materials. Schedule a staged migration rehearsal before the production release decision.
