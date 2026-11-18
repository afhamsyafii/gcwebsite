# Phase 3A — Unfinished features and verified defects

Audited source: **`6f4c3651ddda547fd44684f0b87dea538c5b59de`**, 18 November 2026, Asia/Kuala_Lumpur. Counts and unique primary statuses come only from [FEATURE-INVENTORY](FEATURE-INVENTORY.md). This report groups shared root causes instead of duplicating them under every module. Each referenced capability retains its own primary status in the inventory.

No P0 issue was established by this feature audit. This is not an exhaustive security clean bill. P1 = core function broken/unusable or unresolved significant release dependency; P2 = important missing connection/verification with system otherwise usable; P3 = minor defect, cleanup or expressly deferred enhancement. Effort S/M/L/XL denotes relative complexity, not duration.

“Verified source contract” is deliberately distinguished from a full HTTP/DB exercise. Database writes, live mail, deployment and production access are excluded. Cosmetic/label/404 issues are identified separately from core persistence and navigation defects.

## Public Website

### U01 — Complete the existing public Insight read path (P1, M)

| Feature ID | Module / feature | Interface | Layer | Primary status | Evidence |
|---|---|---|---|---|---|
| IN01 | Insights / Public Insight detail | Public /insights/{slug}; home Read more | Frontend / backend rendering | BROKEN | [routes/web.php:35](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/routes/web.php#L35)<br>[app/Http/Controllers/Frontend/InsightController.php:37](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Frontend/InsightController.php#L37)<br>[resources/views/frontend/insights/show.blade.php (empty file)](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/frontend/insights/show.blade.php) |
| IN02 | Insights / Public listing and event/news browsing | Public /insights | Frontend / backend rendering | PARTIAL | [routes/web.php:32](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/routes/web.php#L32)<br>[resources/views/frontend/insights/index.blade.php:1](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/frontend/insights/index.blade.php#L1) |

**Expected behavior:** Published Insights open from home and a usable public listing; drafts remain inaccessible.

**Actual behavior:** Detail handler returns null; detail view is empty; listing is a layout shell.

**Reproduction / evidence limits:** Direct call of the actual show method returns null. Route and template resolution confirm the gap; no database read is necessary.

**Impact:** Visitors cannot read articles already created and published in CMS; news/event public browsing is incomplete.

**Recommended next action:** Finish the existing public index/detail implementation and populated/empty/not-found states, retaining public layouts.

**Verification confidence:** High: source/contract verified; runtime scope stated

### U02 — Connect existing career vacancies and application intake (P1, L)

| Feature ID | Module / feature | Interface | Layer | Primary status | Evidence |
|---|---|---|---|---|---|
| CA02 | Careers / Public vacancy list/detail | Public /careers and intended /careers/{slug} | Frontend / backend rendering | PARTIAL | [routes/web.php:20](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/routes/web.php#L20)<br>[resources/views/frontend/careers.blade.php:1](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/frontend/careers.blade.php#L1)<br>[app/Http/Controllers/Frontend/CareerController.php:14](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Frontend/CareerController.php#L14) |
| CA03 | Careers / Visitor application intake | Intended public career application | Frontend / backend rendering | BACKEND ONLY | [app/Http/Controllers/Frontend/CareerApplicationController.php:16](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Frontend/CareerApplicationController.php#L16)<br>[routes/web.php:20](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/routes/web.php#L20) |

**Expected behavior:** Open vacancies lead to a detail and validated private-document application form, with truthful receipt.

**Actual behavior:** Active Careers view is empty; intended controllers are unregistered and nested views absent. Dormant create uses career.title and redirects to an unregistered URL.

**Reproduction / evidence limits:** 178-route enumeration has only GET /careers for the public career family. View existence checks return false for the three intended nested templates.

**Impact:** Careers CTA cannot recruit; the admin applicant database has no working visitor intake.

**Recommended next action:** Complete the existing Career → Application flow; reconcile career_title/description fields before adding routes. Reuse private document validation and protected admin downloads.

**Verification confidence:** High: source/contract verified; runtime scope stated

### U03 — Repair existing call-to-action and contact destinations (P2, S)

| Feature ID | Module / feature | Interface | Layer | Primary status | Evidence |
|---|---|---|---|---|---|
| H02 | Homepage / Get Started hero action | Public / | Frontend / backend rendering | UI ONLY | [resources/views/frontend/home.blade.php:23](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/frontend/home.blade.php#L23) |
| N03 | Public navigation / Footer logo and mobile contact CTA | Shared public layout | Frontend / backend rendering | BROKEN | [resources/views/components/front-layout.blade.php:138](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/components/front-layout.blade.php#L138)<br>[resources/views/components/front-layout.blade.php:271](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/components/front-layout.blade.php#L271) |
| N04 | Public navigation / Consultation video play control | Public inner-page CTA | Frontend / backend rendering | UI ONLY | [resources/views/components/page-layout.blade.php:42](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/components/page-layout.blade.php#L42) |
| CT02 | Contacts / Company email/telephone click actions | Public contact methods | Frontend / backend rendering | BROKEN | [resources/views/frontend/contact.blade.php:31](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/frontend/contact.blade.php#L31)<br>[resources/views/frontend/contact.blade.php:41](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/frontend/contact.blade.php#L41) |

**Expected behavior:** Existing links initiate the advertised contact, home or media action using current company data.

**Actual behavior:** Hero has empty href, footer logo targets absent index.html, mobile contact uses #about, contact mail/phone hrefs are hardcoded, and CTA play has no media source.

**Reproduction / evidence limits:** Source hrefs plus route/file lookup; actual action values are independent of database display fields.

**Impact:** Dead journeys or contacting placeholder destinations; cosmetic labels can conceal functional failure.

**Recommended next action:** Choose the existing intended destinations, bind click targets to safe current settings, and complete or remove unsupported play affordance only after product decision.

**Verification confidence:** High: source/contract verified; runtime scope stated

### U08 — Resolve recognition-versus-partner content semantics (P3, S)

| Feature ID | Module / feature | Interface | Layer | Primary status | Evidence |
|---|---|---|---|---|---|
| H06 | Homepage / Recognition content distinction | Public hero recognition strip | Frontend / backend rendering | NOT VERIFIED | [resources/views/frontend/home.blade.php:32](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/frontend/home.blade.php#L32)<br>[resources/views/frontend/home.blade.php:51](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/frontend/home.blade.php#L51) |

**Expected behavior:** Recognition labels reflect intentionally curated data, whether shared or independent.

**Actual behavior:** Both strips iterate the same Partner collection with no distinction.

**Reproduction / evidence limits:** Home lines 32/51 use identical collection and attributes.

**Impact:** Misleading editorial ownership or duplicated logos; no evidence of an existing awards management module.

**Recommended next action:** Confirm intended sharing first; relabel/use existing data appropriately or separately approve new curation.

**Verification confidence:** High for shared source; product intent unverified

### U15 — Remove reproducible mobile/optional-element JavaScript failures (P2, S)

| Feature ID | Module / feature | Interface | Layer | Primary status | Evidence |
|---|---|---|---|---|---|
| N02 | Public navigation / Mobile dropdown interaction | Shared public side menu | Frontend / backend rendering | BROKEN | [resources/views/components/front-layout.blade.php:224](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/components/front-layout.blade.php#L224)<br>[resources/views/components/front-layout.blade.php:380](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/components/front-layout.blade.php#L380) |
| N06 | Public navigation / Optional DOM handlers across pages | Public main1.js | Frontend / backend rendering | BROKEN | [resources/js/main1.js:380](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/js/main1.js#L380)<br>[resources/js/main1.js:389](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/js/main1.js#L389) |

**Expected behavior:** Shared scripts run cleanly on pages with or without each optional component.

**Actual behavior:** Dropdown handler expects an i absent from generated anchors; carousel and drop-area listeners dereference optional null elements.

**Reproduction / evidence limits:** Executed source-faithful DOM fragments in existing Chromium with all networking blocked: null.classList on dropdown and null.addEventListener without carousel.

**Impact:** Mobile menu handler terminates early; shared script throws on pages lacking optional widgets. Full page visual regressions were not exercised here.

**Recommended next action:** Guard optional nodes and align dropdown markup/handler, keeping existing layout and interaction design.

**Verification confidence:** High: source/contract verified; runtime scope stated

### U16 — Forward page breadcrumb/title props (P3, S)

| Feature ID | Module / feature | Interface | Layer | Primary status | Evidence |
|---|---|---|---|---|---|
| N05 | Public navigation / Inner-page breadcrumb/title forwarding | All x-page-layout consumers | Frontend / backend rendering | BROKEN | [resources/views/components/page-layout.blade.php:16](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/components/page-layout.blade.php#L16)<br>[app/View/Components/Breadcrumb.php:14](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/View/Components/Breadcrumb.php#L14) |

**Expected behavior:** Inner-page caller title/trail reaches the existing Breadcrumb component.

**Actual behavior:** x-page-layout invokes x-breadcrumb without title/links; defaults are null/[].

**Reproduction / evidence limits:** Actual parent invocation and Breadcrumb constructor inspected.

**Impact:** Blank title/trail in the existing header; not a request to redesign hero areas.

**Recommended next action:** Forward current props and provide explicit safe defaults.

**Verification confidence:** High: source/contract verified; runtime scope stated

### U26 — Remove or resolve redundant missing asset references (P3, S)

| Feature ID | Module / feature | Interface | Layer | Primary status | Evidence |
|---|---|---|---|---|---|
| AS02 | Assets/build / Legacy asset references | Shared public/admin layouts | Frontend / backend rendering | BROKEN | [resources/views/components/front-layout.blade.php:42](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/components/front-layout.blade.php#L42)<br>[resources/views/layouts/admin.blade.php:33](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/layouts/admin.blade.php#L33)<br>[resources/views/layouts/admin.blade.php:359](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/layouts/admin.blade.php#L359) |

**Expected behavior:** Rendered asset URLs exist in the deployed build/storage contract.

**Actual behavior:** Three legacy css/js URLs are absent from Git alongside working Vite includes.

**Reproduction / evidence limits:** Filesystem resolution of literal asset() paths; deployment-only copies not inspected.

**Impact:** Avoidable 404s and confusing duplicate load contracts; no evidence that Vite styling is missing.

**Recommended next action:** Use the existing Vite pipeline as intended, or explicitly provide required legacy assets after checking deployment consumers.

**Verification confidence:** High: source/contract verified; runtime scope stated

### U33 — Connect existing SEO metadata to actual public content (P2, M)

| Feature ID | Module / feature | Interface | Layer | Primary status | Evidence |
|---|---|---|---|---|---|
| SE01 | SEO / Metadata delivery and index-discovery configuration | Public layout and Insight SEO fields | Frontend / backend rendering | PARTIAL | [resources/views/components/front-layout.blade.php:10](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/components/front-layout.blade.php#L10)<br>[resources/views/admin/insights/edit.blade.php:102](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/admin/insights/edit.blade.php#L102)<br>[public/robots.txt:1](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/public/robots.txt#L1) |

**Expected behavior:** Stored editorial metadata is used by its intended public page, with intentional indexing configuration.

**Actual behavior:** Global company tags only; Insight metadata fields exist but public detail is empty. Robots permits all; no tracked sitemap/canonical/structured data implementation found.

**Reproduction / evidence limits:** Layout/meta fields and route/static-file inspection; no live Google/Search Console/DNS work.

**Impact:** CMS SEO edits do not affect article delivery; index-discovery behavior remains incomplete/unverified.

**Recommended next action:** Finish existing per-content metadata with the public reader; ask owner which additional indexing outputs are actually required.

**Verification confidence:** High: source/contract verified; runtime scope stated

### V01 — Public populated content and visual/integration acceptance (P2, M)

| Feature ID | Module / feature | Interface | Layer | Primary status | Evidence |
|---|---|---|---|---|---|
| H03 | Homepage / Service tab content | Public /#services | Frontend / backend rendering | NOT VERIFIED | [resources/views/frontend/home.blade.php:103](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/frontend/home.blade.php#L103)<br>[resources/views/frontend/home.blade.php:127](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/frontend/home.blade.php#L127) |
| H05 | Homepage / Latest published Insight cards | Public / | Frontend / backend rendering | NOT VERIFIED | [resources/views/frontend/home.blade.php:464](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/frontend/home.blade.php#L464)<br>[resources/views/frontend/home.blade.php:514](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/frontend/home.blade.php#L514) |
| AB01 | About / Company story, imagery and video | Public /about-us | Frontend / backend rendering | NOT VERIFIED | [resources/views/frontend/about.blade.php:1](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/frontend/about.blade.php#L1)<br>[resources/views/frontend/about.blade.php:74](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/frontend/about.blade.php#L74) |
| AB02 | About / Team and social links | Public /about-us | Frontend / backend rendering | NOT VERIFIED | [resources/views/frontend/about.blade.php:134](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/frontend/about.blade.php#L134)<br>[app/Models/Employee.php:15](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Models/Employee.php#L15) |
| N01 | Public navigation / Header/footer/sidebar menu rendering | Shared public layout | Frontend / backend rendering | NOT VERIFIED | [resources/views/components/front-layout.blade.php:50](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/components/front-layout.blade.php#L50)<br>[resources/views/components/front-layout.blade.php:148](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/components/front-layout.blade.php#L148) |
| SV01 | Services / Public catalog/detail content | Public /services and /services/{slug} | Frontend / backend rendering | NOT VERIFIED | [resources/views/frontend/services/index.blade.php:40](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/frontend/services/index.blade.php#L40)<br>[app/Http/Controllers/Frontend/ServiceController.php:82](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Frontend/ServiceController.php#L82) |
| PD02 | Products / Public software catalog and pricing presentation | Public /software-solutions | Frontend / backend rendering | NOT VERIFIED | [resources/views/frontend/product.blade.php:24](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/frontend/product.blade.php#L24)<br>[resources/views/frontend/product.blade.php:68](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/frontend/product.blade.php#L68) |

**Expected behavior:** Each listed feature works through its intended existing interface with the actual approved schema/integration.

**Actual behavior:** The source chain exists, but no authorized target database or external integration was inspected or changed. Prior tests do not prove these full workflows.

**Reproduction / evidence limits:** Read-only source trace; exact-main CI scope; no live data, emails or database-writing exercises.

**Impact:** Release confidence is incomplete; this status is not a confirmed application failure.

**Recommended next action:** Run the listed targeted staging acceptance checks once a safe isolated environment and fixture permission are provided in an implementation/verification phase.

**Verification confidence:** High confidence in verification gap; runtime functionality intentionally unverified

Verification is needed individually for these existing capabilities:

- **H03 — Service tab content:** Real records, image paths, ordering and populated tab interactions have not been exercised by the existing smoke. Confirm `services` persistence/retrieval and the intended Public /#services feedback without interpreting source presence as successful runtime behavior.
- **H05 — Latest published Insight cards:** Data-driven cards exist; populated-card rendering is untested. Their destination is separately confirmed broken in IN01. Confirm `insights + insight_categories` persistence/retrieval and the intended Public / feedback without interpreting source presence as successful runtime behavior.
- **AB01 — Company story, imagery and video:** Static narrative is identified, not automatically treated as missing CMS functionality. Full rendering/video/CDN UAT was not run. Confirm `No editorial model for story` persistence/retrieval and the intended Public /about-us feedback without interpreting source presence as successful runtime behavior.
- **AB02 — Team and social links:** Public consumer and safe URL accessors exist; populated ordering/images and CMS-to-page updates need UAT. Confirm `employees` persistence/retrieval and the intended Public /about-us feedback without interpreting source presence as successful runtime behavior.
- **N01 — Header/footer/sidebar menu rendering:** Leaf links are wired. Actual configured menus, grandchildren and data-specific URLs were not read. MN02/MN03 describe separate editing limitations. Confirm `menus + menu_items` persistence/retrieval and the intended Shared public layout feedback without interpreting source presence as successful runtime behavior.
- **SV01 — Public catalog/detail content:** Real public route/controller/view exists. Populated content, related lists and layout not exercised in current non-writing checks. Confirm `services; sanitized service_content` persistence/retrieval and the intended Public /services and /services/{slug} feedback without interpreting source presence as successful runtime behavior.
- **PD02 — Public software catalog and pricing presentation:** Catalog is already database-driven. Do not replace it with the unused Frontend ProductController. Visibility defect PD04 remains separate. Confirm `Active products; pricing relation unfiltered` persistence/retrieval and the intended Public /software-solutions feedback without interpreting source presence as successful runtime behavior.

## Admin Panel

### U04 — Correct post-mutation route names for tags and service deletion (P1, S)

| Feature ID | Module / feature | Interface | Layer | Primary status | Evidence |
|---|---|---|---|---|---|
| SV05 | Services / Delete completion feedback | Admin delete | Admin frontend / backend / database | BROKEN | [app/Http/Controllers/Admin/ServiceController.php:145](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Admin/ServiceController.php#L145)<br>[routes/web.php:72](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/routes/web.php#L72) |
| TX02 | Taxonomy / Tag mutation completion | Admin /admin/tags modals | Admin frontend / backend / database | BROKEN | [app/Http/Controllers/Admin/TagController.php:50](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Admin/TagController.php#L50)<br>[app/Http/Controllers/Admin/TagController.php:96](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Admin/TagController.php#L96)<br>[app/Http/Controllers/Admin/TagController.php:120](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Admin/TagController.php#L120) |

**Expected behavior:** A successful mutation returns to its existing listing with clear success; a failed mutation remains failed.

**Actual behavior:** Actual names are tags.index/services.index; controllers redirect to admin.tags.index/admin.services.index. Tag store/update catches after commit, so an error response may follow a persisted write.

**Reproduction / evidence limits:** Database-free route() calls reproduce RouteNotFoundException for both names; no mutation was executed.

**Impact:** Core taxonomy actions look unsuccessful after persistence, encouraging duplicate submissions; service deletion ends in an error.

**Recommended next action:** Correct aliases/redirects and transaction/error boundaries without removing functionality. Media’s dormant invalid aliases belong to U05.

**Verification confidence:** High: source/contract verified; runtime scope stated

### U05 — Finish or explicitly retire the dormant media library (P2, M)

| Feature ID | Module / feature | Interface | Layer | Primary status | Evidence |
|---|---|---|---|---|---|
| MD01 | Media library / Media administration and picker integration | No active route/sidebar; four empty admin views | Admin frontend / backend / database | BACKEND ONLY | [app/Http/Controllers/Admin/MediaLibraryController.php:17](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Admin/MediaLibraryController.php#L17)<br>[resources/views/admin/media_library/index.blade.php (empty file)](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/admin/media_library/index.blade.php)<br>[routes/web.php:38](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/routes/web.php#L38) |

**Expected behavior:** If retained, permitted admins can browse/upload/edit/delete reusable media through real screens.

**Actual behavior:** No route/sidebar registration; all four views zero bytes; backend redirects reference an unregistered name.

**Reproduction / evidence limits:** Route enumeration, literal view byte counts and controller inspection.

**Impact:** A present controller/model can be mistaken for a usable media manager; existing CMS uploads do not automatically use it.

**Recommended next action:** Decide whether reuse/picker integration is needed, then complete this existing module under fail-closed media permissions or mark it intentionally dormant.

**Verification confidence:** High: source/contract verified; runtime scope stated

### U10 — Reconcile application status options and vacancy titles (P2, S)

| Feature ID | Module / feature | Interface | Layer | Primary status | Evidence |
|---|---|---|---|---|---|
| AP03 | Applications / On-Hold status and vacancy title display | Admin application list/detail | Admin frontend / backend / database | BROKEN | [resources/views/admin/applications/index.blade.php:38](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/admin/applications/index.blade.php#L38)<br>[resources/views/admin/applications/index.blade.php:51](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/admin/applications/index.blade.php#L51)<br>[app/Http/Controllers/Admin/CareerApplicationController.php:119](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Admin/CareerApplicationController.php#L119) |

**Expected behavior:** Every shown status is accepted and the applied-for career title displays correctly.

**Actual behavior:** List offers on-hold but updateStatus/update reject it; templates use career.title while schema/model use career_title.

**Reproduction / evidence limits:** Actual validator invoked without SQL returns fails=true for on-hold; field names compared to migration.

**Impact:** Recruitment review cannot use a displayed state and loses useful vacancy identity.

**Recommended next action:** Align status enum/model/UI/validators and correct display field references; keep authorization unchanged.

**Verification confidence:** High: source/contract verified; runtime scope stated

### U11 — Expose all server-paginated contacts and applications (P2, S)

| Feature ID | Module / feature | Interface | Layer | Primary status | Evidence |
|---|---|---|---|---|---|
| AP04 | Applications / List pagination/filter navigation | Admin applications | Admin frontend / backend / database | PARTIAL | [app/Http/Controllers/Admin/CareerApplicationController.php:19](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Admin/CareerApplicationController.php#L19)<br>[resources/views/admin/applications/index.blade.php:75](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/admin/applications/index.blade.php#L75) |
| CT03 | Contacts / Enquiry read/delete listing navigation | Admin /admin/contacts | Admin frontend / backend / database | PARTIAL | [app/Http/Controllers/Admin/ContactController.php:14](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Admin/ContactController.php#L14)<br>[resources/views/admin/contacts/index.blade.php:20](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/admin/contacts/index.blade.php#L20)<br>[resources/views/admin/contacts/index.blade.php:54](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/admin/contacts/index.blade.php#L54) |

**Expected behavior:** Staff can navigate/filter every matching record via normal UI.

**Actual behavior:** Controllers fetch ten rows but these views render no Laravel pager; local DataTables only sees those ten. Career filter has no form in applications view.

**Reproduction / evidence limits:** Compared paginate(10) controllers to full short templates; no ->links() present.

**Impact:** Records past the first ten are practically hidden; local search is not a global database search.

**Recommended next action:** Render the existing paginator and intended filter UI with query retention; avoid conflicting client/server pagination.

**Verification confidence:** High: source/contract verified; runtime scope stated

### U13 — Expose the existing product publication switch (P2, S)

| Feature ID | Module / feature | Interface | Layer | Primary status | Evidence |
|---|---|---|---|---|---|
| PD05 | Products / Product enable/disable control | Admin create/edit product | Admin frontend / backend / database | PARTIAL | [app/Http/Controllers/Admin/ProductController.php:66](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Admin/ProductController.php#L66)<br>[app/Http/Controllers/Admin/ProductController.php:135](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Admin/ProductController.php#L135)<br>[app/Models/Product.php:25](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Models/Product.php#L25) |

**Expected behavior:** Authorized staff can intentionally activate/deactivate a product used by public active queries.

**Actual behavior:** Store forces true; edit/update lacks a status field despite existing boolean schema/scope.

**Reproduction / evidence limits:** ProductController create/update fields and form inspection.

**Impact:** Operators cannot use an existing publication state through the CMS.

**Recommended next action:** Add an explicit permission-appropriate round-trip control in a later implementation; preserve the default for existing records.

**Verification confidence:** High: source/contract verified; runtime scope stated

### U17 — Connect existing page-specific editor assets (P2, S)

| Feature ID | Module / feature | Interface | Layer | Primary status | Evidence |
|---|---|---|---|---|---|
| IN05 | Insights / Editor and searchable tag enhancement | Admin Insight form | Admin frontend / backend / database | PARTIAL | [resources/views/admin/insights/create.blade.php:141](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/admin/insights/create.blade.php#L141)<br>[resources/views/layouts/admin.blade.php:349](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/layouts/admin.blade.php#L349)<br>[resources/views/components/form-content.blade.php:13](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/components/form-content.blade.php#L13) |

**Expected behavior:** Requested tag enhancement scripts/styles actually render in the admin layout.

**Actual behavior:** Insight forms push stacks but base layout has no @stack outlet. Native select and Summernote remain available.

**Reproduction / evidence limits:** Literal @push producers versus missing stack consumers.

**Impact:** Searchable tags and page-specific initialization are absent; not proof that content saving or Summernote is broken.

**Recommended next action:** Wire required assets once and confirm editor/library compatibility, retaining the existing theme.

**Verification confidence:** High: source/contract verified; runtime scope stated

### U18 — Expose and preserve existing Insight filters (P2, S)

| Feature ID | Module / feature | Interface | Layer | Primary status | Evidence |
|---|---|---|---|---|---|
| IN06 | Insights / Category/status list filtering | Admin Insights list | Admin frontend / backend / database | BACKEND ONLY | [app/Http/Controllers/Admin/InsightController.php:20](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Admin/InsightController.php#L20)<br>[resources/views/admin/insights/index.blade.php:15](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/admin/insights/index.blade.php#L15) |

**Expected behavior:** Existing category/status filters are usable through UI and survive pagination.

**Actual behavior:** Controller supports URL parameters but no filter controls or withQueryString exists.

**Reproduction / evidence limits:** Controller query lines 20–29 and full listing template inspected.

**Impact:** Operators cannot normally use filtering; crafted filter URLs reset across pages.

**Recommended next action:** Connect small existing filter controls and preserve only validated query state.

**Verification confidence:** High: source/contract verified; runtime scope stated

### U20 — Complete and bound the existing visitor analytics path (P2, M)

| Feature ID | Module / feature | Interface | Layer | Primary status | Evidence |
|---|---|---|---|---|---|
| DA02 | Dashboard / Visitor analytics data collection | Dashboard visitor cards/chart/table | Admin frontend / backend / database | PARTIAL | [app/Http/Controllers/Admin/DashboardController.php:75](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Admin/DashboardController.php#L75)<br>[app/Models/Visitor.php:9](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Models/Visitor.php#L9)<br>[bootstrap/app.php:14](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/bootstrap/app.php#L14) |
| DA03 | Dashboard / This Month visitor count | Dashboard visitor filter | Admin frontend / backend / database | BROKEN | [app/Http/Controllers/Admin/DashboardController.php:76](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Admin/DashboardController.php#L76) |

**Expected behavior:** Chart has an intentional data source and month filters use the intended calendar period.

**Actual behavior:** Only reads exist; no collection middleware/ingest write found. whereMonth without whereYear combines years.

**Reproduction / evidence limits:** Repository-wide first-party Visitor/visited_at usage search and DashboardController:75–85.

**Impact:** Current stats may remain empty or depend on an undocumented external importer; month results can be inaccurate.

**Recommended next action:** Confirm intended data source/privacy/retention and implement only approved tracking or document importer; correct calendar predicates.

**Verification confidence:** High: source/contract verified; runtime scope stated

### U34 — Render supported client attachment types truthfully (P3, S)

| Feature ID | Module / feature | Interface | Layer | Primary status | Evidence |
|---|---|---|---|---|---|
| CL03 | Clients / Accepted client-document previews | Admin client list/edit attachment display | Admin frontend / backend / database | PARTIAL | [app/Http/Controllers/Admin/ClientController.php:38](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Admin/ClientController.php#L38)<br>[resources/views/admin/clients/index.blade.php:36](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/admin/clients/index.blade.php#L36)<br>[resources/views/admin/clients/edit.blade.php:30](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/admin/clients/edit.blade.php#L30) |

**Expected behavior:** Every accepted client attachment has a usable type-appropriate view/retrieval affordance.

**Actual behavior:** Client upload validation accepts documents but list/edit always emit an img element and no document link.

**Reproduction / evidence limits:** Actual accepted extensions and emitted markup compared; no file uploaded during audit.

**Impact:** Legitimate non-image documents appear as broken previews rather than a usable attachment.

**Recommended next action:** Keep approved file functionality and render an image preview or safe document/download control appropriate to type; confirm whether the field is actually intended to be image-only before narrowing it.

**Verification confidence:** High for type/markup mismatch; persisted file retrieval unverified

### V02 — Legacy CMS happy-path CRUD and upload acceptance (P2, M)

| Feature ID | Module / feature | Interface | Layer | Primary status | Evidence |
|---|---|---|---|---|---|
| SV02 | Services / Admin listing/edit and populated create | Admin /admin/services | Admin frontend / backend / database | NOT VERIFIED | [app/Http/Controllers/Admin/ServiceController.php:16](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Admin/ServiceController.php#L16)<br>[resources/views/admin/services/edit.blade.php:1](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/admin/services/edit.blade.php#L1) |
| PD01 | Products / Admin products and feature rows | Admin /admin/products | Admin frontend / backend / database | NOT VERIFIED | [app/Http/Controllers/Admin/ProductController.php:35](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Admin/ProductController.php#L35)<br>[app/Models/Product.php:34](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Models/Product.php#L34) |
| PD03 | Products / Price-plan administration | Admin product Pricing screen | Admin frontend / backend / database | NOT VERIFIED | [app/Http/Controllers/Admin/ProductPricingController.php:15](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Admin/ProductPricingController.php#L15)<br>[resources/views/admin/products/pricing.blade.php:28](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/admin/products/pricing.blade.php#L28) |
| TX01 | Taxonomy / Category modal CRUD | Admin /admin/categories | Admin frontend / backend / database | NOT VERIFIED | [resources/views/admin/categories/index.blade.php:68](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/admin/categories/index.blade.php#L68)<br>[app/Http/Controllers/Admin/InsightCategoryController.php:34](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Admin/InsightCategoryController.php#L34) |
| CA01 | Careers / Admin vacancy CRUD | Admin /admin/careers | Admin frontend / backend / database | NOT VERIFIED | [app/Http/Controllers/Admin/CareerController.php:33](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Admin/CareerController.php#L33)<br>[resources/views/admin/careers/index.blade.php:22](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/admin/careers/index.blade.php#L22) |
| PT01 | Partners / Partner CRUD and public logo feeds | Admin /admin/partners → home | Admin frontend / backend / database | NOT VERIFIED | [app/Http/Controllers/Admin/PartnerController.php:33](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Admin/PartnerController.php#L33)<br>[resources/views/frontend/home.blade.php:40](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/frontend/home.blade.php#L40) |
| IS01 | Institutions / Institution CRUD and public logo feed | Admin /admin/institutions → home | Admin frontend / backend / database | NOT VERIFIED | [app/Http/Controllers/Admin/InstitutionController.php:32](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Admin/InstitutionController.php#L32)<br>[resources/views/frontend/home.blade.php:349](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/frontend/home.blade.php#L349) |
| EM01 | Employees / Employee CRUD and team ordering | Admin /admin/employees → About | Admin frontend / backend / database | NOT VERIFIED | [app/Http/Controllers/Admin/EmployeeController.php:34](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Admin/EmployeeController.php#L34)<br>[resources/views/frontend/about.blade.php:134](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/frontend/about.blade.php#L134) |
| CL01 | Clients / Client file CRUD | Admin /admin/clients | Admin frontend / backend / database | NOT VERIFIED | [app/Http/Controllers/Admin/ClientController.php:33](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Admin/ClientController.php#L33)<br>[resources/views/admin/clients/index.blade.php:22](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/admin/clients/index.blade.php#L22) |
| ST01 | Company settings / Company/contact/map/social settings | Admin /admin/company-setting → shared public layout | Admin frontend / backend / database | NOT VERIFIED | [app/Http/Controllers/Admin/CompanyDetailController.php:59](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Admin/CompanyDetailController.php#L59)<br>[app/Models/CompanyDetails.php:37](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Models/CompanyDetails.php#L37) |
| MN01 | Menus / Menu container CRUD and locations | Admin /admin/menus | Admin frontend / backend / database | NOT VERIFIED | [app/Http/Controllers/Admin/MenuController.php:22](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Admin/MenuController.php#L22)<br>[database/migrations/2026_01_22_073355_create_menus_table.php:17](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/database/migrations/2026_01_22_073355_create_menus_table.php#L17) |

**Expected behavior:** Each listed feature works through its intended existing interface with the actual approved schema/integration.

**Actual behavior:** The source chain exists, but no authorized target database or external integration was inspected or changed. Prior tests do not prove these full workflows.

**Reproduction / evidence limits:** Read-only source trace; exact-main CI scope; no live data, emails or database-writing exercises.

**Impact:** Release confidence is incomplete; this status is not a confirmed application failure.

**Recommended next action:** Run the listed targeted staging acceptance checks once a safe isolated environment and fixture permission are provided in an implementation/verification phase.

**Verification confidence:** High confidence in verification gap; runtime functionality intentionally unverified

Verification is needed individually for these existing capabilities:

- **SV02 — Admin listing/edit and populated create:** Base path exists; no successful real DB/media CRUD exercise was performed. Known exceptions are separate SV03–SV05. Confirm `services` persistence/retrieval and the intended Admin /admin/services feedback without interpreting source presence as successful runtime behavior.
- **PD01 — Admin products and feature rows:** Create/edit/delete/pricing links exist; product CRUD/image persistence not demonstrated by security-route tests. Confirm `products + product_features` persistence/retrieval and the intended Admin /admin/products feedback without interpreting source presence as successful runtime behavior.
- **PD03 — Price-plan administration:** Bound create/update/delete forms and permission checks exist. Single-popular-plan updates are not transactional/uniquely constrained; concurrency not newly tested. Confirm `product_pricing` persistence/retrieval and the intended Admin product Pricing screen feedback without interpreting source presence as successful runtime behavior.
- **TX01 — Category modal CRUD:** Normal modal create/edit/delete wiring is present; dedicated route defects are isolated under LC01. Real CRUD not verified. Confirm `insight_categories + insights` persistence/retrieval and the intended Admin /admin/categories feedback without interpreting source presence as successful runtime behavior.
- **CA01 — Admin vacancy CRUD:** Admin capability exists but was not exercised with persisted fixtures. Its generated show route is separately incomplete. Confirm `careers` persistence/retrieval and the intended Admin /admin/careers feedback without interpreting source presence as successful runtime behavior.
- **PT01 — Partner CRUD and public logo feeds:** End-to-end connection exists; no populated CRUD exercise. Media failure ordering shared with U23. Confirm `partners/public disk` persistence/retrieval and the intended Admin /admin/partners → home feedback without interpreting source presence as successful runtime behavior.
- **IS01 — Institution CRUD and public logo feed:** Wired; real uploaded assets and empty/populated states need UAT. Confirm `institutions/public disk` persistence/retrieval and the intended Admin /admin/institutions → home feedback without interpreting source presence as successful runtime behavior.
- **EM01 — Employee CRUD and team ordering:** Wired. Missing numeric validation/default handling for sort_order and media failure cases need acceptance. Confirm `employees/public disk` persistence/retrieval and the intended Admin /admin/employees → About feedback without interpreting source presence as successful runtime behavior.
- **CL01 — Client file CRUD:** Admin interface exists; accepted PDF/DOC types and previews require testing instead of assuming all files are logos. Confirm `clients/public disk` persistence/retrieval and the intended Admin /admin/clients feedback without interpreting source presence as successful runtime behavior.
- **ST01 — Company/contact/map/social settings:** Legitimate settings CRUD, arbitrary actual records and storage URLs not exercised. URL rejection tests do not establish full editor usability. Confirm `company_details/public disk` persistence/retrieval and the intended Admin /admin/company-setting → shared public layout feedback without interpreting source presence as successful runtime behavior.
- **MN01 — Menu container CRUD and locations:** Listings/create/edit/delete and public reads exist. Duplicate location selection and actual menu contents require UAT. Confirm `menus + cascading menu_items` persistence/retrieval and the intended Admin /admin/menus feedback without interpreting source presence as successful runtime behavior.

## Backend Logic

### U06 — Align optional CMS inputs with the checked-in schema (P1, S)

| Feature ID | Module / feature | Interface | Layer | Primary status | Evidence |
|---|---|---|---|---|---|
| SV03 | Services / Optional service media on create | Admin create form | Backend / queue / authorization or test integration | BROKEN | [app/Http/Controllers/Admin/ServiceController.php:36](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Admin/ServiceController.php#L36)<br>[app/Http/Controllers/Admin/ServiceController.php:46](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Admin/ServiceController.php#L46)<br>[database/migrations/2025_11_13_030959_create_services_table.php:19](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/database/migrations/2025_11_13_030959_create_services_table.php#L19) |
| EM02 | Employees / Optional employee ordering input | Admin employee create | Backend / queue / authorization or test integration | BROKEN | [app/Http/Controllers/Admin/EmployeeController.php:44](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Admin/EmployeeController.php#L44)<br>[app/Http/Controllers/Admin/EmployeeController.php:56](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Admin/EmployeeController.php#L56)<br>[database/migrations/2025_11_13_030851_create_employees_table.php:22](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/database/migrations/2025_11_13_030851_create_employees_table.php#L22) |

**Expected behavior:** Valid form submissions either provide required media or persist documented nullable/default values.

**Actual behavior:** Service validation permits absent files but create writes null into NOT NULL icon/image columns. Employee validation permits a missing sort_order but create explicitly writes null into its NOT NULL default-0 column.

**Reproduction / evidence limits:** Compared actual validation/data arrays to service and employee migrations; explicit null does not invoke a column default. No live INSERT performed.

**Impact:** Valid-looking service and employee create requests can fail persistence on the checked-in schema when optional inputs are left blank.

**Recommended next action:** Agree required/optional behavior, normalize employee ordering to a validated integer/default, and align forms/validation/schema while preserving existing data and media.

**Verification confidence:** High: source/contract verified; runtime scope stated

### U19 — Make contact/quote receipt truthful when mail fails (P2, M)

| Feature ID | Module / feature | Interface | Layer | Primary status | Evidence |
|---|---|---|---|---|---|
| RS02 | Cross-module resilience / Truthful contact/quote completion under mail failure | Public contact/quote → admin inbox/notification | Backend / queue / authorization or test integration | PARTIAL | [app/Http/Controllers/Frontend/ContactController.php:35](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Frontend/ContactController.php#L35)<br>[app/Http/Controllers/Frontend/ServiceController.php:37](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Frontend/ServiceController.php#L37) |

**Expected behavior:** Receipt reflects durable enquiry capture and reliable notification/delivery state without accidental duplicates.

**Actual behavior:** Contact inserted before uncaught synchronous Mail::send; Notification and success occur afterward. Quote lookup also dereferences first() without not-found guard.

**Reproduction / evidence limits:** Static execution order identified; no mail, fault injection or DB mutation performed.

**Impact:** A provider failure can leave a saved enquiry with error response/no notification and encourage duplicate resubmission.

**Recommended next action:** Define durable receipt and delivery failure behavior, handle missing service slugs and verify retries; do not conflate SMTP delivery with DB capture.

**Verification confidence:** High for source ordering; fault outcome not exercised in this audit

### U25 — Handle generated-slug collisions with useful validation (P2, S)

| Feature ID | Module / feature | Interface | Layer | Primary status | Evidence |
|---|---|---|---|---|---|
| IN07 | Insights / Title-derived slug collision handling | Admin Insight/page create | Backend / queue / authorization or test integration | PARTIAL | [app/Services/CmsPublishing.php:81](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Services/CmsPublishing.php#L81)<br>[app/Http/Controllers/Admin/InsightController.php:122](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Admin/InsightController.php#L122)<br>[app/Services/CmsPublishing.php:62](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Services/CmsPublishing.php#L62) |

**Expected behavior:** Accepted article/page create requests produce a usable unique URL or actionable validation feedback.

**Actual behavior:** Slug is generated after validation; duplicate generated values hit a unique database constraint with no recovery path.

**Reproduction / evidence limits:** Actual generator and unique migration constraints compared; no INSERT performed.

**Impact:** Ordinary repeated titles/slug-equivalent text can produce a server persistence error.

**Recommended next action:** Validate/reconcile generated slug uniqueness, without changing existing URLs silently.

**Verification confidence:** High source contract; real-engine duplicate creation not executed

### U27 — Expand regression proof only around prioritized existing workflows (P2, M)

| Feature ID | Module / feature | Interface | Layer | Primary status | Evidence |
|---|---|---|---|---|---|
| QA02 | Quality/CI / Legacy CMS end-to-end coverage | Current tests and browser scripts | Backend / queue / authorization or test integration | PARTIAL | [tests/Browser/staff-management.py:1](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/tests/Browser/staff-management.py#L1)<br>[tests/Feature/Security/CriticalHardeningTest.php:143](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/tests/Feature/Security/CriticalHardeningTest.php#L143) |

**Expected behavior:** Coverage demonstrates populated editorial/intake workflows as well as authorization denials.

**Actual behavior:** Current suite strongly covers staff/security/publishing; broad legacy CRUD/mail/public navigation paths lack meaningful end-to-end coverage.

**Reproduction / evidence limits:** Read test cases and exact-main CI raw logs; browser groups focus on staff and hero smoke.

**Impact:** Green functional jobs can coexist with confirmed route/template/UI defects in this inventory.

**Recommended next action:** Add focused tests alongside each chosen implementation milestone, not a speculative giant suite during this audit.

**Verification confidence:** High: source/contract verified; runtime scope stated

### U29 — Scope explicitly deferred audit/history capabilities (P3, L)

| Feature ID | Module / feature | Interface | Layer | Primary status | Evidence |
|---|---|---|---|---|---|
| AL02 | Security audit / Search/export/external immutable audit delivery | Documented future audit scope | Backend / queue / authorization or test integration | NOT IMPLEMENTED | [docs/security/PHASE-2A-RBAC.md:99](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/docs/security/PHASE-2A-RBAC.md#L99)<br>[app/Http/Controllers/Admin/AccessController.php:88](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Admin/AccessController.php#L88) |
| AL03 | Security audit / Comprehensive CMS content activity history | Documented future content activity scope | Backend / queue / authorization or test integration | NOT IMPLEMENTED | [docs/security/PHASE-2A-RBAC.md:99](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/docs/security/PHASE-2A-RBAC.md#L99)<br>[app/Services/CmsPublishing.php:53](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Services/CmsPublishing.php#L53) |

**Expected behavior:** Any approved comprehensive history/search/export/external delivery has clear coverage and retention requirements.

**Actual behavior:** Role/account logs exist; complete content revisions, export/search and external tamper-resistant delivery do not.

**Reproduction / evidence limits:** Explicit future-work paragraph in PHASE-2A-RBAC:99; existing audit action and content services inspected.

**Impact:** Future accountability requirements are not met by the current paginated local log alone; no current role/account atomicity defect inferred.

**Recommended next action:** Have owner select the required documented subset and define privacy/retention; do not automatically implement every future idea.

**Verification confidence:** High for explicit deferred scope; future acceptance requirements need product approval

### U30 — Use truthful invitation/reminder delivery deadlines (P3, S)

| Feature ID | Module / feature | Interface | Layer | Primary status | Evidence |
|---|---|---|---|---|---|
| Q03 | Staff mail/queues / Invitation/reminder expiry wording | Invitation email | Backend / queue / authorization or test integration | PARTIAL | [app/Notifications/StaffMessage.php:24](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Notifications/StaffMessage.php#L24)<br>[app/Jobs/SendStaffInvitation.php:33](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Jobs/SendStaffInvitation.php#L33) |

**Expected behavior:** Delayed invitation mail describes its actual remaining validity.

**Actual behavior:** Invitation/reminder body always says expires in 48 hours; worker only checks pending and passes no expiration to that branch.

**Reproduction / evidence limits:** Static example: a still-pending 47-hour-old invitation can be sent with the same fixed 48-hour wording. No email sent; database expiry enforcement remains authoritative.

**Impact:** Recipients can be promised a later deadline than the stored one; no token/expiry bypass established.

**Recommended next action:** Pass and display authoritative UTC expiration as already done for verification mail.

**Verification confidence:** High: source/contract verified; runtime scope stated

### U31 — Reconcile registered scaffolding and obsolete entry points (P3, M)

| Feature ID | Module / feature | Interface | Layer | Primary status | Evidence |
|---|---|---|---|---|---|
| LC01 | Dormant/scaffold code / Registered empty/missing actions and wrong view targets | Unused resource show/create/edit paths; orphan classes/views | Backend / queue / authorization or test integration | BROKEN | [routes/web.php:71](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/routes/web.php#L71)<br>[app/Http/Controllers/Admin/InsightCategoryController.php:75](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Admin/InsightCategoryController.php#L75) |
| LC02 | Dormant/scaffold code / Unreachable duplicate controllers and stale factory | Unregistered Frontend Product/Media/Menu/Template code | Backend / queue / authorization or test integration | PARTIAL | [app/Http/Controllers/Frontend/ProductController.php:42](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Frontend/ProductController.php#L42)<br>[app/Http/Controllers/Frontend/MediaController.php:13](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Frontend/MediaController.php#L13)<br>[app/Http/Controllers/Admin/TemplateController.php:13](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Admin/TemplateController.php#L13)<br>[database/factories/NewsFactory.php:12](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/database/factories/NewsFactory.php#L12) |

**Expected behavior:** Every exposed action has deliberate behavior, and dormant code is clearly scoped.

**Actual behavior:** Career/Menu/Page show methods absent; 11 CMS methods empty; category edit returns missing categories.edit; old NewsFactory declares InfoFactory and refers to missing models; dormant product show ignores its id and missing views.

**Reproduction / evidence limits:** 178-route reflection: three missing CMS methods and 11 empty CMS methods; view existence checks; PHP syntax still passes.

**Impact:** Authorized direct URLs can fail or return blank despite being registered. Most normal category/tag edits use working modal paths, so do not misreport those solely from the unused endpoints.

**Recommended next action:** Constrain resources to implemented actions or finish genuinely intended endpoints; review unreferenced controllers/factory before removal.

**Verification confidence:** High: source/contract verified; runtime scope stated

### U32 — Scope documented MFA, Author ownership and staff retention enhancements (P3, L)

| Feature ID | Module / feature | Interface | Layer | Primary status | Evidence |
|---|---|---|---|---|---|
| FU01 | Documented future scope / MFA enrollment and recovery UX | Explicit Phase 2A future-work note | Backend / queue / authorization or test integration | NOT IMPLEMENTED | [docs/security/PHASE-2A-RBAC.md:99](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/docs/security/PHASE-2A-RBAC.md#L99) |
| FU02 | Documented future scope / Ownership-scoped Author editing | Explicit Phase 2A future-work note | Backend / queue / authorization or test integration | NOT IMPLEMENTED | [docs/security/PHASE-2A-RBAC.md:99](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/docs/security/PHASE-2A-RBAC.md#L99)<br>[app/Security/Rbac.php:190](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Security/Rbac.php#L190)<br>[tests/Feature/Security/PublishingConcurrencyTest.php:218](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/tests/Feature/Security/PublishingConcurrencyTest.php#L218) |
| FU03 | Documented future scope / Staff soft deletion and restoration/history | Explicit Phase 2A future-work note | Backend / queue / authorization or test integration | NOT IMPLEMENTED | [docs/security/PHASE-2A-RBAC.md:99](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/docs/security/PHASE-2A-RBAC.md#L99)<br>[app/Models/User.php:92](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Models/User.php#L92) |

**Expected behavior:** Separately approved future features have precise functional/security requirements.

**Actual behavior:** No MFA or staff soft-delete/restore implementation; Author create-only is deliberate, with no ownership-scoped edit model. Existing ordinary password recovery is implemented.

**Reproduction / evidence limits:** Explicit future-work note and create-only Author test.

**Impact:** These named future features are absent; current password recovery and safe create-only Author behavior are not broken.

**Recommended next action:** Owner chooses whether/when to implement; design MFA recovery or owner-based edit authorization in separate reviewed milestones.

**Verification confidence:** High for documented absence; not a current-scope completion claim

## Database / Integrations

### U09 — Make company settings bootstrap and empty-state rendering usable (P1, S)

| Feature ID | Module / feature | Interface | Layer | Primary status | Evidence |
|---|---|---|---|---|---|
| ST02 | Company settings / First-install company record handling | Public and admin base layouts | Schema / storage / external integration | BROKEN | [resources/views/components/front-layout.blade.php:8](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/components/front-layout.blade.php#L8)<br>[resources/views/layouts/admin.blade.php:13](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/layouts/admin.blade.php#L13)<br>[database/seeders/DatabaseSeeder.php:16](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/database/seeders/DatabaseSeeder.php#L16) |

**Expected behavior:** Fresh installations can initialize company settings without requiring a pre-existing row to render the base layout.

**Actual behavior:** Base public/admin layouts dereference CompanyDetails::first() before null-safe initialization; default seeder only creates Test User.

**Reproduction / evidence limits:** Checked migrations/seeder and both first property accesses; no target DB or fresh migration run.

**Impact:** Fresh/empty target installation may fail on essential public/admin pages before settings can be entered.

**Recommended next action:** Provide safe initial rendering and a deliberate non-privileged company initialization procedure; do not automatically create privileged accounts.

**Verification confidence:** High: source/contract verified; runtime scope stated

### U21 — Correct product-pricing rollback target (P2, S)

| Feature ID | Module / feature | Interface | Layer | Primary status | Evidence |
|---|---|---|---|---|---|
| OP04 | Operations/schema / Product-pricing migration rollback | Migration down() | Schema / storage / external integration | BROKEN | [database/migrations/2026_01_15_012828_create_product_pricing_table.php:14](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/database/migrations/2026_01_15_012828_create_product_pricing_table.php#L14)<br>[database/migrations/2026_01_15_012828_create_product_pricing_table.php:42](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/database/migrations/2026_01_15_012828_create_product_pricing_table.php#L42) |

**Expected behavior:** down() addresses exactly the table created by up(), with an agreed safe rollback procedure.

**Actual behavior:** Creates product_pricing but drops product_pricings.

**Reproduction / evidence limits:** Recording Schema facade executed actual up/down without invoking callbacks/SQL and produced different names.

**Impact:** A rollback leaves the actual table behind; reapply/parent drops may fail. Database-specific failure not claimed tested.

**Recommended next action:** Correct the target and test rollback/reapply using isolated schema; never run destructive rollback on populated production.

**Verification confidence:** High: source/contract verified; runtime scope stated

### U24 — Resolve page retention schema/model mismatch (P3, S)

| Feature ID | Module / feature | Interface | Layer | Primary status | Evidence |
|---|---|---|---|---|---|
| PG03 | CMS pages / Deletion semantics consistency | Admin page delete; schema retention field | Schema / storage / external integration | PARTIAL | [database/migrations/2026_01_20_022014_create_pages_table.php:21](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/database/migrations/2026_01_20_022014_create_pages_table.php#L21)<br>[app/Models/Page.php:10](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Models/Page.php#L10) |

**Expected behavior:** Deletion semantics are explicit and consistent with stored schema and operator expectations.

**Actual behavior:** deleted_at exists but Page does not use SoftDeletes; current delete is hard.

**Reproduction / evidence limits:** Migration and complete Page model inspected.

**Impact:** Unused schema may mislead maintainers into expecting retention/restore. Current hard deletion may be intentional.

**Recommended next action:** Confirm retention policy before choosing hard-delete documentation/schema cleanup or separately approved soft-delete behavior.

**Verification confidence:** High for implementation; intended retention unverified

### U28 — Disposition the still-failing picomatch dependency gate (P1, M)

| Feature ID | Module / feature | Interface | Layer | Primary status | Evidence |
|---|---|---|---|---|---|
| QA03 | Quality/CI / Dependency advisory disposition | Independent dependency-security CI gate | Schema / storage / external integration | PARTIAL | [docs/security/PICOMATCH-RISK-ACCEPTANCE-PROPOSAL.md:1](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/docs/security/PICOMATCH-RISK-ACCEPTANCE-PROPOSAL.md#L1)<br>[.github/workflows/tests.yml:113](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/.github/workflows/tests.yml#L113) |

**Expected behavior:** Dependency status and any permitted temporary risk decision are explicit and accurate.

**Actual behavior:** Main CI dependency job fails; committed acceptance proposal is pending. No patched version in inspected registry/advisory evidence.

**Reproduction / evidence limits:** Main run dependency log: 13 High entries for GHSA-fc5q-39xc-vjpf; code/lock tree identical to reviewed 97b9e39.

**Impact:** Build/watch supply-chain residual risk and unresolved release evidence; merge itself does not establish owner acceptance.

**Recommended next action:** Recheck compatible patches before implementation; otherwise obtain an authorized documented owner/policy decision without suppressing the scanner.

**Verification confidence:** High: source/contract verified; runtime scope stated

### V03 — Contact/quote live persistence and delivery acceptance (P2, M)

| Feature ID | Module / feature | Interface | Layer | Primary status | Evidence |
|---|---|---|---|---|---|
| SV06 | Services / Visitor quote request | Public service detail form | Schema / storage / external integration | NOT VERIFIED | [resources/views/frontend/services/show.blade.php:47](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/frontend/services/show.blade.php#L47)<br>[app/Http/Controllers/Frontend/ServiceController.php:26](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Frontend/ServiceController.php#L26) |
| CT01 | Contacts / Visitor contact submission | Public /contact-us POST | Schema / storage / external integration | NOT VERIFIED | [resources/views/frontend/contact.blade.php:95](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/frontend/contact.blade.php#L95)<br>[app/Http/Controllers/Frontend/ContactController.php:24](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Frontend/ContactController.php#L24) |

**Expected behavior:** Each listed feature works through its intended existing interface with the actual approved schema/integration.

**Actual behavior:** The source chain exists, but no authorized target database or external integration was inspected or changed. Prior tests do not prove these full workflows.

**Reproduction / evidence limits:** Read-only source trace; exact-main CI scope; no live data, emails or database-writing exercises.

**Impact:** Release confidence is incomplete; this status is not a confirmed application failure.

**Recommended next action:** Run the listed targeted staging acceptance checks once a safe isolated environment and fixture permission are provided in an implementation/verification phase.

**Verification confidence:** High confidence in verification gap; runtime functionality intentionally unverified

Verification is needed individually for these existing capabilities:

- **SV06 — Visitor quote request:** Connected implementation exists. Actual delivery/persistence not tested; the non-atomic mail ordering is tracked in U19. Confirm `contacts + notifications + SMTP` persistence/retrieval and the intended Public service detail form feedback without interpreting source presence as successful runtime behavior.
- **CT01 — Visitor contact submission:** Connected code is present; live mail and actual persistence are deliberately untested. Mail-failure sequencing tracked in U19. Confirm `contacts/notifications/SMTP` persistence/retrieval and the intended Public /contact-us POST feedback without interpreting source presence as successful runtime behavior.

### V04 — Applicant/vacancy deletion, retention and file reconciliation (P2, M)

| Feature ID | Module / feature | Interface | Layer | Primary status | Evidence |
|---|---|---|---|---|---|
| AP05 | Applications / Delete/parent-vacancy retention and files | Admin application/career delete | Schema / storage / external integration | NOT VERIFIED | [app/Http/Controllers/Admin/CareerApplicationController.php:96](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Admin/CareerApplicationController.php#L96)<br>[database/migrations/2025_11_13_030720_create_career_applications_table.php:16](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/database/migrations/2025_11_13_030720_create_career_applications_table.php#L16) |

**Expected behavior:** Each listed feature works through its intended existing interface with the actual approved schema/integration.

**Actual behavior:** The source chain exists, but no authorized target database or external integration was inspected or changed. Prior tests do not prove these full workflows.

**Reproduction / evidence limits:** Read-only source trace; exact-main CI scope; no live data, emails or database-writing exercises.

**Impact:** Release confidence is incomplete; this status is not a confirmed application failure.

**Recommended next action:** Run the listed targeted staging acceptance checks once a safe isolated environment and fixture permission are provided in an implementation/verification phase.

**Verification confidence:** High confidence in verification gap; runtime functionality intentionally unverified

Verification is needed individually for these existing capabilities:

- **AP05 — Delete/parent-vacancy retention and files:** Deletion paths exist. Failure recovery, parent cascade file cleanup and intended retention policy need isolated acceptance; no data deleted here. Confirm `career_applications FK cascade/private files` persistence/retrieval and the intended Admin application/career delete feedback without interpreting source presence as successful runtime behavior.

### V05 — Actual database, workers, schedules, storage and mail configuration (P2, M)

| Feature ID | Module / feature | Interface | Layer | Primary status | Evidence |
|---|---|---|---|---|---|
| Q02 | Staff mail/queues / Actual SMTP, queue workers and origin configuration | Deployment integration | Schema / storage / external integration | NOT VERIFIED | [app/Support/SecureMail.php:1](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Support/SecureMail.php#L1)<br>[config/queue.php:16](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/config/queue.php#L16)<br>[config/mail.php:17](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/config/mail.php#L17) |
| OP02 | Operations/schema / Scheduled expiry/pruning execution | CLI hourly/daily schedules | Schema / storage / external integration | NOT VERIFIED | [routes/console.php:193](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/routes/console.php#L193)<br>[routes/console.php:209](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/routes/console.php#L209) |
| OP05 | Operations/schema / Current database/files/config parity | Deployment prerequisite | Schema / storage / external integration | NOT VERIFIED | [config/database.php:19](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/config/database.php#L19)<br>[config/filesystems.php:33](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/config/filesystems.php#L33)<br>[database/seeders/DatabaseSeeder.php:16](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/database/seeders/DatabaseSeeder.php#L16) |
| QA04 | Quality/CI / Representative load and bulk-operation scaling evidence | Explicit future load/scaling scope | Schema / storage / external integration | NOT VERIFIED | [docs/security/PHASE-2A-RBAC.md:99](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/docs/security/PHASE-2A-RBAC.md#L99)<br>[tests/Integration/staff-concurrency.php:188](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/tests/Integration/staff-concurrency.php#L188) |

**Expected behavior:** Each listed feature works through its intended existing interface with the actual approved schema/integration.

**Actual behavior:** The source chain exists, but no authorized target database or external integration was inspected or changed. Prior tests do not prove these full workflows.

**Reproduction / evidence limits:** Read-only source trace; exact-main CI scope; no live data, emails or database-writing exercises.

**Impact:** Release confidence is incomplete; this status is not a confirmed application failure.

**Recommended next action:** Run the listed targeted staging acceptance checks once a safe isolated environment and fixture permission are provided in an implementation/verification phase.

**Verification confidence:** High confidence in verification gap; runtime functionality intentionally unverified

Verification is needed individually for these existing capabilities:

- **Q02 — Actual SMTP, queue workers and origin configuration:** No mail sent and no credential values inspected. Scheduler/worker/mail/provider operation cannot be established from Git; no durable outbox is claimed. Confirm `queue backend, APP_URL, encryption-key continuity` persistence/retrieval and the intended Deployment integration feedback without interpreting source presence as successful runtime behavior.
- **OP02 — Scheduled expiry/pruning execution:** Commands and tests exist; cron/schedule runner is external. This audit did not execute expiry or pruning commands. Confirm `Invitations/reservations/audit telemetry` persistence/retrieval and the intended CLI hourly/daily schedules feedback without interpreting source presence as successful runtime behavior.
- **OP05 — Current database/files/config parity:** No target database access. No claim that deployed schema/rows/assets equal Git, or that hosting incident recovery is complete. Confirm `Target DB version, rows, migrations, files, storage link` persistence/retrieval and the intended Deployment prerequisite feedback without interpreting source presence as successful runtime behavior.
- **QA04 — Representative load and bulk-operation scaling evidence:** 45 deterministic races are not performance/load certification. No expensive load experiment was run; choose volume/latency targets before changing indexes or bulk workflows. Confirm `Realistic data size, query plans and mutex throughput not measured` persistence/retrieval and the intended Explicit future load/scaling scope feedback without interpreting source presence as successful runtime behavior.

## Cross-module Workflows

### U07 — Preserve service URLs and linked menu destinations (P1, M)

| Feature ID | Module / feature | Interface | Layer | Primary status | Evidence |
|---|---|---|---|---|---|
| SV04 | Services / Stable service URLs and slug input | Admin save → public/menu URLs | Frontend → backend → database/integration | BROKEN | [app/Http/Controllers/Admin/ServiceController.php:115](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Admin/ServiceController.php#L115)<br>[app/Http/Controllers/Admin/ServiceController.php:119](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Admin/ServiceController.php#L119)<br>[resources/views/admin/services/create.blade.php:46](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/admin/services/create.blade.php#L46) |

**Expected behavior:** Unchanged edits preserve stable public URLs and deliberate slug changes are validated and propagated.

**Actual behavior:** Every save creates a fresh uniqid slug; submitted slug variable is unused; menu entries copy old URLs and no historical redirect exists.

**Reproduction / evidence limits:** Read update assignment at ServiceController:119 and copied internal URLs in MenuItemController. This is unconditional on title change.

**Impact:** Existing service and navigation/bookmark/search links break after routine content edits.

**Recommended next action:** Preserve existing slugs by default; validate intentional changes and define link/redirect handling.

**Verification confidence:** High: source/contract verified; runtime scope stated

### U12 — Honor existing product/price publication state everywhere (P2, S)

| Feature ID | Module / feature | Interface | Layer | Primary status | Evidence |
|---|---|---|---|---|---|
| H04 | Homepage / Product visibility consistency | Public /#products | Frontend → backend → database/integration | BROKEN | [resources/views/frontend/home.blade.php:223](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/frontend/home.blade.php#L223)<br>[resources/views/frontend/product.blade.php:24](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/frontend/product.blade.php#L24) |
| PD04 | Products / Inactive price-plan publication | Public /software-solutions | Frontend → backend → database/integration | BROKEN | [resources/views/frontend/product.blade.php:24](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/frontend/product.blade.php#L24)<br>[resources/views/frontend/product.blade.php:68](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/frontend/product.blade.php#L68)<br>[app/Models/Product.php:40](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Models/Product.php#L40) |

**Expected behavior:** Inactive records are excluded consistently from public consumers.

**Actual behavior:** Home Product query lacks status filter; public catalog loads all price plans regardless of status.

**Reproduction / evidence limits:** Public query predicates and Product::pricing() definition prove inclusion is not gated; actual production values unknown.

**Impact:** Disabled products or outdated/inactive prices may remain publicly advertised.

**Recommended next action:** Apply existing active semantics consistently to home and price-plan relationships without removing records.

**Verification confidence:** High: source/contract verified; runtime scope stated

### U14 — Repair menu link editing and hierarchy integrity (P2, M)

| Feature ID | Module / feature | Interface | Layer | Primary status | Evidence |
|---|---|---|---|---|---|
| MN02 | Menus / Internal-link edit round trip | Admin menu item create/edit | Frontend → backend → database/integration | BROKEN | [app/Models/MenuItem.php:11](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Models/MenuItem.php#L11)<br>[app/Http/Controllers/Admin/MenuItemController.php:127](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Admin/MenuItemController.php#L127)<br>[resources/views/admin/menu_items/edit.blade.php:45](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/admin/menu_items/edit.blade.php#L45) |
| MN03 | Menus / Hierarchy integrity and live CMS URL binding | Admin menu parent selection → public layout | Frontend → backend → database/integration | PARTIAL | [app/Http/Controllers/Admin/MenuItemController.php:53](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Admin/MenuItemController.php#L53)<br>[app/Http/Controllers/Admin/MenuItemController.php:115](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Admin/MenuItemController.php#L115)<br>[resources/views/components/front-layout.blade.php:70](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/components/front-layout.blade.php#L70) |

**Expected behavior:** Edit restores the selected link type/target; parent choices remain within a valid renderable hierarchy.

**Actual behavior:** link_type is absent from schema/fillable, internal target is not selected, service_name is wrong, parents only checked for existence, and layout renders two levels.

**Reproduction / evidence limits:** No-SQL fill check shows link_type absent afterward; source select/options/validators confirm mismatch.

**Impact:** Silent target changes, stale URLs, invisible deeper/cross-menu entries or cycles. No unauthorized mutation was attempted.

**Recommended next action:** Choose one persisted/inferred link contract, restore selected values, bind page/service identities where appropriate, and validate same-menu/noncyclic supported depth.

**Verification confidence:** High: source/contract verified; runtime scope stated

### U22 — Decide the intended public use of Client records (P3, S)

| Feature ID | Module / feature | Interface | Layer | Primary status | Evidence |
|---|---|---|---|---|---|
| CL02 | Clients / Public client feed integration | Dormant service index controller | Frontend → backend → database/integration | BACKEND ONLY | [app/Http/Controllers/Frontend/ServiceController.php:18](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Frontend/ServiceController.php#L18)<br>[routes/web.php:27](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/routes/web.php#L27) |

**Expected behavior:** Existing client data is either intentionally admin-only or reaches an approved public consumer.

**Actual behavior:** Only dormant Frontend ServiceController::index passes Client::all; active /services closure bypasses it and view does not use it.

**Reproduction / evidence limits:** Route-to-controller/view connection trace.

**Impact:** Admin client uploads may be mistaken for published public content. No new client showcase is assumed required.

**Recommended next action:** Confirm intended consumer; document internal-only behavior or scope the smallest existing intended integration.

**Verification confidence:** High for absent active consumer; intended publication requirement unverified

### U23 — Bring legacy media failure handling to an explicit safe contract (P2, M)

| Feature ID | Module / feature | Interface | Layer | Primary status | Evidence |
|---|---|---|---|---|---|
| RS01 | Cross-module resilience / Non-staff public media replacement/deletion integrity | Legacy service/product/partner/client/institution/employee/settings uploads | Frontend → backend → database/integration | PARTIAL | [app/Http/Controllers/Admin/ServiceController.php:90](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Admin/ServiceController.php#L90)<br>[app/Http/Controllers/Admin/ProductController.php:123](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Admin/ProductController.php#L123)<br>[app/Http/Controllers/Admin/CompanyDetailController.php:82](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Admin/CompanyDetailController.php#L82)<br>[config/filesystems.php:41](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/config/filesystems.php#L41) |

**Expected behavior:** Old referenced files survive failed replacement/persistence, and cleanup failures are recoverable.

**Actual behavior:** Several non-staff controllers remove old media before a verified store/DB commit; public disk does not throw on failed writes.

**Reproduction / evidence limits:** Source sequence inspected for service, product, company, partner, institution, employee and client paths; failure not induced.

**Impact:** Potential broken asset references or data loss during storage/DB failure; successful path not disproven.

**Recommended next action:** Apply store/verify/reference/commit/retire ordering and bounded cleanup in a later approved implementation, reusing proven patterns where appropriate.

**Verification confidence:** High for unsafe ordering; consequence remains an unexecuted fault scenario

## Cross-cutting observations without invented features

Existing staff/security forms use server validation, safe feedback and responsive tested controls; many legacy tables use client-side DataTables with all() results. Contact/application controllers instead paginate on the server but omit their pager (U11). Several legacy list/detail buttons remain visible to restricted users and then receive a correct server denial; align affordances during the relevant module acceptance, without weakening gates. Generic legacy CRUD/mobile/error/empty states are V02/U27 verification gaps, not all automatically confirmed failures.

Do not infer a missing search/report/integration merely because it is conventional for a CMS. No issue here authorizes new functionality or changes to successful hero/branding/layout work. Do not treat a stored setting, table, empty view or registered route as evidence of completion.
