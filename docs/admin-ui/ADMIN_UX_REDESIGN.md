# Gold-Cheers admin UI redesign

## Baseline and implementation inventory

The branch starts at `d19da72`, the merge of PR #15. The inventory follows registered GET routes, controller return values and the permissions in `CmsPermission`, dedicated route middleware and record policies. Create/edit actions that are implemented as modals are listed with their parent page.

| Area | Live views and existing workflow | Presentation change |
| --- | --- | --- |
| Overview | Both dashboard aliases use visitor counts, Insights categories, applications and recent contacts. | Permission-scoped metrics and bounded period comparisons, chart with a data alternative, recent work and quick actions. |
| Custom Pages and Page Groups | Standalone and grouped page lists; create/edit HTML or ZIP; TinyMCE, version fields, route previews, group modals. | Module breadcrumbs, clear page actions, editor and upload sections, responsive table and accessible dialogs. |
| Insights, categories and tags | Insight listing, create, edit, read/preview; filters and pagination; category/tag CRUD by modal. | Shared editorial headings, filter toolbar, status indicators, spacious editor, responsive taxonomy tables. Unused category and tag resource routes are excluded. |
| Knowledge, FAQs, feedback | Articles and FAQs list, edit/create, publication and preview; categories and feedback; record-scoped asset preview. | Consistent local navigation, editor/form spacing, readable tables and feedback states. Public preview remains the public rendering path. |
| Services and Products | Lists, create/edit, images/attachments, features; pricing belongs to a selected product. | Module list actions, comparable editor sections and responsive pricing controls. Pricing stays accessible from the product row. |
| Partners, Clients, Institutions, Employees | Directory lists and create/edit with image uploads. | Common directory and editor presentation with permission-controlled actions. |
| Contact Messages and Notifications | Paginated contact list and detail, quotation context, visibility-scoped notifications and mark-read actions. | Responsive inbox, notification menu and clearly labeled contact actions. |
| Forms, Submissions and Form Security | Forms listing and builder, allowed recipients, public preview; submission list/detail, filters, exports, private files, delivery retry, anonymization; reCAPTCHA settings/test. | Module navigation, builder sections, structured read-only detail and responsive filters. |
| Careers and Applications | Vacancies list, create, edit and details. Applications list, filter, detail, status, notes, private downloads and protected updates. | Separate vacancy and application navigation with consistent status, details and action patterns. |
| Menu Management | Menus and menu-item lists, create/edit and parent/target workflow. | Consistent list/form hierarchy, responsive nested rows and permission-aware controls. |
| SEO | Page search/list, page metadata editor and global settings. | Content filters, clearer local settings navigation and consistent form panels. |
| Company Profile & Branding | Company information, social links, metadata, map and safe logo/favicon replacement. | Grouped profile and branding sections, current asset previews and clear save action. |
| Staff and invitations | Staff overview, users list, create/edit/detail, account status, activity and staff invitations. | Shared tabs, clear list/record actions, responsive filters and staff details. |
| Roles, assignments and audit | Role list/form, staff role list/assignment, paginated audit. | Enterprise table and permission selector styling; preserve route-specific gates. |
| Profile and Account Security | Profile and password tabs, email ownership, account activity and session revocation. | Accessible tabs and consistent personal settings sections. |
| Media Library and other scaffolds | Media Library has a controller and Blade files, but no registered route. Some resource routes have empty actions or stale view targets. | Excluded from primary navigation and feature activation. Existing operational entry points are listed above. |

Bootstrap 5.3.3 and Bootstrap Icons are already vendored. The redesign uses a single admin Vite stylesheet with a scoped shell. The baseline loaded an absent admin stylesheet/script, global Tailwind preflight and several unused vendor libraries. The old shell had a click-only icon toggle, incomplete route state, inconsistent breadcrumbs and tables that could exceed the viewport. Existing server filters, status/version fields, private download URLs, permission names and editor integrations inform the new components.

## Design system

Use a near-white slate canvas, white bordered panels, slate text and a restrained blue accent. Maintain a 256 px desktop navigation, 72 px icon rail, 64 px header, and 8 px spacing rhythm. Page headings, breadcrumbs, panels, table regions, feedback, actions and status treatments are shared. Company marks use the current approved branding asset. No illustrations are needed in this workflow.

