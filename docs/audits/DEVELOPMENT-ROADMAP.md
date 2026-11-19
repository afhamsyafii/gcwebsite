# Phase 3A — Ordered development roadmap

Audited base: **`6f4c3651ddda547fd44684f0b87dea538c5b59de`**, 18 November 2026, Asia/Kuala_Lumpur. This is a proposal for owner selection; no implementation has begun. Preserve public homepage, heroes, existing admin theme and branding. Keep authentication/RBAC/session/HTML/private-document protections. Use isolated approved fixtures for later write-based verification; no production changes are authorized by this audit.

## Smallest useful next milestone

**Complete the existing public Insight reader and listing (U01), including its stored metadata connection (relevant part of U33).** The CMS already writes/publishes records and home already links to them; connecting the existing read path provides a meaningful end-to-end publishing result without rebuilding the homepage. Keep the work bounded to published-only listing/detail, safe content, explicit empty/404 states, intended title/description and existing layout. Add focused success/draft/404/navigation tests during that implementation. Do not bundle Careers, media library or a general page-builder redesign into it.

Tiny mechanical route corrections U04 and the service validator/schema correction U06 can be separately selected first if the owner prioritizes editorial operations. The order below reflects impact and useful feature completion, not permission to implement every task. U28 is a parallel release-risk decision, not a reason to suppress audit output or to change unrelated application behavior.

## Executive counts (derived from the master inventory)

| Metric | Count |
|---|---:|
| Modules inspected | 32 |
| Features inventoried | 108 |
| COMPLETE | 33 |
| PARTIAL | 18 |
| BROKEN | 20 |
| UI ONLY | 2 |
| BACKEND ONLY | 4 |
| NOT IMPLEMENTED | 5 |
| NOT VERIFIED | 26 |

## Top 10 prioritized unfinished workstreams

These are grouped root causes, not ten additional feature rows.

| Order | Priority | Workstream | Affected inventory features | Effort |
|---|---|---|---|---|
| 1 | P1 | U01: Complete the existing public Insight read path | IN01, IN02 | M |
| 2 | P1 | U04: Correct post-mutation route names for tags and service deletion | SV05, TX02 | S |
| 3 | P1 | U06: Align optional CMS inputs with the checked-in schema | SV03, EM02 | S |
| 4 | P1 | U07: Preserve service URLs and linked menu destinations | SV04 | M |
| 5 | P1 | U09: Make company settings bootstrap and empty-state rendering usable | ST02 | S |
| 6 | P1 | U02: Connect existing career vacancies and application intake | CA02, CA03 | L |
| 7 | P1 | U28: Disposition the still-failing picomatch dependency gate | QA03 | M |
| 8 | P2 | U10: Reconcile application status options and vacancy titles | AP03 | S |
| 9 | P2 | U12: Honor existing product/price publication state everywhere | H04, PD04 | S |
| 10 | P2 | U15: Remove reproducible mobile/optional-element JavaScript failures | N02, N06 | S |

## Ordered implementation and acceptance tasks

Tasks group tightly related corrections, not one PR per finding. Acceptance may expose further defects; record evidence before changing a NOT VERIFIED status. Do not repeat the historical engine/security investigation unless relevant code changes or failures justify it.

### 1. U01 — Complete the existing public Insight read path

**Priority / effort:** P1 / M. **Features:** IN01, IN02.

**Current problem:** Detail handler returns null; detail view is empty; listing is a layout shell.

**Expected completed behavior:** Published Insights open from home and a usable public listing; drafts remain inaccessible.

**Existing implementation/files:** [routes/web.php:35](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/routes/web.php#L35)<br>[app/Http/Controllers/Frontend/InsightController.php:37](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Frontend/InsightController.php#L37)<br>[resources/views/frontend/insights/show.blade.php (empty file)](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/frontend/insights/show.blade.php)<br>[routes/web.php:32](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/routes/web.php#L32)<br>[resources/views/frontend/insights/index.blade.php:1](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/frontend/insights/index.blade.php#L1)

**Dependencies:** None beyond approved implementation scope

**Action:** Finish the existing public index/detail implementation and populated/empty/not-found states, retaining public layouts.

**Acceptance criteria:** Seed synthetic published/draft/archive records in a separately authorized implementation test; public list/detail show only allowed records, home Read more works, absent/draft slugs return 404, and metadata/content are safely rendered.


### 2. U04 — Correct post-mutation route names for tags and service deletion

**Priority / effort:** P1 / S. **Features:** SV05, TX02.

**Current problem:** Actual names are tags.index/services.index; controllers redirect to admin.tags.index/admin.services.index. Tag store/update catches after commit, so an error response may follow a persisted write.

**Expected completed behavior:** A successful mutation returns to its existing listing with clear success; a failed mutation remains failed.

**Existing implementation/files:** [app/Http/Controllers/Admin/ServiceController.php:145](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Admin/ServiceController.php#L145)<br>[routes/web.php:72](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/routes/web.php#L72)<br>[app/Http/Controllers/Admin/TagController.php:50](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Admin/TagController.php#L50)<br>[app/Http/Controllers/Admin/TagController.php:96](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Admin/TagController.php#L96)<br>[app/Http/Controllers/Admin/TagController.php:120](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Admin/TagController.php#L120)

**Dependencies:** None beyond approved implementation scope

**Action:** Correct aliases/redirects and transaction/error boundaries without removing functionality. Media’s dormant invalid aliases belong to U05.

**Acceptance criteria:** Each tag create/update/delete and service delete persists exactly once, resolves a valid destination, emits truthful feedback and behaves correctly on failure/retry.


### 3. U06 — Align optional CMS inputs with the checked-in schema

**Priority / effort:** P1 / S. **Features:** SV03, EM02.

**Current problem:** Service validation permits absent files but create writes null into NOT NULL icon/image columns. Employee validation permits a missing sort_order but create explicitly writes null into its NOT NULL default-0 column.

**Expected completed behavior:** Valid form submissions either provide required media or persist documented nullable/default values.

**Existing implementation/files:** [app/Http/Controllers/Admin/ServiceController.php:36](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Admin/ServiceController.php#L36)<br>[app/Http/Controllers/Admin/ServiceController.php:46](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Admin/ServiceController.php#L46)<br>[database/migrations/2025_11_13_030959_create_services_table.php:19](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/database/migrations/2025_11_13_030959_create_services_table.php#L19)<br>[app/Http/Controllers/Admin/EmployeeController.php:44](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Admin/EmployeeController.php#L44)<br>[app/Http/Controllers/Admin/EmployeeController.php:56](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Admin/EmployeeController.php#L56)<br>[database/migrations/2025_11_13_030851_create_employees_table.php:22](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/database/migrations/2025_11_13_030851_create_employees_table.php#L22)

**Dependencies:** None beyond approved implementation scope

**Action:** Agree required/optional behavior, normalize employee ordering to a validated integer/default, and align forms/validation/schema while preserving existing data and media.

**Acceptance criteria:** Create with and without each service file and with blank/zero/valid/invalid employee order; no SQL constraint exception after successful validation; existing data, ordering and public rendering remain intact.


### 4. U07 — Preserve service URLs and linked menu destinations

**Priority / effort:** P1 / M. **Features:** SV04.

**Current problem:** Every save creates a fresh uniqid slug; submitted slug variable is unused; menu entries copy old URLs and no historical redirect exists.

**Expected completed behavior:** Unchanged edits preserve stable public URLs and deliberate slug changes are validated and propagated.

**Existing implementation/files:** [app/Http/Controllers/Admin/ServiceController.php:115](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Admin/ServiceController.php#L115)<br>[app/Http/Controllers/Admin/ServiceController.php:119](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Admin/ServiceController.php#L119)<br>[resources/views/admin/services/create.blade.php:46](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/admin/services/create.blade.php#L46)

**Dependencies:** None beyond approved implementation scope

**Action:** Preserve existing slugs by default; validate intentional changes and define link/redirect handling.

**Acceptance criteria:** Edit text/image without changing URL; test any authorized rename collision and old URL policy; a menu linked to the service still reaches the intended record.


### 5. U09 — Make company settings bootstrap and empty-state rendering usable

**Priority / effort:** P1 / S. **Features:** ST02.

**Current problem:** Base public/admin layouts dereference CompanyDetails::first() before null-safe initialization; default seeder only creates Test User.

**Expected completed behavior:** Fresh installations can initialize company settings without requiring a pre-existing row to render the base layout.

**Existing implementation/files:** [resources/views/components/front-layout.blade.php:8](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/components/front-layout.blade.php#L8)<br>[resources/views/layouts/admin.blade.php:13](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/layouts/admin.blade.php#L13)<br>[database/seeders/DatabaseSeeder.php:16](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/database/seeders/DatabaseSeeder.php#L16)

**Dependencies:** None beyond approved implementation scope

**Action:** Provide safe initial rendering and a deliberate non-privileged company initialization procedure; do not automatically create privileged accounts.

**Acceptance criteria:** Fresh isolated schema with zero company rows can render public/auth/settings entry points and save one intended company; existing installation behavior unchanged.


### 6. U02 — Connect existing career vacancies and application intake

**Priority / effort:** P1 / L. **Features:** CA02, CA03.

**Current problem:** Active Careers view is empty; intended controllers are unregistered and nested views absent. Dormant create uses career.title and redirects to an unregistered URL.

**Expected completed behavior:** Open vacancies lead to a detail and validated private-document application form, with truthful receipt.

**Existing implementation/files:** [routes/web.php:20](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/routes/web.php#L20)<br>[resources/views/frontend/careers.blade.php:1](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/frontend/careers.blade.php#L1)<br>[app/Http/Controllers/Frontend/CareerController.php:14](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Frontend/CareerController.php#L14)<br>[app/Http/Controllers/Frontend/CareerApplicationController.php:16](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Frontend/CareerApplicationController.php#L16)

**Dependencies:** Use existing careers/applications schema; coordinate U10/U11 and media/mail failure contracts

**Action:** Complete the existing Career → Application flow; reconcile career_title/description fields before adding routes. Reuse private document validation and protected admin downloads.

**Acceptance criteria:** Open-only listing/detail, closed/not-found denial, valid/invalid upload outcomes, one stored application, correct vacancy title, authorized review/download and non-duplicating failure feedback; preserve current public theme.


### 7. U28 — Disposition the still-failing picomatch dependency gate

**Priority / effort:** P1 / M. **Features:** QA03.

**Current problem:** Main CI dependency job fails; committed acceptance proposal is pending. No patched version in inspected registry/advisory evidence.

**Expected completed behavior:** Dependency status and any permitted temporary risk decision are explicit and accurate.

**Existing implementation/files:** [docs/security/PICOMATCH-RISK-ACCEPTANCE-PROPOSAL.md:1](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/docs/security/PICOMATCH-RISK-ACCEPTANCE-PROPOSAL.md#L1)<br>[.github/workflows/tests.yml:113](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/.github/workflows/tests.yml#L113)

**Dependencies:** Accountable owner/security policy; existing hard stop no later than 25 November 2026 23:59 Asia/Kuala_Lumpur, maximum seven days

**Action:** Recheck compatible patches before implementation; otherwise obtain an authorized documented owner/policy decision without suppressing the scanner.

**Acceptance criteria:** Patched graph passes audits/build/tests, or a separately authorized exact-SHA/digest/time-bounded policy disposition is recorded while audit stays truthfully failing. No assistant acceptance.


### 8. U10 — Reconcile application status options and vacancy titles

**Priority / effort:** P2 / S. **Features:** AP03.

**Current problem:** List offers on-hold but updateStatus/update reject it; templates use career.title while schema/model use career_title.

**Expected completed behavior:** Every shown status is accepted and the applied-for career title displays correctly.

**Existing implementation/files:** [resources/views/admin/applications/index.blade.php:38](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/admin/applications/index.blade.php#L38)<br>[resources/views/admin/applications/index.blade.php:51](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/admin/applications/index.blade.php#L51)<br>[app/Http/Controllers/Admin/CareerApplicationController.php:119](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Admin/CareerApplicationController.php#L119)

**Dependencies:** None beyond approved implementation scope

**Action:** Align status enum/model/UI/validators and correct display field references; keep authorization unchanged.

**Acceptance criteria:** All four intended states round-trip, invalid states fail, list/detail/notification use career_title, and viewers cannot mutate records.


### 9. U12 — Honor existing product/price publication state everywhere

**Priority / effort:** P2 / S. **Features:** H04, PD04.

**Current problem:** Home Product query lacks status filter; public catalog loads all price plans regardless of status.

**Expected completed behavior:** Inactive records are excluded consistently from public consumers.

**Existing implementation/files:** [resources/views/frontend/home.blade.php:223](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/frontend/home.blade.php#L223)<br>[resources/views/frontend/product.blade.php:24](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/frontend/product.blade.php#L24)<br>[resources/views/frontend/product.blade.php:68](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/frontend/product.blade.php#L68)<br>[app/Models/Product.php:40](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Models/Product.php#L40)

**Dependencies:** None beyond approved implementation scope

**Action:** Apply existing active semantics consistently to home and price-plan relationships without removing records.

**Acceptance criteria:** Mix active/inactive products/plans; public home/catalog omit disabled content while authorized admin retains it; empty active sets render cleanly.


### 10. U15 — Remove reproducible mobile/optional-element JavaScript failures

**Priority / effort:** P2 / S. **Features:** N02, N06.

**Current problem:** Dropdown handler expects an i absent from generated anchors; carousel and drop-area listeners dereference optional null elements.

**Expected completed behavior:** Shared scripts run cleanly on pages with or without each optional component.

**Existing implementation/files:** [resources/views/components/front-layout.blade.php:224](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/components/front-layout.blade.php#L224)<br>[resources/views/components/front-layout.blade.php:380](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/components/front-layout.blade.php#L380)<br>[resources/js/main1.js:380](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/js/main1.js#L380)<br>[resources/js/main1.js:389](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/js/main1.js#L389)

**Dependencies:** None beyond approved implementation scope

**Action:** Guard optional nodes and align dropdown markup/handler, keeping existing layout and interaction design.

**Acceptance criteria:** No pageerror on home/contact/about/service/custom pages with empty/populated menus; repeated mobile open/close/submenu actions work; absence of carousel/upload does not stop unrelated interactions.


### 11. U11 — Expose all server-paginated contacts and applications

**Priority / effort:** P2 / S. **Features:** AP04, CT03.

**Current problem:** Controllers fetch ten rows but these views render no Laravel pager; local DataTables only sees those ten. Career filter has no form in applications view.

**Expected completed behavior:** Staff can navigate/filter every matching record via normal UI.

**Existing implementation/files:** [app/Http/Controllers/Admin/CareerApplicationController.php:19](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Admin/CareerApplicationController.php#L19)<br>[resources/views/admin/applications/index.blade.php:75](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/admin/applications/index.blade.php#L75)<br>[app/Http/Controllers/Admin/ContactController.php:14](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Admin/ContactController.php#L14)<br>[resources/views/admin/contacts/index.blade.php:20](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/admin/contacts/index.blade.php#L20)<br>[resources/views/admin/contacts/index.blade.php:54](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/admin/contacts/index.blade.php#L54)

**Dependencies:** Coordinate taxonomy filter pattern U18; do not invent broad CMS search requirements

**Action:** Render the existing paginator and intended filter UI with query retention; avoid conflicting client/server pagination.

**Acceptance criteria:** At least 25 synthetic records navigate across pages; filters persist; empty states and role-restricted actions are correct on mobile.


### 12. U14 — Repair menu link editing and hierarchy integrity

**Priority / effort:** P2 / M. **Features:** MN02, MN03.

**Current problem:** link_type is absent from schema/fillable, internal target is not selected, service_name is wrong, parents only checked for existence, and layout renders two levels.

**Expected completed behavior:** Edit restores the selected link type/target; parent choices remain within a valid renderable hierarchy.

**Existing implementation/files:** [app/Models/MenuItem.php:11](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Models/MenuItem.php#L11)<br>[app/Http/Controllers/Admin/MenuItemController.php:127](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Admin/MenuItemController.php#L127)<br>[resources/views/admin/menu_items/edit.blade.php:45](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/admin/menu_items/edit.blade.php#L45)<br>[app/Http/Controllers/Admin/MenuItemController.php:53](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Admin/MenuItemController.php#L53)<br>[app/Http/Controllers/Admin/MenuItemController.php:115](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Admin/MenuItemController.php#L115)<br>[resources/views/components/front-layout.blade.php:70](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/components/front-layout.blade.php#L70)

**Dependencies:** None beyond approved implementation scope

**Action:** Choose one persisted/inferred link contract, restore selected values, bind page/service identities where appropriate, and validate same-menu/noncyclic supported depth.

**Acceptance criteria:** Create/edit without touching target preserves it; correct labels; invalid parent/cycle/self/depth rejected; linked page/service rename obeys explicit policy; all menus render supported hierarchy.


### 13. U13 — Expose the existing product publication switch

**Priority / effort:** P2 / S. **Features:** PD05.

**Current problem:** Store forces true; edit/update lacks a status field despite existing boolean schema/scope.

**Expected completed behavior:** Authorized staff can intentionally activate/deactivate a product used by public active queries.

**Existing implementation/files:** [app/Http/Controllers/Admin/ProductController.php:66](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Admin/ProductController.php#L66)<br>[app/Http/Controllers/Admin/ProductController.php:135](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Admin/ProductController.php#L135)<br>[app/Models/Product.php:25](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Models/Product.php#L25)

**Dependencies:** Coordinate U12; no schema change required for the existing boolean

**Action:** Add an explicit permission-appropriate round-trip control in a later implementation; preserve the default for existing records.

**Acceptance criteria:** Editor/admin can change allowed state with validation, restricted users cannot, and public consumers follow U12.


### 14. U17 — Connect existing page-specific editor assets

**Priority / effort:** P2 / S. **Features:** IN05.

**Current problem:** Insight forms push stacks but base layout has no @stack outlet. Native select and Summernote remain available.

**Expected completed behavior:** Requested tag enhancement scripts/styles actually render in the admin layout.

**Existing implementation/files:** [resources/views/admin/insights/create.blade.php:141](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/admin/insights/create.blade.php#L141)<br>[resources/views/layouts/admin.blade.php:349](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/layouts/admin.blade.php#L349)<br>[resources/views/components/form-content.blade.php:13](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/components/form-content.blade.php#L13)

**Dependencies:** Requires controlled CDN/editor browser UAT; maintain sanitization

**Action:** Wire required assets once and confirm editor/library compatibility, retaining the existing theme.

**Acceptance criteria:** Rendered response includes required assets once; tag search/multiple selections/clear and image preview work; no console errors; plain text fallback and submissions remain valid.


### 15. U18 — Expose and preserve existing Insight filters

**Priority / effort:** P2 / S. **Features:** IN06.

**Current problem:** Controller supports URL parameters but no filter controls or withQueryString exists.

**Expected completed behavior:** Existing category/status filters are usable through UI and survive pagination.

**Existing implementation/files:** [app/Http/Controllers/Admin/InsightController.php:20](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Admin/InsightController.php#L20)<br>[resources/views/admin/insights/index.blade.php:15](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/admin/insights/index.blade.php#L15)

**Dependencies:** None beyond approved implementation scope

**Action:** Connect small existing filter controls and preserve only validated query state.

**Acceptance criteria:** With >10 records, filter/navigation results are consistent, reset works, and pagination retains filters.


### 16. U19 — Make contact/quote receipt truthful when mail fails

**Priority / effort:** P2 / M. **Features:** RS02.

**Current problem:** Contact inserted before uncaught synchronous Mail::send; Notification and success occur afterward. Quote lookup also dereferences first() without not-found guard.

**Expected completed behavior:** Receipt reflects durable enquiry capture and reliable notification/delivery state without accidental duplicates.

**Existing implementation/files:** [app/Http/Controllers/Frontend/ContactController.php:35](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Frontend/ContactController.php#L35)<br>[app/Http/Controllers/Frontend/ServiceController.php:37](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Frontend/ServiceController.php#L37)

**Dependencies:** None beyond approved implementation scope

**Action:** Define durable receipt and delivery failure behavior, handle missing service slugs and verify retries; do not conflate SMTP delivery with DB capture.

**Acceptance criteria:** Isolated fake transport success/failure exercises one intended enquiry, clear receipt/status, visible admin access, controlled retries and no misleading success after a failed persistence.


### 17. U23 — Bring legacy media failure handling to an explicit safe contract

**Priority / effort:** P2 / M. **Features:** RS01.

**Current problem:** Several non-staff controllers remove old media before a verified store/DB commit; public disk does not throw on failed writes.

**Expected completed behavior:** Old referenced files survive failed replacement/persistence, and cleanup failures are recoverable.

**Existing implementation/files:** [app/Http/Controllers/Admin/ServiceController.php:90](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Admin/ServiceController.php#L90)<br>[app/Http/Controllers/Admin/ProductController.php:123](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Admin/ProductController.php#L123)<br>[app/Http/Controllers/Admin/CompanyDetailController.php:82](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Admin/CompanyDetailController.php#L82)<br>[config/filesystems.php:41](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/config/filesystems.php#L41)

**Dependencies:** None beyond approved implementation scope

**Action:** Apply store/verify/reference/commit/retire ordering and bounded cleanup in a later approved implementation, reusing proven patterns where appropriate.

**Acceptance criteria:** Fake failed write/DB commit/delete preserve old bytes/references, successful replacement is readable, abandoned new files are recoverable, and no foreign/absolute path is deleted.


### 18. U21 — Correct product-pricing rollback target

**Priority / effort:** P2 / S. **Features:** OP04.

**Current problem:** Creates product_pricing but drops product_pricings.

**Expected completed behavior:** down() addresses exactly the table created by up(), with an agreed safe rollback procedure.

**Existing implementation/files:** [database/migrations/2026_01_15_012828_create_product_pricing_table.php:14](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/database/migrations/2026_01_15_012828_create_product_pricing_table.php#L14)<br>[database/migrations/2026_01_15_012828_create_product_pricing_table.php:42](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/database/migrations/2026_01_15_012828_create_product_pricing_table.php#L42)

**Dependencies:** None beyond approved implementation scope

**Action:** Correct the target and test rollback/reapply using isolated schema; never run destructive rollback on populated production.

**Acceptance criteria:** Isolated MySQL/MariaDB up/down/reapply has expected table set; preserve data/backups and compatible parent ordering; document real-engine result.


### 19. U25 — Handle generated-slug collisions with useful validation

**Priority / effort:** P2 / S. **Features:** IN07.

**Current problem:** Slug is generated after validation; duplicate generated values hit a unique database constraint with no recovery path.

**Expected completed behavior:** Accepted article/page create requests produce a usable unique URL or actionable validation feedback.

**Existing implementation/files:** [app/Services/CmsPublishing.php:81](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Services/CmsPublishing.php#L81)<br>[app/Http/Controllers/Admin/InsightController.php:122](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Admin/InsightController.php#L122)<br>[app/Services/CmsPublishing.php:62](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Services/CmsPublishing.php#L62)

**Dependencies:** None beyond approved implementation scope

**Action:** Validate/reconcile generated slug uniqueness, without changing existing URLs silently.

**Acceptance criteria:** Duplicate and punctuation-equivalent titles get deterministic allowed slug or 422 feedback; simultaneous creates preserve uniqueness and no partial media/pivot data.


### 20. U33 — Connect existing SEO metadata to actual public content

**Priority / effort:** P2 / M. **Features:** SE01.

**Current problem:** Global company tags only; Insight metadata fields exist but public detail is empty. Robots permits all; no tracked sitemap/canonical/structured data implementation found.

**Expected completed behavior:** Stored editorial metadata is used by its intended public page, with intentional indexing configuration.

**Existing implementation/files:** [resources/views/components/front-layout.blade.php:10](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/components/front-layout.blade.php#L10)<br>[resources/views/admin/insights/edit.blade.php:102](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/admin/insights/edit.blade.php#L102)<br>[public/robots.txt:1](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/public/robots.txt#L1)

**Dependencies:** U01 public reader; live incident/Search Console recovery remains separate

**Action:** Finish existing per-content metadata with the public reader; ask owner which additional indexing outputs are actually required.

**Acceptance criteria:** Public article uses safe intended title/description; draft/archive URLs stay non-public; chosen canonical/sitemap outputs resolve only valid intended pages; no spam-recovery claim.


### 21. U05 — Finish or explicitly retire the dormant media library

**Priority / effort:** P2 / M. **Features:** MD01.

**Current problem:** No route/sidebar registration; all four views zero bytes; backend redirects reference an unregistered name.

**Expected completed behavior:** If retained, permitted admins can browse/upload/edit/delete reusable media through real screens.

**Existing implementation/files:** [app/Http/Controllers/Admin/MediaLibraryController.php:17](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Admin/MediaLibraryController.php#L17)<br>[resources/views/admin/media_library/index.blade.php (empty file)](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/admin/media_library/index.blade.php)<br>[routes/web.php:38](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/routes/web.php#L38)

**Dependencies:** Depends on explicit retention decision, RS01 media integrity and approved UI integration

**Action:** Decide whether reuse/picker integration is needed, then complete this existing module under fail-closed media permissions or mark it intentionally dormant.

**Acceptance criteria:** All views/routes/aliases agree; role denial, allowed files/limits, safe replacement/delete, alt text, empty states and approved consuming editor are tested.


### 22. U20 — Complete and bound the existing visitor analytics path

**Priority / effort:** P2 / M. **Features:** DA02, DA03.

**Current problem:** Only reads exist; no collection middleware/ingest write found. whereMonth without whereYear combines years.

**Expected completed behavior:** Chart has an intentional data source and month filters use the intended calendar period.

**Existing implementation/files:** [app/Http/Controllers/Admin/DashboardController.php:75](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Admin/DashboardController.php#L75)<br>[app/Models/Visitor.php:9](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Models/Visitor.php#L9)<br>[bootstrap/app.php:14](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/bootstrap/app.php#L14)<br>[app/Http/Controllers/Admin/DashboardController.php:76](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Admin/DashboardController.php#L76)

**Dependencies:** Product/privacy decision before collecting real visitor data; do not query production during implementation

**Action:** Confirm intended data source/privacy/retention and implement only approved tracking or document importer; correct calendar predicates.

**Acceptance criteria:** Known visits/import fixture update intended counters once; cross-year same-month fixtures stay separate; unauthorized users cannot receive visitor identifiers; chart and empty states render.


### 23. U27 — Expand regression proof only around prioritized existing workflows

**Priority / effort:** P2 / M. **Features:** QA02.

**Current problem:** Current suite strongly covers staff/security/publishing; broad legacy CRUD/mail/public navigation paths lack meaningful end-to-end coverage.

**Expected completed behavior:** Coverage demonstrates populated editorial/intake workflows as well as authorization denials.

**Existing implementation/files:** [tests/Browser/staff-management.py:1](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/tests/Browser/staff-management.py#L1)<br>[tests/Feature/Security/CriticalHardeningTest.php:143](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/tests/Feature/Security/CriticalHardeningTest.php#L143)

**Dependencies:** Incremental with U01/U02/U04/U06/U10/U11 etc.; no database-writing tests run during this audit

**Action:** Add focused tests alongside each chosen implementation milestone, not a speculative giant suite during this audit.

**Acceptance criteria:** For the selected milestone, exercise success/failure, positive persisted state, public consumer and feedback; existing auth/security regressions remain passing.


### 24. V01 — Public populated content and visual/integration acceptance

**Priority / effort:** P2 / M. **Features:** H03, H05, AB01, AB02, N01, SV01, PD02.

**Current problem:** The source chain exists, but no authorized target database or external integration was inspected or changed. Prior tests do not prove these full workflows.

**Expected completed behavior:** Each listed feature works through its intended existing interface with the actual approved schema/integration.

**Existing implementation/files:** [resources/views/frontend/home.blade.php:103](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/frontend/home.blade.php#L103)<br>[resources/views/frontend/home.blade.php:127](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/frontend/home.blade.php#L127)<br>[resources/views/frontend/home.blade.php:464](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/frontend/home.blade.php#L464)<br>[resources/views/frontend/home.blade.php:514](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/frontend/home.blade.php#L514)<br>[resources/views/frontend/about.blade.php:1](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/frontend/about.blade.php#L1)<br>[resources/views/frontend/about.blade.php:74](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/frontend/about.blade.php#L74)<br>[resources/views/frontend/about.blade.php:134](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/frontend/about.blade.php#L134)<br>[app/Models/Employee.php:15](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Models/Employee.php#L15)<br>[resources/views/components/front-layout.blade.php:50](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/components/front-layout.blade.php#L50)<br>[resources/views/components/front-layout.blade.php:148](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/components/front-layout.blade.php#L148)<br>[resources/views/frontend/services/index.blade.php:40](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/frontend/services/index.blade.php#L40)<br>[app/Http/Controllers/Frontend/ServiceController.php:82](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Frontend/ServiceController.php#L82)<br>[resources/views/frontend/product.blade.php:24](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/frontend/product.blade.php#L24)<br>[resources/views/frontend/product.blade.php:68](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/frontend/product.blade.php#L68)

**Dependencies:** Isolated staging/test data authorization; priority code fixes as listed above

**Action:** Run the listed targeted staging acceptance checks once a safe isolated environment and fixture permission are provided in an implementation/verification phase.

**Acceptance criteria:** For every referenced feature, record positive/negative/empty-state results, persistence/retrieval, authorized/denied access, file lifecycle and visible feedback; keep credentials and real emails out of tests.


### 25. V02 — Legacy CMS happy-path CRUD and upload acceptance

**Priority / effort:** P2 / M. **Features:** SV02, PD01, PD03, TX01, CA01, PT01, IS01, EM01, CL01, ST01, MN01.

**Current problem:** The source chain exists, but no authorized target database or external integration was inspected or changed. Prior tests do not prove these full workflows.

**Expected completed behavior:** Each listed feature works through its intended existing interface with the actual approved schema/integration.

**Existing implementation/files:** [app/Http/Controllers/Admin/ServiceController.php:16](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Admin/ServiceController.php#L16)<br>[resources/views/admin/services/edit.blade.php:1](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/admin/services/edit.blade.php#L1)<br>[app/Http/Controllers/Admin/ProductController.php:35](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Admin/ProductController.php#L35)<br>[app/Models/Product.php:34](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Models/Product.php#L34)<br>[app/Http/Controllers/Admin/ProductPricingController.php:15](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Admin/ProductPricingController.php#L15)<br>[resources/views/admin/products/pricing.blade.php:28](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/admin/products/pricing.blade.php#L28)<br>[resources/views/admin/categories/index.blade.php:68](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/admin/categories/index.blade.php#L68)<br>[app/Http/Controllers/Admin/InsightCategoryController.php:34](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Admin/InsightCategoryController.php#L34)<br>[app/Http/Controllers/Admin/CareerController.php:33](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Admin/CareerController.php#L33)<br>[resources/views/admin/careers/index.blade.php:22](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/admin/careers/index.blade.php#L22)<br>[app/Http/Controllers/Admin/PartnerController.php:33](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Admin/PartnerController.php#L33)<br>[resources/views/frontend/home.blade.php:40](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/frontend/home.blade.php#L40)<br>[app/Http/Controllers/Admin/InstitutionController.php:32](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Admin/InstitutionController.php#L32)<br>[resources/views/frontend/home.blade.php:349](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/frontend/home.blade.php#L349)<br>[app/Http/Controllers/Admin/EmployeeController.php:34](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Admin/EmployeeController.php#L34)<br>[resources/views/frontend/about.blade.php:134](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/frontend/about.blade.php#L134)<br>[app/Http/Controllers/Admin/ClientController.php:33](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Admin/ClientController.php#L33)<br>[resources/views/admin/clients/index.blade.php:22](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/admin/clients/index.blade.php#L22)<br>[app/Http/Controllers/Admin/CompanyDetailController.php:59](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Admin/CompanyDetailController.php#L59)<br>[app/Models/CompanyDetails.php:37](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Models/CompanyDetails.php#L37)<br>[app/Http/Controllers/Admin/MenuController.php:22](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Admin/MenuController.php#L22)<br>[database/migrations/2026_01_22_073355_create_menus_table.php:17](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/database/migrations/2026_01_22_073355_create_menus_table.php#L17)

**Dependencies:** Isolated staging/test data authorization; priority code fixes as listed above

**Action:** Run the listed targeted staging acceptance checks once a safe isolated environment and fixture permission are provided in an implementation/verification phase.

**Acceptance criteria:** For every referenced feature, record positive/negative/empty-state results, persistence/retrieval, authorized/denied access, file lifecycle and visible feedback; keep credentials and real emails out of tests.


### 26. V03 — Contact/quote live persistence and delivery acceptance

**Priority / effort:** P2 / M. **Features:** SV06, CT01.

**Current problem:** The source chain exists, but no authorized target database or external integration was inspected or changed. Prior tests do not prove these full workflows.

**Expected completed behavior:** Each listed feature works through its intended existing interface with the actual approved schema/integration.

**Existing implementation/files:** [resources/views/frontend/services/show.blade.php:47](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/frontend/services/show.blade.php#L47)<br>[app/Http/Controllers/Frontend/ServiceController.php:26](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Frontend/ServiceController.php#L26)<br>[resources/views/frontend/contact.blade.php:95](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/frontend/contact.blade.php#L95)<br>[app/Http/Controllers/Frontend/ContactController.php:24](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Frontend/ContactController.php#L24)

**Dependencies:** Isolated staging/test data authorization; priority code fixes as listed above

**Action:** Run the listed targeted staging acceptance checks once a safe isolated environment and fixture permission are provided in an implementation/verification phase.

**Acceptance criteria:** For every referenced feature, record positive/negative/empty-state results, persistence/retrieval, authorized/denied access, file lifecycle and visible feedback; keep credentials and real emails out of tests.


### 27. V04 — Applicant/vacancy deletion, retention and file reconciliation

**Priority / effort:** P2 / M. **Features:** AP05.

**Current problem:** The source chain exists, but no authorized target database or external integration was inspected or changed. Prior tests do not prove these full workflows.

**Expected completed behavior:** Each listed feature works through its intended existing interface with the actual approved schema/integration.

**Existing implementation/files:** [app/Http/Controllers/Admin/CareerApplicationController.php:96](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Admin/CareerApplicationController.php#L96)<br>[database/migrations/2025_11_13_030720_create_career_applications_table.php:16](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/database/migrations/2025_11_13_030720_create_career_applications_table.php#L16)

**Dependencies:** Isolated staging/test data authorization; priority code fixes as listed above

**Action:** Run the listed targeted staging acceptance checks once a safe isolated environment and fixture permission are provided in an implementation/verification phase.

**Acceptance criteria:** For every referenced feature, record positive/negative/empty-state results, persistence/retrieval, authorized/denied access, file lifecycle and visible feedback; keep credentials and real emails out of tests.


### 28. V05 — Actual database, workers, schedules, storage and mail configuration

**Priority / effort:** P2 / M. **Features:** Q02, OP02, OP05, QA04.

**Current problem:** The source chain exists, but no authorized target database or external integration was inspected or changed. Prior tests do not prove these full workflows.

**Expected completed behavior:** Each listed feature works through its intended existing interface with the actual approved schema/integration.

**Existing implementation/files:** [app/Support/SecureMail.php:1](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Support/SecureMail.php#L1)<br>[config/queue.php:16](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/config/queue.php#L16)<br>[config/mail.php:17](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/config/mail.php#L17)<br>[routes/console.php:193](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/routes/console.php#L193)<br>[routes/console.php:209](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/routes/console.php#L209)<br>[config/database.php:19](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/config/database.php#L19)<br>[config/filesystems.php:33](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/config/filesystems.php#L33)<br>[database/seeders/DatabaseSeeder.php:16](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/database/seeders/DatabaseSeeder.php#L16)<br>[docs/security/PHASE-2A-RBAC.md:99](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/docs/security/PHASE-2A-RBAC.md#L99)<br>[tests/Integration/staff-concurrency.php:188](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/tests/Integration/staff-concurrency.php#L188)

**Dependencies:** Isolated staging/test data authorization; priority code fixes as listed above

**Action:** Run the listed targeted staging acceptance checks once a safe isolated environment and fixture permission are provided in an implementation/verification phase.

**Acceptance criteria:** For every referenced feature, record positive/negative/empty-state results, persistence/retrieval, authorized/denied access, file lifecycle and visible feedback; keep credentials and real emails out of tests.


### 29. U34 — Render supported client attachment types truthfully

**Priority / effort:** P3 / S. **Features:** CL03.

**Current problem:** Client upload validation accepts documents but list/edit always emit an img element and no document link.

**Expected completed behavior:** Every accepted client attachment has a usable type-appropriate view/retrieval affordance.

**Existing implementation/files:** [app/Http/Controllers/Admin/ClientController.php:38](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Admin/ClientController.php#L38)<br>[resources/views/admin/clients/index.blade.php:36](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/admin/clients/index.blade.php#L36)<br>[resources/views/admin/clients/edit.blade.php:30](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/admin/clients/edit.blade.php#L30)

**Dependencies:** None beyond approved implementation scope

**Action:** Keep approved file functionality and render an image preview or safe document/download control appropriate to type; confirm whether the field is actually intended to be image-only before narrowing it.

**Acceptance criteria:** JPG/PNG preview and PDF/DOC/DOCX approved retrieval work with correct labels and file constraints; no broken image request for documents.


### 30. U03 — Repair existing call-to-action and contact destinations

**Priority / effort:** P2 / S. **Features:** H02, N03, N04, CT02.

**Current problem:** Hero has empty href, footer logo targets absent index.html, mobile contact uses #about, contact mail/phone hrefs are hardcoded, and CTA play has no media source.

**Expected completed behavior:** Existing links initiate the advertised contact, home or media action using current company data.

**Existing implementation/files:** [resources/views/frontend/home.blade.php:23](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/frontend/home.blade.php#L23)<br>[resources/views/components/front-layout.blade.php:138](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/components/front-layout.blade.php#L138)<br>[resources/views/components/front-layout.blade.php:271](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/components/front-layout.blade.php#L271)<br>[resources/views/components/page-layout.blade.php:42](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/components/page-layout.blade.php#L42)<br>[resources/views/frontend/contact.blade.php:31](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/frontend/contact.blade.php#L31)<br>[resources/views/frontend/contact.blade.php:41](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/frontend/contact.blade.php#L41)

**Dependencies:** None beyond approved implementation scope

**Action:** Choose the existing intended destinations, bind click targets to safe current settings, and complete or remove unsupported play affordance only after product decision.

**Acceptance criteria:** Click each CTA/footer/mail/phone at desktop/mobile; no placeholder/no-op target, no unsupported video promise, and setting changes alter both visible value and href.


### 31. U16 — Forward page breadcrumb/title props

**Priority / effort:** P3 / S. **Features:** N05.

**Current problem:** x-page-layout invokes x-breadcrumb without title/links; defaults are null/[].

**Expected completed behavior:** Inner-page caller title/trail reaches the existing Breadcrumb component.

**Existing implementation/files:** [resources/views/components/page-layout.blade.php:16](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/components/page-layout.blade.php#L16)<br>[app/View/Components/Breadcrumb.php:14](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/View/Components/Breadcrumb.php#L14)

**Dependencies:** None beyond approved implementation scope

**Action:** Forward current props and provide explicit safe defaults.

**Acceptance criteria:** Service/custom/about pages show their intended title/trail; optional props render without errors.


### 32. U26 — Remove or resolve redundant missing asset references

**Priority / effort:** P3 / S. **Features:** AS02.

**Current problem:** Three legacy css/js URLs are absent from Git alongside working Vite includes.

**Expected completed behavior:** Rendered asset URLs exist in the deployed build/storage contract.

**Existing implementation/files:** [resources/views/components/front-layout.blade.php:42](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/components/front-layout.blade.php#L42)<br>[resources/views/layouts/admin.blade.php:33](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/layouts/admin.blade.php#L33)<br>[resources/views/layouts/admin.blade.php:359](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/layouts/admin.blade.php#L359)

**Dependencies:** None beyond approved implementation scope

**Action:** Use the existing Vite pipeline as intended, or explicitly provide required legacy assets after checking deployment consumers.

**Acceptance criteria:** Clean install/page loads have no requests to absent local paths; bundled styles/scripts and public design are preserved.


### 33. U30 — Use truthful invitation/reminder delivery deadlines

**Priority / effort:** P3 / S. **Features:** Q03.

**Current problem:** Invitation/reminder body always says expires in 48 hours; worker only checks pending and passes no expiration to that branch.

**Expected completed behavior:** Delayed invitation mail describes its actual remaining validity.

**Existing implementation/files:** [app/Notifications/StaffMessage.php:24](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Notifications/StaffMessage.php#L24)<br>[app/Jobs/SendStaffInvitation.php:33](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Jobs/SendStaffInvitation.php#L33)

**Dependencies:** None beyond approved implementation scope

**Action:** Pass and display authoritative UTC expiration as already done for verification mail.

**Acceptance criteria:** Delayed/retried invitation/reminder retains original deadline; expired/superseded jobs skip; no link lifetime extension or credential logging.


### 34. U24 — Resolve page retention schema/model mismatch

**Priority / effort:** P3 / S. **Features:** PG03.

**Current problem:** deleted_at exists but Page does not use SoftDeletes; current delete is hard.

**Expected completed behavior:** Deletion semantics are explicit and consistent with stored schema and operator expectations.

**Existing implementation/files:** [database/migrations/2026_01_20_022014_create_pages_table.php:21](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/database/migrations/2026_01_20_022014_create_pages_table.php#L21)<br>[app/Models/Page.php:10](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Models/Page.php#L10)

**Dependencies:** None beyond approved implementation scope

**Action:** Confirm retention policy before choosing hard-delete documentation/schema cleanup or separately approved soft-delete behavior.

**Acceptance criteria:** Documented semantics match model/query/UI behavior; no retroactive claim that hard-deleted data can be restored.


### 35. U31 — Reconcile registered scaffolding and obsolete entry points

**Priority / effort:** P3 / M. **Features:** LC01, LC02.

**Current problem:** Career/Menu/Page show methods absent; 11 CMS methods empty; category edit returns missing categories.edit; old NewsFactory declares InfoFactory and refers to missing models; dormant product show ignores its id and missing views.

**Expected completed behavior:** Every exposed action has deliberate behavior, and dormant code is clearly scoped.

**Existing implementation/files:** [routes/web.php:71](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/routes/web.php#L71)<br>[app/Http/Controllers/Admin/InsightCategoryController.php:75](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Admin/InsightCategoryController.php#L75)<br>[app/Http/Controllers/Frontend/ProductController.php:42](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Frontend/ProductController.php#L42)<br>[app/Http/Controllers/Frontend/MediaController.php:13](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Frontend/MediaController.php#L13)<br>[app/Http/Controllers/Admin/TemplateController.php:13](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Admin/TemplateController.php#L13)<br>[database/factories/NewsFactory.php:12](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/database/factories/NewsFactory.php#L12)

**Dependencies:** Avoid expanding registration, old News or product-detail scope without evidence of intended functionality

**Action:** Constrain resources to implemented actions or finish genuinely intended endpoints; review unreferenced controllers/factory before removal.

**Acceptance criteria:** No registered first-party action points to absent/empty method/view without explicit documented response; existing modals/public closure pages and authorization remain intact.


### 36. U08 — Resolve recognition-versus-partner content semantics

**Priority / effort:** P3 / S. **Features:** H06.

**Current problem:** Both strips iterate the same Partner collection with no distinction.

**Expected completed behavior:** Recognition labels reflect intentionally curated data, whether shared or independent.

**Existing implementation/files:** [resources/views/frontend/home.blade.php:32](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/frontend/home.blade.php#L32)<br>[resources/views/frontend/home.blade.php:51](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/resources/views/frontend/home.blade.php#L51)

**Dependencies:** None beyond approved implementation scope

**Action:** Confirm intended sharing first; relabel/use existing data appropriately or separately approve new curation.

**Acceptance criteria:** Stakeholder-approved mapping with accurate labels and a CMS update reflected in the intended strip; preserve design.


### 37. U22 — Decide the intended public use of Client records

**Priority / effort:** P3 / S. **Features:** CL02.

**Current problem:** Only dormant Frontend ServiceController::index passes Client::all; active /services closure bypasses it and view does not use it.

**Expected completed behavior:** Existing client data is either intentionally admin-only or reaches an approved public consumer.

**Existing implementation/files:** [app/Http/Controllers/Frontend/ServiceController.php:18](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Frontend/ServiceController.php#L18)<br>[routes/web.php:27](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/routes/web.php#L27)

**Dependencies:** None beyond approved implementation scope

**Action:** Confirm intended consumer; document internal-only behavior or scope the smallest existing intended integration.

**Acceptance criteria:** Decision recorded and, if public use is approved, controlled update reaches the agreed public section with supported file types.


### 38. U29 — Scope explicitly deferred audit/history capabilities

**Priority / effort:** P3 / L. **Features:** AL02, AL03.

**Current problem:** Role/account logs exist; complete content revisions, export/search and external tamper-resistant delivery do not.

**Expected completed behavior:** Any approved comprehensive history/search/export/external delivery has clear coverage and retention requirements.

**Existing implementation/files:** [docs/security/PHASE-2A-RBAC.md:99](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/docs/security/PHASE-2A-RBAC.md#L99)<br>[app/Http/Controllers/Admin/AccessController.php:88](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Http/Controllers/Admin/AccessController.php#L88)<br>[app/Services/CmsPublishing.php:53](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Services/CmsPublishing.php#L53)

**Dependencies:** None beyond approved implementation scope

**Action:** Have owner select the required documented subset and define privacy/retention; do not automatically implement every future idea.

**Acceptance criteria:** Chosen events/filters/exports are permission-checked, redact secrets, honor retention and have failure/rollback tests; external controls are actually verified.


### 39. U32 — Scope documented MFA, Author ownership and staff retention enhancements

**Priority / effort:** P3 / L. **Features:** FU01, FU02, FU03.

**Current problem:** No MFA or staff soft-delete/restore implementation; Author create-only is deliberate, with no ownership-scoped edit model. Existing ordinary password recovery is implemented.

**Expected completed behavior:** Separately approved future features have precise functional/security requirements.

**Existing implementation/files:** [docs/security/PHASE-2A-RBAC.md:99](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/docs/security/PHASE-2A-RBAC.md#L99)<br>[app/Security/Rbac.php:190](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Security/Rbac.php#L190)<br>[tests/Feature/Security/PublishingConcurrencyTest.php:218](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/tests/Feature/Security/PublishingConcurrencyTest.php#L218)<br>[app/Models/User.php:92](https://github.com/afhamsyafii/gcwebsite/blob/6f4c3651ddda547fd44684f0b87dea538c5b59de/app/Models/User.php#L92)

**Dependencies:** None beyond approved implementation scope

**Action:** Owner chooses whether/when to implement; design MFA recovery or owner-based edit authorization in separate reviewed milestones.

**Acceptance criteria:** For a selected feature: recovery/last-root and cross-user authorization regressions pass; no automatic privilege expansion or weaker fallback.

## Workflow connection matrix and acceptance scope

Use the existing connection matrix in FEATURE-INVENTORY when choosing a milestone. Each completed implementation should verify the intended UI element → method/route → controller/service → model/storage → result → user feedback chain. Source authorization tests remain required but do not replace positive persisted-state and public-consumer checks. Avoid broad automated tests which only repeat implementation details; focus on the specific observed regressions.

### Appropriate verification by change

- Route/feedback, enum/field, and paginator corrections: targeted Laravel request/persistence/navigation tests and focused browser clicks.
- Publishing/public reader changes: published/draft/archive/404 content, safe HTML, intended metadata, stable links and desktop/mobile existing-layout acceptance; retain concurrency regressions when mutation services change.
- Storage/schema/retention changes: isolated file fault/DB rollback and real MySQL/MariaDB schema tests; fixture reset and safe rollback required. Do not use SQLite as engine-lock evidence.
- Mail/queue/scheduler changes: fake transports with delayed/superseded/failing jobs, truthful receipt, operator reconciliation and separately approved provider/worker acceptance. No real mail in automated tests.
- Staff/RBAC changes, if later selected: all default roles, ordinary/guest denial, dominance/last-root, current auth_version, revoke/recovery, atomic audit and concurrency evidence at the exact final SHA.
- Deployment readiness: actual migration/schema parity, storage paths/private-document migration, queue worker version/key continuity, scheduler/mail origin, monitoring and recovery plan. Hostinger incident investigation is a separate activity.

A later development phase should update statuses only with its resulting commit and evidence. No automatic development, merge, deployment, risk acceptance or new feature scope follows from this roadmap.
