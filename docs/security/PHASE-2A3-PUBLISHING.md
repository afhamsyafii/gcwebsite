# Phase 2A.3 — Publishing concurrency remediation

Baseline: `51abfd97853939bc273caf8ef1a1a3b1cf602a3e`; branch `feature/user-management-rbac`; Draft PR #3. The independent re-review's new Medium finding M1 is the scope of this change. No production, hosting, DNS or production credentials were accessed. This does not establish incident recovery.

## Root cause and correction

Page updates authorized against a route-bound draft snapshot. Insight updates checked one lookup, fetched again without rechecking, and began their transaction afterward. A concurrent publisher could therefore commit before the pending draft edit overwrote content or publication state.

`app/Services/CmsPublishing.php` now owns Page/Insight create, update and direct deletion. Each mutation uses the existing `Rbac::mutate` transaction/security mutex, reloads and locks the actor, compares the request's bound `auth_version`, rechecks the administrator boundary and module action permission, then obtains the record through a single current `SELECT ... FOR UPDATE`. Current publication state and requested publication state are checked against the fresh actor before any content, tags or media are changed. Supported RBAC/account mutations take the same security mutex, so permission/session revocation serializes with these writes. Lock order is security state, actor, content, then dependent tags. SQLite ordering tests are not row-lock evidence.

Editing, unpublishing, archiving or directly deleting currently published content requires the module publish permission as well as the appropriate update/delete permission. Draft edits remain available to explicitly authorized draft writers. Default Author remains create-only; this change does not assign privileges or add ownership-scoped Author editing. Editor, Administrator and Super Admin publishing workflows remain supported. Other source paths were inspected: frontend Insight counters do not publish; category deletion already refuses categories with attached insights. No separate Page/Insight publish action or job was found. Arbitrary SQL/imports/vendor integrations are trusted-code paths and must use the service to participate in this contract.

Denied fresh authorization produces 403; a superseded actor/session produces 401 for JSON requests (normal authentication handling for browser requests). Failures roll back the mutation rather than returning a success redirect. Requests reaching the lock first may complete before revocation commits; requests ordered after revocation are denied. This is serialized mutation authorization, not cancellation of an operation that has already committed.

## Content and UI compatibility

- Sparse updates change only submitted, validated fields. Omitted publication flags, content, metadata, images and tags keep current persisted values.
- Existing edit forms submit a content revision hash. Under the lock, stale forms return **409** and must be reloaded. The hash includes persisted content and sorted Insight tag membership, excluding timestamps/view counters; it grants no authority and cannot bypass publisher checks. Tokenless integrations retain serial, explicit-field last-writer behavior; they should send `_content_version` to reject overlapping stale edits. Omitted fields are always preserved.
- Page slug changes remain explicit. Insight edits preserve the existing slug/URL and publication timestamp unless publication state actually changes. Title edits no longer silently rewrite Insight URLs.
- The Page visibility checkbox submits explicit false when unchecked; omission preserves visibility. Insight forms explicitly signal tag submission so clearing the multi-select still works while API omission preserves tags.
- Published delete controls are hidden for draft-only operators; server checks remain authoritative. Rich text continues through existing sanitizing model accessors. Homepage, heroes, branding, public templates, CSS/JavaScript and assets are unchanged.
- Refactored Insight media replacement stores and verifies the new image first, commits the reference before old-file cleanup, and cleans unreferenced new files on ordinary exceptions. Cleanup rejects external/unsafe paths and skips referenced files. Cleanup failure is reported for retry. Hard process termination/outer transaction abandonment can leave orphans; this is not a durable media journal. Existing images must not be removed by an indiscriminate cleanup job.

## Verification

Local PHP 8.4.24, synthetic fixtures only:

| Check | Result |
| --- | --- |
| Complete Laravel suite | **163 passed, 1,565 assertions** |
| New publishing regressions | **28 cases**, including draft edits, intervening publication, direct unpublishing/deletion denial, three publisher roles, omitted fields/URLs, stale forms/tags, permission/session revocation, Author creation, denied upload and late-failure rollback |
| Real publishing concurrency | **12 passed** on MariaDB **11.4.13**, InnoDB, **REPEATABLE-READ**, separate PHP processes/connections with pipe barriers and no timing sleeps |
| Retained real RBAC/account concurrency | **6 passed**, including last-root contention, account promotion/revocation, recovery/login, audit rollback and state/cutover rollback |
| Composer / npm / vendored advisory scans | No reported advisories; npm zero vulnerabilities; configured vendor scan identifies TinyMCE 8.10.2 |
| Composer manifest / platform checks | Passed |
| Production asset build | Passed; public CSS/main asset hashes unchanged |
| Route / Blade caches | Passed; local caches cleared afterward |
| Pint / whitespace | Passed |
| Browser checks | Draft Page/Insight creation/editing, pending-update denial after another session publishes, stale-form 409, publisher checkbox unpublishing/editing, restricted deletion controls, public Page content, desktop/mobile homepage and hero passed |

Real publishing cases cover both modules: pending draft versus publication, publisher stale-form conflict, independent partial updates, session revocation, role/permission revocation, and waiting directly on a content-row lock held by another transaction. The last case deliberately bypasses only the security mutex in a synthetic publisher fixture to verify the current locking lookup under REPEATABLE-READ; it is not a recommended application write interface. Assertions inspect final publication/content and unchanged denied fields.

Concurrency scripts refuse remote/non-testing configurations and require an explicitly selected, fresh local `gc_rbac_*` test database. They never clear existing accounts. CI retains the PHP **8.2/8.3/8.4** matrix and existing MariaDB job and adds a separate fresh-database publishing concurrency job. Final-head CI results are recorded in the PR and companion validation document. Local PHP 8.2/8.3 and Oracle MySQL execution are not claimed.

Browser artifacts/logs live outside the checkout at `/workspace/security-publishing-phase2a3-evidence/`. External requests were blocked; full CDN/Select2/Summernote/TinyMCE editor acceptance remains a staging requirement. Synthetic fixtures have no uploaded corporate logo/avatar files, so those screenshots do not establish branding asset completeness on a deployment.

## Modified files

- `.github/workflows/tests.yml`
- `app/Services/CmsPublishing.php`
- `app/Http/Controllers/Admin/PageController.php`
- `app/Http/Controllers/Admin/InsightController.php`
- `resources/views/admin/pages/edit.blade.php`
- `resources/views/admin/pages/index.blade.php`
- `resources/views/admin/insights/edit.blade.php`
- `resources/views/admin/insights/index.blade.php`
- `tests/Feature/Security/PublishingConcurrencyTest.php`
- `tests/Integration/publishing-concurrency.php`
- `docs/security/PHASE-2A3-PUBLISHING.md`
- `docs/security/PHASE-2A3-VALIDATION.md`

## Migration, deployment and rollback gates

No migration, dependency upgrade, role/permission change, account promotion, content backfill or document migration is required for Phase 2A.3. Existing Phase 2A additive-schema/bootstrap/cutover instructions and applicant-document protections remain in force. Install the reviewed release under an approved maintenance window, clear/rebuild route/view/config caches and restart long-lived workers. Do not serve a mix of old and new mutation implementations. Existing edit tabs without a revision token should be closed and reloaded at cutover.

Before any approved deployment, use staging matching the actual target database engine/version/isolation and session driver. Repeat publishing/revocation/content-row races, verify 401/403/409 outcomes and no image/tag/content loss, exercise all publisher roles and explicit checkbox/tag clearing, confirm public URLs/rich formatting/hero design, and rehearse backup restoration and release rollback. Measure the single RBAC mutex with realistic account/content volume and verify deadlock/lock-timeout handling. A lock timeout/deadlock may return a database error; do not blindly retry stale forms. This validation does not prove every MySQL/MariaDB configuration or arbitrary uncoordinated raw writes.

Prefer a forward correction. If release rollback is necessary, stop writers/workers under maintenance and preserve the additive schema and all data/media. Reverting to `51abfd9` restores the reviewed publishing race and is not an authorization-safe public rollback target without restricting affected writes. This phase changes no RBAC enrollment; do not run `rbac:rollback` merely to revert publishing code. Broader RBAC rollback remains governed by `PHASE-2A-RBAC.md`.

**MERGE: NO-MERGE pending focused independent re-review of the publishing service, controller/form integration, concurrency tests and green exact-head CI. DEPLOY: NO-DEPLOY pending that review, staging acceptance and separately approved incident recovery.** No automatic merge or deployment is authorized or performed.
