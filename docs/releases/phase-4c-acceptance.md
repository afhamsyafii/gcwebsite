# Phase 4C integrated release acceptance

The release candidate starts from main at `3bd301e8b43e5404a6ba6b68bd5aa6eb243d14dd`, the merge of PR #31. The exact candidate SHA, dependency manifest and run conclusion are recorded in the [release branch workflow](https://github.com/afhamsyafii/gcwebsite/actions/workflows/tests.yml?query=branch%3Arelease%2Fphase-4c-integrated-validation) and the separate validation bundle. All checks use synthetic data, disposable databases, loopback applications and controlled provider fixtures.

The only application change moves staff invitation mail transport outside the shared RBAC lock. The candidate retains the feature freeze, existing schema and dependencies. Exact-head hosted validation and disposition of material findings are required for Phase 4C GO. Production remains **NO-GO** until the [Phase 4D gates](phase-4d-staging-checklist.md) pass.

## Milestone reconciliation

| Baseline evidence | Outcome retained on the candidate |
| --- | --- |
| Phase 4A | Original findings register, application/browser evidence, performance audit and operations checklist remain the reconciliation baseline. Their operational gaps are carried forward below. |
| [PR #26 · Client files](https://github.com/afhamsyafii/gcwebsite/pull/26) | Legacy paths contained. Private documents and historical references are preserved. Published logos use a scoped public route with a validated raster. |
| [PR #27 · Institution and Partner logos](https://github.com/afhamsyafii/gcwebsite/pull/27) | Native Windows and Linux storage-path protections, replacement safety and legacy Institution handling retained. |
| [PR #28 · Functional and data integrity](https://github.com/afhamsyafii/gcwebsite/pull/28) | Taxonomy routes, minimum privileges and constraint preflight retained. Product publication and menu-tree integrity work as approved. |
| [PR #29 · Targeted accessibility](https://github.com/afhamsyafii/gcwebsite/pull/29) | Named guest link, reserved Insight anchors and keyboard/modal assertions retained. PR #30 subsequently supplied guest page titles and headings. |
| [PR #30 · SEO and performance](https://github.com/afhamsyafii/gcwebsite/pull/30) | Scoped metadata reuse, batched sitemaps, responsive hero/media, page asset loading and approved SEO controls retained. |
| [PR #31 · Outstanding security remediation](https://github.com/afhamsyafii/gcwebsite/pull/31) | Encrypted bounded recovery queue and same-origin browser libraries retained. Actual worker, mail and host header acceptance move to Phase 4D. |

## Public route evidence

Feature, concurrency and browser tests cover present and empty CMS records, media fallback and publication controls where applicable. They verify the configured destinations and existing URL policy in fixtures. Live external sites and legal copy require owner review.

| Route or surface | Candidate validation |
| --- | --- |
| Homepage `/` | Headings, media priority and fallbacks, reduced motion, two independent partner carousels, missing media, 320–1920px sweep and mobile keyboard navigation. |
| Business Services `/services`, `/services/{slug}` | Catalogue, Client Swiper, service content, unavailable-service 404, quotation validation, dupe protection and recorded service association. |
| Software Solutions `/software-solutions` | Search and filtering, product details, features, pricing, missing logos, safe outbound links and visibility round trip. |
| About Us `/about-us` and `/about-us/captions.vtt` | Corporate profile content, independently paginated logos, keyboard-controlled film, captions, transcript, empty and fallback states. |
| Insights `/insights`, `/insights/{slug}` | Eligible listing, search, taxonomy, detail, safe markup and unique anchors, view deduplication, responsive scrolling, archive, robots and sitemap eligibility. |
| Careers `/careers`, `/careers/{slug}`, `/careers/{slug}/apply` | Vacancy filters and details, browser validation, private documents, deduplication, confirmation, closure and stale submission rejection. |
| Contact `/contact-us` | Validation, receipt, direct contact and map fallback, conditional CAPTCHA, mail-independent acceptance and duplicate handling. |
| Knowledge Center and FAQs `/knowledge-center`, `/faqs` and their detail routes | Published visibility, search, hierarchy, safe media links, feedback with and without CAPTCHA and staff review. |
| Custom Pages `/pages/{slug}`, grouped pages and the legacy `/page/{slug}` | WYSIWYG, HTML and ZIP publication, fallback and noindex controls, draft preview grants and asset-tree sandbox policies. Configured legal pages use this same delivery path. Actual legal slugs and approved content require owner staging review. |
| Custom Forms `/forms/{slug}` and published page embeds | Field validation, private uploads, repeated submissions, deferred and multiple CAPTCHA widgets, safe preview and accepted-delivery workflow. |
| Authentication, discovery and status | Guest titles and link names, no public registration, login and recovery privacy, canonical origin, public search discovery and health endpoint. |

## Administration and business workflows

The production-style application exposes 275 route entries, including 206 under the admin prefix. The separate validation bundle lists verb, URI, route name and middleware for every entry. The matrix summarizes supported fixture operations. Authorization is checked against the actual action permission, record and session version.

| Administration module | Integrated fixture checks |
| --- | --- |
| Dashboard and notifications | Authorized dashboard and filter periods, chart fallback, navigation, notification read/read-all, links and denied restricted dashboards. Visitor ingestion remains unverified. |
| Company settings and Corporate Profile | Create/update settings, scoped preview, branding/favicons, media replacement, corporate publication, office/map configuration and public display. |
| Menu management | Menu/items, parent validity, destination round trips, stale edits and public navigation. |
| Custom Pages | Create, update, preview, publish/unpublish, grouped routes, authorized previews and isolated HTML/ZIP resources. |
| Custom Forms and submissions | Builder CRUD where supported, schema validation, preview and public publication; review, permitted export, private downloads, delivery state and restricted actions. |
| Services, products and pricing | Service detail and CMS editor, product data and pricing, stale writes, hide/republish and preserved features/prices. |
| Institution, Partner and Client directories | Permissioned creation/edit and logo replacement, safe publication, private file access and legacy paths. |
| Accomplishments and Employees | Reachable list/create/edit screens, protected changes and public presentation of eligible profile data. Applicable checks cover image validation and stale replacement. Accomplishments has no individual detail screen and its show route intentionally returns 404. |
| Insights, Categories and Tags | Draft and preview, locally served Summernote, publish and public metadata, archive, assignment integrity and duplicate/in-use validation. |
| Careers and applicants | Vacancy create/publish and close, public apply, private file review, authorized statuses and stale/closed rejection. |
| Enquiries and quotations | Public validation, unique receipts, notification to staff, stored service association, scoped access and authorized review or deletion. |
| Knowledge Center and FAQs | Publishing and taxonomy, local TinyMCE, search, authorized media and feedback review. |
| SEO and reCAPTCHA | SEO/noindex settings, title overrides, trusted canonical origin and preview. CAPTCHA master and ten scopes, provider failure and recovery assessed with fixtures. |
| Email configuration | Company Settings exposes the public contact address. Staff can manage supported notification recipients in the form builder. SMTP transport is configured through deployment settings, with no separate SMTP administration route. Queue-backed delivery is verified with synthetic transport. |
| Users, staff, roles, permissions and audit | Invitation through acceptance, login/grant/revocation, account profile and verified email changes, suspension, permitted staff deletion, five standard roles and restrictive custom roles, and protected audit reads and atomic mutations. |

The business journeys retain validation, storage, notification and authorized administration for enquiries and quotations. Vacancy publication leads through private applicant review and closure. The existing CMS publishes and withdraws Insights, products, Custom Pages, forms and knowledge content, with relationship, visibility and metadata checks. Asset replacements preserve old records on rejection. Staff invitation and password recovery execute through the real queues, and the successful reset consumes its token and advances the authentication version used to deny stale sessions.

## Security and data verification

- **RBAC and authentication.** Checked route permissions, restricted records, denied escalation, revocation and stale writes, last Super Admin rules, transactions and audit-failure rollback. Guest recovery responses are uniform in the tested cases. Security mail uses trusted URLs, encryption for queued command payloads and sanitized log paths.
- **Uploads and storage.** Existing fixture gates cover private Client, applicant, knowledge and form attachments, institutional and partner branding, staff images, company logo/favicon, public content images, and Custom Page HTML/ZIP. Checks include bytes and allowed type, size, dimensions, path and link restrictions where supported, authorization/publication, response type/cache/referrer, replacements and legacy URL containment. The hosted Apache test uses real local static symlinks. Actual host document root, aliases, edge caching and historical bytes require Phase 4D.
- **Database.** Fresh SQLite and MariaDB 11.4 installs and forward rehearsal from `93e192019180f2703c46ca78cea9d51e8f55d948` use disposable stores. Thirteen record groups preserve their legacy columns and relationships, including three Insight publication states and tag pivots, Client paths, product prices, SEO and CAPTCHA settings, audit, users and queued work. The three expected additive migrations apply in order and a repeat is a no-op. The existing taxonomy fixtures show failed preflight for duplicate names within engine collation, actionable ID-only diagnostics, no unintended changes, and successful resume with restrictive constraints. See the [migration order](phase-4d-staging-checklist.md).
- **Queue and mail.** Default and `password-recovery` are separate database workers. Review the [recovery runbook](../security/password-recovery-operations.md) for one attempt, 30-second timeout, 120-second expiry, rate and capacity limits, failed-job handling and cutback. Existing tests verify stale scope or account state, encrypted admission, isolated queue failure, paused and failed transport, durable token state and duplicate protection. The new MariaDB case pauses an actual default worker during invitation mail. A separate staff write and resend commit while the transport waits. Completion checks the current pending invitation and digest and cannot stamp a newer invite as sent. Existing retry policy and normal reviewed resend remain. A mail already in flight may arrive after revocation or resend. Acceptance still revalidates the current single-use token, invitation, issuer and delegation. Transport acceptance records and their audit update atomically when the job is still current.
- **reCAPTCHA.** The ten scopes over eleven form surfaces retain master and individual settings, legacy forms, invalid or missing tokens, wrong host, expiry, reused responses, outage, rotation, replay, and the existing admin recovery procedure. The hosted desktop/mobile suite exercises the browser widgets with a controlled provider. Phase 4D requires real provider evidence for the approved hostname.
- **SEO and browser performance.** The fixtures check canonical origin, HTML/HTTP robots, sitemap splitting and eligibility, structured and social metadata, private route indexing rules, request-scoped SEO, batched sitemap SQL, hero priority and deferred images. The bundle repeats the Phase 4B.4 Chromium lab run using its saved fixture, two viewports, cold context, matching network and CPU shaping, three runs per route and the same time window. The comparison includes wire bytes, main-thread and layout metrics, query counts and sitemap scale. Real field Core Web Vitals and indexing are Phase 4D or later evidence.
- **Browsers.** Required checked-in public and staff workflows retain Chromium, Firefox and WebKit coverage at the repository's representative widths, including provider fallbacks, local Summernote and TinyMCE, film, reduced motion, menus, Swiper, keyboard focus, validation and private preview/download behaviour. See the exact-head GitHub job results and sanitized screenshot bundle.

## Consolidated findings

Severity follows the Phase 4A register. Application test records and source references below were reviewed on the candidate. Confirmed host assumptions remain visible as production gates.

| Finding | Severity and evidence | Disposition and owner action |
| --- | --- | --- |
| RELEASE-01 · Staff invitation delivery lock | P2. Review the queue handler and place a controlled mail barrier at delivery in a disposable fixture. Transport used to hold the shared RBAC row lock. An unrelated write and invite resend should be able to complete. | Corrected and covered by a real worker and MariaDB barrier. Confirm the supervised default worker and SMTP timeout on staging. Outdated links remain unusable. |
| SEC-01 · Password recovery | P2. Earlier synchronous SMTP path confirmed. Uniform HTTP, encrypted routing, recovery barriers and broker/session regressions pass on fixtures. | Application remediated by PR #31. Require observed worker, SMTP and logging acceptance on actual hosting. Timing remains dependent on deployment infrastructure. |
| SEC-02 · Client storage | P2. Controlled routes and actual Apache symlink gate deny legacy public files and enforce published rasters. | Application contained. Verify host aliases/CDN and reconcile historical files under separate authorization. |
| SEC-03 · Third-party script and CSP | P2. Public and admin resource inventory, local build, provider outage fixtures and isolated page policies. | Application remediation retained. Preserve sandbox policies and review CSP staging and effective host headers. |
| SEC-05 · Institution storage | P2. Institution and Partner protection, Windows and Apache gates. | Application contained. Verify legacy paths and host edge and reconcile files. |
| SEC-04 and FUNC-01 · Taxonomy errors and inactive scaffold routes | P3. Direct edit, modal, sanitized duplicate/foreign-key failures and stale form tests. | Resolved in PR #28 and retained. Owner spot-check representative staff routes. |
| FUNC-02 and DB-03 · Product state and menu tree | P2. Fixture publishing preserves price/features and rejects foreign or cyclic parent relationships and stale updates. | Closed for application writes. Review saved historical menus on an authorized staging copy if present. |
| DB-01 · Historical product-pricing rollback | P2. The old down migration targets the historical pluralized table name. Forward upgrade preserves prices. | Code cutback retains the compatible schema. Never downgrade through that migration. Owner rehearses restore or roll-forward on an isolated copy. |
| DB-02 · Asset replacement safety | P2. Existing compare-and-adopt, failed replacement and race tests pass. | Application fixed by PRs #26 and #27. Historical reconciliation and production storage remain owner tasks. |
| A11Y-01, A11Y-02 and UI-01 | P2/P3. Guest identity, named link, article fragments and modal keyboard checks. | Scoped issues closed in PRs #29 and #30. Comprehensive accessibility evaluation is deferred. |
| PERF-01 and PERF-02 · SEO and asset work | P3. Reused benchmark and SEO regressions. | Recheck the recorded lab comparison. Field performance and actual provider assets require owner evidence. |
| FUNC-03 · Visitor intake | P3. Dashboard reads exist and the application has no verified intake. | Deferred. Owner may assess external source provenance under an approved separate analytics/privacy review. |
| PERF-03 · Repeated RBAC reads | P3. Previous and current admin fixture query counts. | Deferred. Sensitive mutation and permission checks remain in place. |
| MAINT-01, MAINT-02 | P4. Historical formatting debt and assets without verified runtime ownership. | Phase 4B.5 remains deferred. No unrelated formatting or deletion in this phase. |
| OPS-01 and historical file reconciliation | P1 production gate. Repository and synthetic fixtures establish the application controls. Actual hosting, data and restore evidence require separate owner-authorized verification. | **Open.** Host acceptance, recovery rehearsal, worker and SMTP evidence, owner decisions on historical records and controlled cutback are required before production approval. |

## Build, changed files and owner decision

The candidate retains the Composer and npm lockfiles. The release bundle records their hashes, selected package and runtime versions, complete dependency inventory and SHA-256 hashes for the Vite manifest and generated assets. Production-style verification installs without dev dependencies, checks required PHP modules, builds assets, caches configuration/routes/views, validates HTTP responses with debug disabled and boots both workers with a synthetic mailer and private SQLite store. The matching source, `vendor` tree and all hashed Vite output must deploy together. Provision PHP 8.2–8.4 with the lockfile platform requirements and Linux CLI PCNTL for worker timeouts.

| Changed file | Purpose |
| --- | --- |
| `app/Jobs/SendStaffInvitation.php` | Move SMTP after the short state check and before token-checked acknowledgement. |
| `tests/Integration/staff-concurrency.php` | Test the real default worker with delayed invitation delivery, independent write and concurrent resend. |
| `tests/Support/ConcurrencyScenarios.php`, `tests/Integration/concurrency-runner-controls.php`, `.github/workflows/tests.yml` | Require the new case and retain every existing concurrency invariant and gate. |
| `docs/releases/phase-4c-acceptance.md`, `docs/releases/phase-4d-staging-checklist.md` | Integrate evidence, dispositions and target-host acceptance requirements. |

Owner and independent reviewers should verify the exact-head CI results, compare the release manifest and evidence, review the focused lock fix and approve the explicit material dispositions. Keep the PR in draft pending both reviews. Phase 4C GO advances only to owner-authorized staging acceptance. Production remains **NO-GO** pending the checklist below.

[Phase 4D staging and owner acceptance](phase-4d-staging-checklist.md)
