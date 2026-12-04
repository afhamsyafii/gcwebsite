# Phase 4E.1c · Repository pull request policy

This proposal needs owner approval before `Repository PR policy` becomes an authoritative merge requirement. The branch started at `7385c9c2d275802213da997cb7c070bfcfdd4f4b` and incorporates `main` at `a2e42c558b72d8513bf23c52c5a6c53155cc4976`, including the owner's homepage product limit change. The follow-up regression test verifies the approved five-product contract. PR #34 remains separate at `d3ea1702e987a9e73ba855c466fb3504c79df3c2`.

## Proposed policy

The `Pull Requests` workflow evaluates the actual GitHub pull request event on `opened`, `synchronize`, `reopened`, `ready_for_review` and `converted_to_draft`. It checks the event repository and PR target against GitHub's repository name and ID and records the PR number, source type, lifecycle event and exact head SHA.

| PR state | Result |
| --- | --- |
| Draft from this repository or a fork | Report successful draft policy evaluation. GitHub retains the draft restriction on merge. |
| Ready from this repository | Pass. Repository members' edit access is controlled by GitHub's existing repository permissions. |
| Ready from a fork with maintainer edits allowed | Pass. |
| Ready from a fork with maintainer edits disallowed | Fail with a clear message. The owner should review the rule for forks where GitHub doesn't offer the setting. |
| Missing or unreadable event data, unexpected repository, unsupported event, invalid PR state or missing ready-fork edit setting | Fail explicitly. |

Maintainer edit access for ready fork PRs is an owner policy choice. The workflow's security depends on its permissions and how it handles event data. The proposed rule carries forward the intended contributor prerequisite of the inherited workflow and remains subject to owner approval. This job reads the point-in-time event payload. If the edit setting changes without a subscribed GitHub event, a new lifecycle event must deliver the updated value. Rerunning an older workflow uses its original payload. For owner review, compare the latest lifecycle run's logged head and state with the live PR.

## Trust and permissions

The policy job grants no repository permissions. It uses the Node runtime on the GitHub-hosted runner and has no external action or reusable workflow to pin. It requires no checkout, API request, token, secret, environment deployment, PR comment or closure. The shell runs a fixed script. It reads event values as data, validates the values it logs and leaves contributor-controlled titles, descriptions and branch names out of executable input and logs.

`pull_request` evaluates the workflow from the PR merge ref. A contributor may propose changes to the workflow itself. Require explicit owner review of workflow changes before using this result as an authority, and confirm whether an owner-managed required workflow is available if the repository needs enforcement independent of contributor-controlled workflow files. GitHub's existing fork approval, merge-conflict and ruleset handling still applies. [GitHub event and fork behaviour](https://docs.github.com/en/actions/reference/workflows-and-actions/events-that-trigger-workflows#pull_request)

## Workflow audit

| Workflow | Role and findings |
| --- | --- |
| `pull-requests.yml` | Inherited contributor notices and attempted PR closure. The `pull_request_target: opened` trigger uses the trusted base definition and misses subsequent head and draft-state changes. It grants PR write access to a mutable external workflow. The callee queries `laravel/gcwebsite`, catches lookup errors and can therefore report success without evaluating the actual PR. |
| `issues.yml` | Contributor notification on a `help wanted` label. Calls a mutable Laravel workflow with issue write access. Its comment incorrectly speaks for Laravel and the Laravel team. No change in this PR. |
| `update-changelog.yml` | Post-release changelog writer. Calls a mutable Laravel workflow with contents write access and makes Laravel version assumptions for non-main releases. The upstream shell embeds release-tag input directly. This warrants a separate review of argument handling, permissions and release behaviour. No change in this PR. |
| `tests.yml` | Application release validation with 17 jobs. Runs on pull requests, selected branch pushes and a nightly schedule. It has read-only contents permissions and checks out the requested PR head. Its external action tags are mutable and checkout uses the action's default credential persistence. Review SHA pinning and checkout credential lifetime separately while preserving coverage. No change in this PR. |

The original policy attempt had two pre-run billing annotations. Later reruns reported `startup_failure` with zero new jobs. GitHub did not expose a fresh runner or actionable startup log. The owner mismatch is independently confirmed by a previous nominally successful job that caught a `laravel/gcwebsite` lookup error. The code never ran in the latest failed startup, so it cannot establish that failure's cause. [Policy run](https://github.com/afhamsyafii/gcwebsite/actions/runs/47243244124) · [Historical lookup error](https://github.com/afhamsyafii/gcwebsite/actions/runs/47003854985/job/143903503816)

## Check compatibility and bootstrap

The accessible GitHub API reported `main` as unprotected and returned empty active branch rules and rulesets. Detailed classic branch protection and Actions administration endpoints returned HTTP 403 for the connected integration. The 17 application jobs remain owner-required release validation. The inherited `uneditable / draft` and `uneditable / uneditable` jobs were contributor automation. Before approval, the owner should verify whether either exact name is configured as required in repository or inherited organization settings. If required, review an explicit migration to `Repository PR policy` while retaining every other requirement. Perform any settings migration only with separate owner authorization.

During review, the new standard PR workflow can run from the proposed merge ref. The unchanged trusted-base `pull_request_target` on `main` can still start the old workflow when this infrastructure draft opens. A valid new workflow run gives evidence for the proposed check and does not satisfy any separately required legacy check. If GitHub blocks the proposed job or still requires the legacy jobs, have the owner inspect the effective Actions and branch rules and establish an authorized route that retains required controls. Keep both PRs in draft while that is unresolved.

## After separate owner approval

1. The owner reviews the policy semantics, job results and effective required checks before merging this infrastructure PR.
2. With explicit authorization for the follow-on stage, fetch corrected `main` and update PR #34. Confirm its application diff still matches the reviewed implementation. Leave it in draft.
3. Verify all 17 Tests jobs and the corrected policy job for PR #34's new exact head. Repeat applicable local regressions and report application merge readiness.
4. Obtain separate production approval. Keep analytics collection and automatic retention deletion disabled pending privacy and retention approval, staging restoration and rollback rehearsal, and Hostinger and CDN verification.
