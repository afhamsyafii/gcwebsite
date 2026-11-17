# Phase 2A.1 validation and modified-file inventory

Reviewed baseline: `29804ac5aa2ce2a49bb15b86b5ae44419042c879`. Branch: `feature/user-management-rbac`, Draft PR #3. Local verification date: 17 November 2026 (Malaysia). No production access or credentials were used.

## Results

| Verification | Evidence/result |
| --- | --- |
| Complete Laravel suite | **135 passed, 1,454 assertions**, PHP 8.4.24, isolated SQLite |
| New remediation tests | **32 cases**, deterministic interleavings and fault injection covering all eight findings, controlled recovery, provisioning and JSON compatibility |
| Real database concurrency | **MariaDB 11.4.13 / InnoDB / REPEATABLE-READ**, independent PHP processes/connections; six checks passed: competing last-root demotions, promoted-target update denial, actor revocation, recovery/login ordering, audit-failure rollback and controlled state repair/bootstrap/enforcement/rollback |
| PHP compatibility CI | PHP 8.2/8.3/8.4 and the MariaDB concurrency job all passed for implementation commit `01f5661234b7cea77c03b62bb57ecfc170686406` in [run 44009258549](https://github.com/afhamsyafii/gcwebsite/actions/runs/44009258549). This follow-up corrects validation documentation only; inspect its latest PR head checks as well. Local PHP 8.2/8.3 execution is not claimed. |
| Composer strict manifest validation / platform checks | Passed on local PHP 8.4.24 |
| Composer audit | No advisory/abandoned records |
| npm audit | Zero vulnerabilities |
| Configured vendored scan | No advisories; TinyMCE 8.10.2, ECharts absent |
| Additional banner-confirmed vendor checks | Bootstrap 5.3.3, ApexCharts 3.51.0, Chart.js 4.4.3: no reported advisories; not a complete SBOM |
| `npm ci` / production Vite build | Passed; public `style-zpmZJUpu.css` and `main1-CEEQWu2w.js` names unchanged |
| Route cache / Blade compilation | Passed; local caches cleared afterward; included in every PHP CI matrix job |
| Pint / first-party whitespace | Passed |
| Browser checks | User provisioning/deletion, 66-checkbox matrix at desktop/mobile, role assignment/revocation, old-session logout, Author page/insight drafts, rejected unauthorized publication, five-role insight navigation, Viewer action visibility, native pricing-form submission/read-only pricing and audit UI passed |
| Editor smoke | Local TinyMCE 8.10.2 initialized with configured plugins, formatting/table/link round trip passed, no page errors |
| Public regression smoke | Existing homepage and hero render at desktop/mobile sizes; no public templates/assets/branding CSS/JS sources changed |

Raw logs, scans, browser scripts and screenshots are outside the checkout at `/workspace/security-rbac-remediation-evidence/`. The suite includes 32 new regression cases alongside the retained tests. The database runner is `tests/Integration/rbac-concurrency.php`; it requires explicit local test environment/database safeguards and never clears existing accounts. The baseline's unsafe reproduction assertions remain in the independent review directory; new repository tests assert that those outcomes are prevented.

Browser external requests were blocked. The unchanged Summernote/Select2/CDN integrations therefore require staging UAT with intended CDN availability; draft submission checks used the underlying textarea where that editor was unavailable. No page errors occurred in the Root user/role/audit workflow. Fixture-dependent logos/avatars may be absent because no production uploads were imported. Source checks and targeted screenshots do not establish complete visual equivalence with every deployed CMS record.

The MariaDB results substantiate the tested version, isolation and scenarios. They do not establish Hostinger's engine/settings, all possible interleavings, large-account throughput or Redis/Memcached integration. Security writes use a singleton mutex; load/deadlock/timeout testing on the target configuration remains a staging requirement.

## Modified files relative to reviewed commit 29804ac

- `.github/workflows/tests.yml`
- `app/Http/Controllers/Admin/InsightController.php`
- `app/Http/Controllers/Admin/PageController.php`
- `app/Http/Controllers/Admin/ProfileController.php`
- `app/Http/Controllers/Admin/UserController.php`
- `app/Http/Controllers/Auth/AuthenticatedSessionController.php`
- `app/Http/Middleware/CmsPermission.php`
- `app/Models/Permission.php`
- `app/Models/Role.php`
- `app/Models/User.php`
- `app/Providers/AppServiceProvider.php`
- `app/Security/Rbac.php`
- `app/Security/Relations/GuardsRbacWrites.php`
- `app/Security/Relations/HasGuardedRbacRelations.php`
- `app/Security/Relations/RbacBelongsToMany.php`
- `app/Security/Relations/RbacMorphToMany.php`
- `app/Services/RbacAdministration.php`
- `app/Services/UserAccounts.php`
- `config/permission.php`
- `docs/security/PHASE-2A-RBAC.md`
- `docs/security/PHASE-2A-VALIDATION.md`
- `docs/security/PHASE-2A1-REMEDIATION.md`
- `docs/security/PHASE-2A1-VALIDATION.md`
- `docs/security/REVIEW-REMEDIATION.md`
- `resources/views/admin/dashboard.blade.php`
- `resources/views/admin/insights/create.blade.php`
- `resources/views/admin/insights/edit.blade.php`
- `resources/views/admin/insights/index.blade.php`
- `resources/views/admin/insights/show.blade.php`
- `resources/views/admin/pages/create.blade.php`
- `resources/views/admin/pages/edit.blade.php`
- `resources/views/admin/pages/index.blade.php`
- `resources/views/admin/products/index.blade.php`
- `resources/views/admin/products/pricing.blade.php`
- `resources/views/admin/services/index.blade.php`
- `routes/console.php`
- `routes/web.php`
- `tests/Feature/Security/RbacFoundationTest.php`
- `tests/Feature/Security/RbacRemediationTest.php`
- `tests/Integration/rbac-concurrency.php`

## Assessment and release gate

[PHASE-2A1-REMEDIATION.md](PHASE-2A1-REMEDIATION.md) contains the eight-finding mapping, revised mutation contract, migration/cache instructions, controlled state repair, rollback safeguards and remaining limits. The five default roles and 66 permissions are unchanged; no new privileges are automatically assigned. No dependency or schema upgrade is required beyond the existing Phase 2A additive migrations.

**NO-MERGE pending independent re-review and final-head CI acceptance. NO-DEPLOY pending staging/incident-recovery approval.** This implementation does not authorize a merge or deployment, establish production recovery or begin Phase 2B.
