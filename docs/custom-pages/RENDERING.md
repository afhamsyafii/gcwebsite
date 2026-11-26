# Custom Page rendering and editor

## Baseline and audit

The branch starts at main commit `e19581d6a88cda9ad8388aec52025696a7e9159a`, which includes the PR #18 merge `ad8a95a036364528e98cb6619794a9092f1cfae5`.

| Area | Finding on main |
| --- | --- |
| `Page`, `PageGroup` and schema | Pages already track group, slug, type, active state, content, private path and soft deletion. The schema stores no original upload filename, file size, entry details or rich-text width. |
| Admin controller and forms | Creation and editing already use the publishing service and stale-edit token. A single form and global TinyMCE configuration expose all content types. The form has no authenticated frontend preview. |
| Public controller and Blade layouts | Public pages resolve active records, history and canonical URLs. Both upload types render through the corporate page layout, padded wrapper and 80vh iframe. |
| `CmsPublishing` and `CustomPageUrls` | Publishing rechecks actor, permission and content state in the transaction. File retirement follows commit. Historical URLs, menu references and active-page authorization already have regression coverage. |
| `CustomPageAssets` | Private, UUID-versioned file trees already validate archive metadata and bounded extraction. HTML and SVG responses enforce a sandbox and CSP. Its original same-origin source list admits resources outside the individual package tree. |
| `CmsHtml`, `CmsFormBlocks` and TinyMCE | The model sanitizes on read and write, and block rendering sanitizes again. The shared policy drops font and line-height formatting. Corporate CSS applies a global important font rule to headings, paragraphs and links. The editor offers controls that produce unsupported markup. |
| RBAC and test coverage | Existing create, update, view and publish abilities and the UI and HTTP tests protect the original workflows. The integration runners cover publishing and RBAC races with independent MariaDB connections. |

## Rendering and editing

| Stored type | Website structure | Content rendering |
| --- | --- | --- |
| `wysiwyg` | Header, breadcrumb, rich text, consultation CTA, footer | Sanitized HTML and published form or FAQ blocks in a scoped article. The administrator can choose a 70rem contained or 96rem wide maximum. |
| `html` | Header, full-width document, footer | Validated UTF-8 upload served at the document root inside an opaque sandboxed frame. |
| `static` | Header, full-width document, footer | Validated ZIP files extracted into a versioned tree. Packages may have `index.html` at the archive root or inside one wrapper directory. Relative CSS, image, font, script and module URLs resolve within the tree. |

TinyMCE 8.10.2 stays self-hosted under the repository's existing GPL configuration. Its dedicated Custom Page setup uses the same content stylesheet as the site and exposes headings, font controls, colours, spacing, lists, quotes, links, images, tables, horizontal rules and fullscreen. The image dialog lists existing public product, service and accomplishment images via the public image resolver and accepts public image URLs. It creates no additional upload channel. Form and FAQ markers go in their own plain paragraphs.

The Custom Page HTMLPurifier profile validates URLs, styles and attributes. It supports font families, sizes equivalent to approximately 8–96px at a 16px base, unitless line heights from 1 to 3, alignment, list styles, spacing, captions and table spans. Font size limits also apply to author styles supplied outside TinyMCE. Executable markup, event handlers, scripts, CSS imports and URL-valued background styles are outside the profile. Existing page bytes receive the profile on read without a data rewrite. The profile keeps a short list of formatting classes, so historical author markup using arbitrary corporate or utility classes can render differently.

## Isolated documents and preview authorization

The shared frontend renderer serves saved previews under `pages.view`, with an authenticated, current staff session. Draft preview opens after saving the draft and uses the same view as the public page. Preview metadata is private, no-store and noindex. Published forms render in preview mode without a live submission token or destination. FAQs retain their normal display. Preview URLs stay out of discovery and sitemap generation.

An HTML or ZIP preview needs subresource access even when the opaque frame cannot send the account cookie. The authenticated parent issues a five-minute encrypted capability in the asset URL path. The asset server validates a short hash of that capability as the CSP path prefix so browsers can accept the source expression. Requests recheck the page version, actor status, authorization and authentication version. With server-side sessions, destroying the issuing session also revokes the capability. A cookie-backed deployment relies on the five-minute expiry and authentication-version check for ordinary sign-out. Updates and soft deletion revoke access to the previous version. Keep preview URLs and their access logs private because the capability is usable while valid.

The versioned public and preview URLs restrict CSP subresources to their assigned tree. The asset routes strip session handling. HTML executes inside `sandbox="allow-scripts"`, with a response CSP sandbox that also applies to direct navigation. A script inside the frame cannot access the parent's DOM or cookies. CSP blocks fetch and other connection APIs, forms, embedded frames, outside scripts and styles, and resources from other package paths. Approved resources retain CORS for opaque-origin font and module loading. The browser may allow a link to navigate the frame itself. Frame sandboxing still controls top-level navigation and popups, and administrative routes continue to enforce their own authentication and authorization.

The child bridge is added to validated HTML responses after the initial doctype without reserializing the uploaded document. It measures document flow and overflow using resize, mutation, resource load and font notifications. The parent accepts only bounded integer heights from the current frame's window and opaque origin, paired with a freshly generated identifier. Debouncing limits relayout from bursts of changes. The only operation available through this channel is setting iframe height.

A viewport-dependent document can grow in response to its own iframe resizing. After repeated feedback the parent restores a scrollable viewport-sized frame. The same approach keeps content accessible when the bridge cannot measure a document. Sections using `vh`, `dvh`, percentage heights, fixed positions or explicit scroll regions may operate relative to that frame. Normal-flow documents can use outer scrolling up to the 64,000px measurement bound. Existing package limits, archive checks, private storage, access control, transactional replacement and URL handling are retained.

External package resources need a separately reviewed hosting policy. Use packaged resources and relative links for CSS, modules, images and fonts. Web APIs needing a non-opaque origin, network connections, forms or navigation privileges require a different integration. Media codec support is provided by the browser and existing asset allowlist. A package can control its own internal layout, so fixed-width authored designs or scroll regions can still have overflow.

## Database and rollout

The additive migration gives `pages.content_width` a `contained` default and adds nullable `pages.upload_metadata`. New uploads record the display filename from the upload object, verified byte size, detected entry and validated file count. The existing file path remains the only storage locator. Metadata changes in the publication transaction and stays intact on metadata-only edits. Old uploads have null metadata. No IDs, page types, slugs, groups, files, active flags, SEO rows or menu entries are rewritten.

After owner visual approval and a passing CI run, trial the migration against a populated staging copy with private storage attached. Check the preview and asset URLs through the staging proxy so generated origins match the public scheme and host. Scope application log access to authorized staff and keep the asset path out of external analytics. Run the following using the normal non-production deployment process first.

1. Back up the database and private Custom Page storage together.
2. Install the locked Composer and npm dependencies and run `npm run build`.
3. Run `php artisan migrate --force` and refresh Laravel's route, Blade and deployment caches.
4. Smoke test a draft and a published page for each mode, the header and footer, sitemap, a historic URL and a ZIP with nested assets.
5. Verify uploaded PHP and packages remain outside the public document root. Preserve the existing legacy migration and retirement process.

For an application rollback, restore the prior code and its assets and leave both additive columns in place. This retains configuration and upload metadata. A deliberate schema rollback drops those two columns and their data. Keep a backup before dropping them and coordinate any rollback with the deployed application version. Use the normal migration path on existing databases.

## Verification and evidence

- `tests/Feature/CustomPages/StabilizationTest.php` covers layouts, sanitization, reopen, form and FAQ markers, preview access and revocation, upload metadata, legacy data migration, replacement, rollback and permissions. SEO tests keep direct asset CSP and discovery coverage.
- `tests/Browser/custom-pages.py` covers the existing workflows and document isolation. `tests/Browser/custom-page-rendering.py` adds all nine requested widths, rich-text style comparison, keyboard interactions, relative resources, long and dynamic sizing, viewport-dependent fallback and resize-message validation. The editor and public heading match for computed font family, size, weight, line height, letter spacing, text alignment and colour.
- Desktop and mobile screenshots are in the [visual evidence gallery](evidence/README.md). CI also publishes screenshots and browser results under the `staff-ui-evidence` artifact. Download the [standalone HTML fixture](../../tests/Browser/fixtures/custom-pages/standalone.html) and the [ZIP website package](fixtures/studio-atlas.zip). Run `python tests/Browser/fixtures/custom-pages/package.py sample.zip` to reproduce the archive.
- Local focused verification passed 134 Laravel tests with 870 assertions. The eight isolated MariaDB 11.4 suites passed 90 scenarios. A populated MariaDB upgrade retained legacy page, group and redirect data and applied the new defaults. The production Vite build, Blade compilation, route caching, and Composer, npm and vendored TinyMCE audits passed. Axe found zero WCAG A or AA violations in the mobile Custom Page form, rich-text article, uploaded fixture documents and their frame wrappers. The draft PR links the full PHP matrix and browser jobs.
- The staging decision follows CI and owner approval of desktop/mobile screenshots. Keep the pull request in draft through that approval. Production readiness depends on the staging checks and the normal release review.

## Changed files

| Area | Files |
| --- | --- |
| Routes and authorization | `routes/web.php`, `app/Http/Middleware/CmsPermission.php`, `app/Http/Middleware/SeoHeaders.php`, `app/Services/CustomPagePreview.php` |
| Rendering and assets | `app/Http/Controllers/Frontend/PageController.php`, `app/Services/CustomPageAssets.php`, `resources/views/frontend/custom-pages/*`, `resources/views/components/front-layout.blade.php`, `resources/views/components/page-layout.blade.php`, `resources/js/custom-page-document.js`, `public/js/custom-page-frame.js`, `public/css/custom-page-frame.css` |
| Editor, formatting and blocks | `app/Http/Controllers/Admin/PageController.php`, `app/Support/CmsHtml.php`, `app/Services/Forms/CmsFormBlocks.php`, `resources/views/forms/widget.blade.php`, `resources/views/admin/pages/form.blade.php`, `resources/js/admin.js`, `resources/js/custom-page-editor.js`, `resources/css/style.css`, `public/css/custom-page-content.css` |
| Persistence | `app/Models/Page.php`, `app/Services/CmsPublishing.php`, `database/migrations/2026_11_26_000001_add_rendering_metadata_to_pages.php` |
| Tests and evidence | `tests/Feature/CustomPages/StabilizationTest.php`, `tests/Feature/Seo/ManagementTest.php`, `tests/Browser/custom-pages.py`, `tests/Browser/custom-page-rendering.py`, `tests/Browser/fixtures/custom-pages/*`, `.github/workflows/tests.yml`, this report and `docs/custom-pages/{fixtures,evidence}/*` |
