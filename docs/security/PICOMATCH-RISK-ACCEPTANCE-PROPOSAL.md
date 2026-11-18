# Picomatch risk-acceptance proposal — PENDING OWNER APPROVAL

**Status: PROPOSED / NOT APPROVED / NOT ACCEPTED.** This document does not authorize merging, deploying, bypassing a required check or changing repository protection. The implementing assistant cannot accept this risk on the owner's behalf.

Proposal version: 18 November 2026 (Asia/Kuala_Lumpur), Phase 2B.4, Draft PR #4. The approval record must identify the exact final remediation commit in PR #4. Baseline reviewed before this remediation: c1be8d1. Scope is limited to the dependency graph in package-lock.json, SHA-256 **91f072b9fa6dfb1bb00ad8acff41b1018c4cb7cd9b24f81e7ef15380f74174bf**; a changed lockfile requires reassessment.

## Advisory and available remediation

[GHSA-fc5q-39xc-vjpf](https://github.com/advisories/GHSA-fc5q-39xc-vjpf), CVE-2026-112366, is rated **High**. Attacker-controlled repeated-extglob patterns can cause excessive regular-expression matching and block a Node event loop. Official metadata rechecked on 18 November lists **<=4.0.7** as affected, with no first patched version. npm and the upstream latest release both identify **4.0.7** as current. The advisory-linked upstream PR #194 remains unmerged. No maintained, compatible patched release was available during this phase; no dependency override, parser patch, downgrade or audit exclusion was applied.

Affected installed paths:

| Dependency chain | Affected version |
|---|---|
| laravel-vite-plugin 2.1.0 → vite-plugin-full-reload 1.2.0 | picomatch 2.3.2 |
| tailwindcss 3.4.19 → micromatch 4.0.8, including fast-glob 3.3.3 → micromatch | picomatch 2.3.2 |
| tailwindcss → chokidar 3.6.0 → anymatch 3.1.3 / readdirp 3.6.0 | picomatch 2.3.2 |
| vite 7.3.8 directly and through tinyglobby 0.2.17 / fdir 6.5.0 | picomatch 4.0.7 |

Locations are node_modules/picomatch, node_modules/vite/node_modules/picomatch and node_modules/tinyglobby/node_modules/picomatch. npm ls/explain and the lockfile confirm these relationships. The current full audit reports **13 High affected entries** from this root advisory, not 13 unrelated CVEs. Future audit entry counts may vary without resolving the affected versions.

Upgrading one root copy does not necessarily fix nested or 2.x consumers. When a patch is available, update every affected chain through maintained compatible releases and rerun build/CSS/JS/browser/PHP checks. Current major build-tool upgrades or removal of the unused @tailwindcss/vite integration alone do not eliminate all identified chains. A replacement matcher is not a drop-in alias; arbitrary overrides and unmerged fixes are not acceptable remediation evidence.

## Reachable surface and production-asset evidence

Picomatch is installed and used in Node build/watch/filter code. It is not entirely unused. Its first-party pattern sources are reviewed configuration: fixed Tailwind content globs, fixed Vite entry paths and Laravel refresh paths. No first-party HTTP, CMS, database or upload path supplying attacker-controlled glob patterns was identified. Matching a changed filename as a subject is not itself evidence that the filename becomes a compiled pattern.

The current production build was instrumented to inventory all generated JavaScript chunks: **6 chunks / 66 unique modules**, with no picomatch or micromatch modules. This covers the configured frontend/admin entry points and generated chunks. npm audit --omit=dev also reports zero, but is not sufficient proof: axios/Alpine are declared devDependencies yet appear in browser bundles.

The identified risk concerns **Node development/CI/build availability**, not an established Laravel request or generated browser-JavaScript attack path. The upstream High severity remains visible. No adverse ReDoS payload was executed. This assessment does not certify deployment-only files, an exposed Vite server or Hostinger's actual process/network configuration; those were not accessed.

## Mandatory proposed controls

Approval requires evidence that all applicable controls are in place:

- Compile only reviewed repository/configuration globs. Do not source patterns from HTTP/CMS/database/upload/environment inputs or allow untrusted content to alter build/watch configuration. Review changes to source, dependencies, plugins and glob-generating paths.
- Use locked npm ci builds in isolated, unprivileged workers. Keep production credentials, writable production mounts and privileged runner tokens out of Node/PR jobs. Existing CI contents permissions remain read-only.
- Apply explicit CPU/memory, duration and concurrency limits in the build environment. Untrusted pull requests must not execute in privileged/shared production contexts. Infrastructure enforcement must be verified by the owner; this phase does not claim to have configured it.
- Keep Vite/watch/development servers off public and production interfaces. Do not run composer dev as a production service. Verify the release serves the PHP application and built assets. No production verification was performed here.
- Monitor and rescan at least daily, track upstream advisory/releases, and promptly validate a compatible fix when available. Preserve the visible full dependency scan and its failing result while unresolved.

Residual risk includes worker CPU exhaustion if an untrusted pattern is introduced, additional internal dev-server filtering paths not certified here, future dependency changes, and uncertainty about actual deployment controls. These restrictions reduce the identified exposure; they do not remove the vulnerable library or prove absence of every exploit path.

## Proposed duration and reassessment

Proposed window: approval on **18 November 2026**, lasting **at most seven days from the actual written approval timestamp**, with a hard latest stop at **25 November 2026, 23:59 Asia/Kuala_Lumpur**. The earlier deadline applies. If approval is later, the hard stop shortens the window; it does not extend automatically. The record must state exact start/end timestamps. No window has started because approval is pending.

Reassess immediately on a patched release; an advisory scope/severity change; a changed lockfile, build configuration, input source or Node endpoint; discovery of public dev-server exposure or privileged untrusted CI execution; a failed compensating control; or expiration. Do not auto-renew. An unreviewed parser change or installing another affected version does not close this finding.

## Owner decision and merge policy

Accountable approver: **project owner or an explicitly delegated security approver; identity/signature not supplied**. The owner must explicitly approve this exact scope, controls and deadline. Implementer statements, passing functional tests, a read receipt, silence or this proposal's presence in Git are not approval.

Required approval record (all pending):

| Field | Pending value |
|---|---|
| Approver identity and authority | Not supplied |
| Exact remediation commit and lockfile digest | Final PR #4 SHA must be specified; digest above |
| Control verification evidence and responsible operator | Not supplied |
| Acceptance start/end timestamps, maximum seven days | Not supplied |
| Written decision/signature or approval link | Not supplied |
| Follow-up owner and patched-release tracking record | Not supplied |
| Reviewed treatment of the failing dependency merge check | Not supplied |

Read-only branch metadata reported main protected=false during this phase. Detailed protection/rules APIs returned 403 due permission/plan restrictions; the complete policy could not be verified. This does not authorize ignoring an audit failure or modifying settings.

If an effective branch/organization policy requires all checks green, acceptance alone does not satisfy it. An authorized maintainer must obtain a separately reviewed, narrow, time-limited exception defining the exact commit/advisory, approver and any permitted manual override; if policy forbids such an exception, wait for a validated fix. Do not disable checks, alter their conclusions, reduce audit severity thresholds, add ignore rules, remove protection or force changes onto main. No such action was taken.

**Current recommendation: NO-MERGE / NO-DEPLOY.** After one final focused independent review, an owner may consider merging under the explicit time-limited acceptance and applicable reviewed exception process. No automatic merge or deployment is authorized, and acceptance would not establish production incident recovery. Staging acceptance and a separate deployment/incident-recovery decision remain required.
