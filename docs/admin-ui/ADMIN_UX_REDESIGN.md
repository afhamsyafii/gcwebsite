# Gold-Cheers admin UI redesign

## Baseline and implementation inventory

The branch starts at `d19da72`, the merge of PR #15. The inventory follows registered GET routes, controller return values and the permissions in `CmsPermission`, dedicated route middleware and record policies. Create/edit actions that are implemented as modals are listed with their parent page.

| Area | Live views and existing workflow | Presentation change |
| --- | --- | --- |
| Overview | Both dashboard aliases use visitor counts, Insights categories, applications and recent contacts. | Permission-scoped metrics and bounded period comparisons, chart with a data alternative, recent work and quick actions. |
| Custom Pages and Page Groups | Standalone and grouped page lists, HTML and ZIP editing, TinyMCE, version fields, route previews and group modals. | Module breadcrumbs, clear page actions, editor and upload sections, responsive table and accessible dialogs. |
| Insights, categories and tags | Insight listing, creation, editing and previews, with filters and pagination. Categories and tags use modal forms. | Shared editorial headings, filter toolbar, status indicators, spacious editor, responsive taxonomy tables. Unused category and tag resource routes are excluded. |
| Knowledge, FAQs, feedback | Article and FAQ lists, editing, publication and previews, plus categories, feedback and record-scoped asset previews. | Consistent local navigation, editor/form spacing, readable tables and feedback states. Public preview remains the public rendering path. |
| Services and Products | Lists, creation, editing, images, attachments and features. Pricing belongs to a selected product. | Module list actions, comparable editor sections and responsive pricing controls. Pricing stays accessible from the product row. |
| Partners, Clients, Institutions, Employees | Directory lists and create/edit with image uploads. | Common directory and editor presentation with permission-controlled actions. |
| Contact Messages and Notifications | Paginated contact list and detail, quotation context, visibility-scoped notifications and mark-read actions. | Responsive inbox, notification menu and clearly labeled contact actions. |
| Forms, Submissions and Form Security | Forms listing and builder, allowed recipients, public preview, submission list and detail, filters, exports, private files, delivery retry, anonymization and reCAPTCHA settings. | Module navigation, builder sections, structured read-only detail and responsive filters. |
| Careers and Applications | Vacancies list, create, edit and details. Applications list, filter, detail, status, notes, private downloads and protected updates. | Separate vacancy and application navigation with consistent status, details and action patterns. |
| Menu Management | Menus and menu-item lists, create/edit and parent/target workflow. | Consistent list/form hierarchy, responsive nested rows and permission-aware controls. |
| SEO | Page search/list, page metadata editor and global settings. | Content filters, clearer local settings navigation and consistent form panels. |
| Company Profile & Branding | Company information, social links, metadata, map and safe logo/favicon replacement. | Grouped profile and branding sections, current asset previews and clear save action. |
| Staff and invitations | Staff overview, users list, create/edit/detail, account status, activity and staff invitations. | Shared tabs, clear list/record actions, responsive filters and staff details. |
| Roles, assignments and audit | Role list/form, staff role list/assignment, paginated audit. | Enterprise table and permission selector styling with existing route-specific gates. |
| Profile and Account Security | Profile and password tabs, email ownership, account activity and session revocation. | Accessible tabs and consistent personal settings sections. |
| Media Library and other scaffolds | Media Library has a controller and Blade files, but no registered route. Some resource routes have empty actions or stale view targets. | Excluded from primary navigation and feature activation. Existing operational entry points are listed above. |

Bootstrap 5.3.3 and Bootstrap Icons are already vendored. The redesign uses a single admin Vite stylesheet with a scoped shell. The baseline loaded an absent admin stylesheet/script, global Tailwind preflight and several unused vendor libraries. The old shell had a click-only icon toggle, incomplete route state, inconsistent breadcrumbs and tables that could exceed the viewport. Existing server filters, status/version fields, private download URLs, permission names and editor integrations inform the new components.

## Design system

Use a near-white slate canvas, white bordered panels, slate text and a restrained blue accent. Maintain a 256 px desktop navigation, 72 px icon rail, 64 px header, and 8 px spacing rhythm. Page headings, breadcrumbs, panels, table regions, feedback, actions and status treatments are shared. Company marks use the current approved branding asset.

## Routes and workflow boundaries

| Area | Named routes | Permission and form boundary |
| --- | --- | --- |
| Dashboard | `dashboard`, `admin.dashboard` | `dashboard.view` for entry. Analytics, Insights, applicants, contacts, notifications and audit each have their own read gate. |
| Pages | `pages.*`, `custom.pages.*`, `page-groups.*` | `pages.*`. WYSIWYG content, HTML/ZIP inputs, group and publication controls retain their names and validators. |
| Editorial | `insights.*`, `admin.insights.read`, `categories.*`, `tags.*` | `insights.*`. Status, category, `tags[]`, images and the `_content_version` round trip through the existing publishing code. |
| Knowledge | `knowledge.admin.articles.*`, `knowledge.admin.categories.*`, `knowledge.admin.feedback*`, `knowledge.admin.assets.*`, `faq.admin.*` | Module-specific gates for scheduling, related content, attachment restrictions and version fields. |
| Business | `services.*`, `products.*`, `pricing.*`, `partners.*`, `clients.*`, `institutions.*`, `employees.*` | Existing resource read/create/update/delete grants. Pricing uses product grants. Preserve image inputs, service/product versions and the external pricing row form associations. |
| Engagement | `admin.contacts.*`, `admin.notifications*`, `notifications.read`, `forms.*` | Preserve contact deletion, notification visibility and mark-read grants, form capabilities, submission lifecycle, exports, restricted file access and reCAPTCHA grants. |
| Recruitment | `careers.*`, `admin.applications.index`, `applications.*` | Vacancy and applicant grants stay independent. Keep status values, notes, version fields, private file inputs and authenticated download links. |
| Configuration | `menus.*`, `menu.items.*`, `seo.*`, `company_setting.*` | Menu grants and existing settings grants. SEO and branding keep server field rules and persisted revisions. |
| Access | `users.*`, `staff.invitations.*`, `access.*`, `admin.profile.*`, `account.security` | Keep the existing combined invitation grants, role-management and permission-management gates, record policies, session revocation and self-service rules. |

## Implementation notes

- The shared Blade layout owns the top bar, responsive navigation, breadcrumbs and main landmark. Sidebar membership is evaluated through the existing Laravel gates. The icon rail remembers its desktop preference. The mobile drawer uses Bootstrap focus management and supports Escape, backdrop dismissal and a close button.
- The dashboard queries each data source only after checking its module permission. Visitor counts use conditional aggregates and one date-bounded grouped query. Year charts combine daily groups into months. The application comparison uses an equal elapsed period and appears only when the previous count is nonzero. Recent tables are bounded to five rows per data source.
- Dashboard Insight links use the authorized edit route where applicable and use the existing read route for read-only staff. Contact and application links use their protected details routes. Notifications reuse the existing visibility and destination logic.
- The admin has its own Vite CSS and JavaScript, vendored Bootstrap and Bootstrap Icons. Existing Laravel pagination stays server-side. Empty and irregular tables render as plain Blade tables when the client table library cannot enhance them. The legacy contact search/sort acts only on the loaded page and is labeled accordingly. Whole-directory searches retain their existing client-side behavior.
- Custom Pages and Knowledge continue to use vendored TinyMCE. The existing Summernote workflows remain available for Insights, Services and Careers where their legacy assets load. Those editors use local TinyMCE if the legacy CDN is unavailable. Insight tag filtering retains the submitted `tags[]` field and the existing publication control.
- The taxonomy dialogs share accessible labels and retain the existing create, update and delete requests. The tag controller now redirects to its existing `tags.index` route after a mutation. Insight category counts come from the existing relation.
- Branding and applicant mutations continue to use their existing validation, version checks, storage paths and retention rules. The branding preview reads a selected local image in the browser. The persisted logo and favicon come from the existing safe asset helper.

## Evidence

The before views use the PR #15 baseline. Both sets use local synthetic data. The Browser plugin was unavailable in the session, so screenshots and interactions were exercised with Python Playwright and local Chromium. External requests were blocked for browser workflow tests. The generated design was compared with the rendered desktop and mobile chrome. The implementation uses the app’s actual route labels, metrics, brand assets and available workflow controls.

| Screen | Before | Redesigned |
| --- | --- | --- |
| Dashboard desktop | [Before](evidence/before/dashboard-desktop.webp) | [After](evidence/after/dashboard-desktop.webp) |
| Dashboard at 390 px | [Before](evidence/before/dashboard-390.webp) | [After](evidence/after/dashboard-390.webp) |
| Sidebar | [Previous toggle](evidence/before/rail-legacy.webp) | [Expanded](evidence/after/sidebar-expanded.webp) · [Icon rail](evidence/after/sidebar-collapsed.webp) |
| Staff list | [Before](evidence/before/staff-users.webp) | [After](evidence/after/staff-users.webp) |
| Staff form | [Before](evidence/before/staff-edit.webp) | [Create](evidence/after/staff-create.webp) · [Edit](evidence/after/staff-edit.webp) |
| Insight editor | [Before](evidence/before/insight-editor.webp) | [After](evidence/after/insight-editor.webp) |
| Knowledge Center | [List](evidence/before/knowledge-list.webp) · [Editor](evidence/before/knowledge-editor.webp) | [List](evidence/after/knowledge-list.webp) · [Editor](evidence/after/knowledge-editor.webp) |
| Custom Forms | [List](evidence/before/forms.webp) · [Builder](evidence/before/form-builder.webp) | [List](evidence/after/forms.webp) · [Builder](evidence/after/form-builder.webp) |
| Recruitment | [Table](evidence/before/applications.webp) · [Detail](evidence/before/application-detail.webp) | [Table](evidence/after/applications.webp) · [Detail](evidence/after/application-detail.webp) |
| Company branding | [Before](evidence/before/company.webp) | [After](evidence/after/company.webp) · [Saved assets](evidence/after/branding-persisted.webp) |
| SEO Management | [Before](evidence/before/seo.webp) | [After](evidence/after/seo.webp) |

Additional small-screen captures at 360 px include the [staff table](evidence/after/staff-users-360.webp), [form builder](evidence/after/form-builder-360.webp), [application details](evidence/after/application-detail-360.webp), [company settings](evidence/after/company-360.webp), and [SEO table](evidence/after/seo-360.webp).

## Validation results

| Gate | Local result |
| --- | --- |
| PHP 8.2 | 524 passed, 4,224 assertions |
| PHP 8.3 | 524 passed, 4,224 assertions |
| PHP 8.4 | 524 passed, 4,224 assertions |
| MariaDB 11.4.13 concurrency | 90 passed across all eight suites, zero failures or skips. Verified expected counts, run IDs and commit IDs. |
| Runner and ledger controls | 33 passed |
| Existing browser workflows | 57 passed across staff, custom pages, SEO, Forms, Knowledge, Insights, Careers, website integration and branding |
| New admin browser suite | Four scenarios passed across 73 destinations and 1440, 1024, 768, 390 and 360 px. Checks include keyboard and focus behavior, notifications, role filtering, chart fallback, modal and row actions, TinyMCE initialization, file previews, validation, pagination and logout. |
| Queue admission safety | Staff and contact synthetic failure/retry checks passed |
| Dependencies | Composer and npm audits reported zero advisories. The bundled TinyMCE audit passed. |
| Build and static checks | Production Vite build, Blade compilation, route cache, PHP syntax, Pint on touched PHP, JavaScript syntax and browser test syntax passed. |

The PHP matrix and MariaDB ledgers were run on `ef49a73`. The final browser suite and Vite build include the later JavaScript-only corrections for empty tables and chart labels. The browser regression scripts exercise the real form submissions and private download routes with synthetic data. Existing selector changes follow the redesigned navigation and the active Insight editor.

### Concurrency ledger

| Suite | Verified scenarios |
| --- | ---: |
| RBAC | 6 |
| Publishing | 12 |
| Insight views | 3 |
| Branding | 8 |
| Website integration | 12 |
| Careers | 10 |
| Knowledge | 12 |
| Staff | 27 |

## Scope and remaining limitations

- The operational routes in the inventory have the shared UI. Media Library, empty resource actions and the stale standalone Insight category editor remain outside the rollout. Categories and tags use their live list and modal flows.
- Some record-specific screens are exercised through the existing browser workflows, including submission details, grouped HTML and ZIP page editing, and private-document downloads. The shell smoke suite uses direct visits for the main module lists, create routes and seeded edit routes. Record policies and backend permissions remain the source of authorization.
- Dense audit, pricing, and multi-column records can scroll horizontally inside the named table region on narrow screens. The page itself fits the tested viewports.
- The screenshot data and browser tests use Chromium with synthetic records. The live mail transport, production data, browser engines other than Chromium, and the external Summernote CDN were outside this run.

## Staging acceptance and rollback

1. Build the branch assets and run the Laravel suite with an isolated test database and mail capture. Use the same Vite build for the staging PHP release and its manifest.
2. Sign in with representative authorized and restricted staff accounts. Verify their navigation and dashboard data, notifications, account menu, logout, and ordinary account security. Check page geometry at 1440, 1024, 768, 390 and 360 px.
3. Follow normal staging workflows for content publishing/preview, contact review, form building and private downloads, applicant status and notes, account access, and logo/favicon replacement. Confirm the old assets remain available and stale submissions still require a reload.
4. Compare the public homepage and hero, Insights, Knowledge, Careers, Contact, and a public Custom Page against the existing staging build.
5. Review the Draft PR and required CI checks before any release decision. This change requires zero migrations. To roll back after a release, restore the previous application release with its matching Vite build and manifest.

## Changed files

The implementation touches the admin layout and its Blade component, admin-only Vite CSS/JavaScript, active admin views, the admin branch of Account Security, and the three small dashboard/taxonomy controller changes. Validation changes cover the isolated browser fixture and workflow, the dashboard feature tests and selectors affected by the new UI. Run the command below to reproduce the exact inventory of module and evidence files.

```sh
git diff --name-status d19da72..HEAD
```
