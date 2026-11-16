# Phase 1: critical security hardening

> Historical implementation at `fb8c1d6`. The independent review found gaps in this version. Current fixes, migration instructions, validation and release gates are in [REVIEW-REMEDIATION.md](REVIEW-REMEDIATION.md); do not deploy using this historical record alone.

This branch fixes repository vulnerabilities. It does not establish production recovery, remove deployed persistence, modify DNS or clean the Hostinger database. Review alongside the original audit and preserve incident evidence before any production changes.

## Vulnerability-to-fix mapping

| Audit finding | Change |
| --- | --- |
| C2: public registration/auth-only CMS | Registration routes removed; all CMS routes, dashboard and notification aliases require `auth` and `can:admin`. Added fail-closed `users.is_admin` flag, not HTTP mass assignable. No automatic promotion of existing users. CLI-only membership management. |
| C2: unauthorized cross-account changes | Ordinary users cannot reach user management. Both user-management and self-service requests reject `is_admin`; self-service updates only the authenticated user. Ordinary accounts retain `/profile` without the admin layout or global notification data. |
| H1: unsafe CMS HTML | HTML Purifier allowlist applied to page, service and insight rich text on writes AND reads. Legacy raw database content is not bulk rewritten. Scripts, handlers, frames and dangerous schemes are removed; headings, tables, images, lists, links and restricted formatting remain. |
| H2: unsafe uploads | Profile image type, extension and 2 MB validation; explicit extension checks alongside MIME validation throughout upload controllers. SVG service icons excluded; media restricted to raster images/PDF and MIME-derived extensions. Added Apache/LiteSpeed rewrite defenses for executable storage paths. |
| H5: public applicant documents | New/replacement documents use the private local disk. Admin-only download route sends attachment/no-store/nosniff headers. View links use this route. No public-disk fallback. Added dry-run/copy/hash-verify/remove migration command. |
| H3/H4: dependencies | Laravel 12.38.0 → 12.72.0, Symfony HTTP Foundation 7.3.7 → 7.4.23, HTML Purifier 4.19.1; compatible transitive updates. Composer platform resolution targets PHP 8.2. Vite 7.3.8, Axios 1.21.1, concurrently 9.2.5 and patched transitive npm packages. Vendored TinyMCE upgraded to 8.10.2 because the last 7.x release still has an XSS advisory. |
| M1: unsafe links | Validate actual `custom_url`/`internal_url` inputs and employee social links using safe HTTP(S)/relative URL rules. Existing CMS `page` link-type form values supported. |
| M2: mail abuse | Contact/quote routes limited to five requests/minute per IP, messages bounded to 10,000 characters; contact persistence selects expected fields. |
| L1/L2: error handling and CI | Generic user/insight exception responses; main push CI enabled, assets built before tests, Composer/npm audits added. Existing broken profile tests now exercise retained self-service routes. |
| Route collisions | Removed duplicate pages resource; separated CMS/public show route names. Public homepage View All link goes to public insights rather than CMS. Route caching now succeeds. |

No homepage hero, branding, image or public CSS was edited. The homepage template change is one nonvisual route-name correction. Existing layout-rich-text blocks may lose disallowed active content or unsupported markup; review representative content in staging. No legitimate CMS database rows were deleted.

## Validation performed

- Laravel suite: **43 passed, 429 assertions**, using isolated in-memory SQLite on PHP 8.4.24. Includes registration denial, guests/ordinary users/admins, CMS route coverage, cross-account privilege rejection, new/legacy HTML sanitization, raster/oversized/non-image uploads, private downloads, migration dry-run/rerun/collision safety, trusted CLI membership and legitimate menu/rich-text preservation.
- Composer manifest validation and actual platform requirements: passed. PHP 8.2 dependency resolution is pinned; actual PHP 8.2/8.3 executions remain CI checks, not local results.
- Composer locked audit: no advisory records. npm audit: zero vulnerabilities. These results refer to the updated lockfiles at verification time, not deployed packages.
- `npm ci` and production Vite build: passed. Homepage `style-zpmZJUpu.css` and `main1-CEEQWu2w.js` asset names remain unchanged. Other app/admin assets changed as expected.
- Local Chromium/Playwright smoke: TinyMCE 8.10.2 initialized with the application's configured plugin set; toolbar, rich formatting, table and link round-trip passed with no page errors. External requests were blocked. Production scripts were never loaded or executed.
- `php artisan route:cache`: passed; cleared afterward locally. Modified PHP formatted with Pint. First-party whitespace checks pass; the unmodified upstream TinyMCE distribution contains whitespace warnings and is retained byte-for-byte for provenance.
- Separate vendored audit: **one remaining moderate ECharts 5.5.1 XSS advisory**, GHSA-fgmj-fm8m-jvvx. TinyMCE 8.10.2 has no reported advisory in that check. `python scripts/audit-vendored-assets.py` intentionally exits nonzero while ECharts remains affected; do not confuse this with the clean root npm audit.

Reproduce the optional browser check with `python scripts/smoke-editor.py` in an environment with Python Playwright and `/usr/bin/chromium`. It serves only local vendor files and blocks external requests.

## Breaking changes and migration requirements

1. **All existing users initially lose CMS access.** The existing schema had no trusted role field. Apply the additive `is_admin` migration and explicitly promote reviewed existing accounts. No email/domain allowlist or first-user shortcut is used. User management creates ordinary accounts; membership changes require trusted CLI access.
2. Public registration GET/POST returns 404. Existing login/password recovery remains. Ordinary users land on `/profile`; administrator aliases remain guarded.
3. Applicant documents must be migrated before normal downloads resume. The new application deliberately refuses old public files. The versioned Apache rewrite denies `/storage/resumes` and `/storage/additional_docs`; the production operator must verify these rules are honored. Nginx/edge configurations require separately approved equivalent controls. Audit orphaned copies and backups too; the command covers referenced documents only.
4. New upload policy rejects SVG icons, executable extensions and files outside explicit size/type lists. Existing legitimate image files are retained. MIME detection plus extension validation is not malware scanning or a substitute for disabling execution in writable directories.
5. Rich-text scripts, handlers, embedded frames and unsafe styles/URLs no longer render. Read sanitization leaves existing database bytes intact; subsequently saving content stores the sanitized result. Test any legitimate embeds before approving a narrow provider-specific alternative.
6. TinyMCE 8 is a major editor upgrade. Configured plugins and the local editing smoke passed; conduct a full CMS authoring UAT in staging. The explicit `gpl` setting uses the bundled open-source license; review license obligations or configure a properly obtained commercial license before release if required. No production license key was used. Package notices are retained; provenance is in `vendor-provenance.json`.
7. CMS show route names are now `admin.pages.show`, `admin.services.show`, `admin.insights.show`; public names stay public. Update any integrations outside this repository that incorrectly depended on the colliding names. Public insight detail remains incomplete from the original codebase.

## Reviewed deployment procedure — not executed on production

1. Retain filesystem/database snapshots and logs. Establish the actual document root and remove confirmed persistence through a separate incident response. Do not treat this branch as a forensic cleanup or blindly overwrite production-only files.
2. Prepare a clean staging/release directory using the reviewed commit. Use PHP >=8.2 with required extensions, `composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader`, `npm ci` and `npm run build`. Do not deploy node_modules, a Vite dev server, tests, development secrets, backups or audit captures to the public web root. Preserve verified legitimate uploaded files separately.
3. Validate environment configuration securely: production mode/debug off, HTTPS URL, secure cookies, correct trusted hosts/proxies, minimal filesystem permissions and private `storage/app/private` outside the public document root. Do not rotate APP_KEY blindly; encrypted data requires planning. Do not use the development seeder in production.
4. Take an approved maintenance/CMS write-free window. Deploy behind access restrictions and run `php artisan migrate --force`. This adds a column only; no existing account is promoted or removed.
5. Review the intended administrator's identity and account history, then run `php artisan security:admin <reviewed-existing-email>`. To revoke: `php artisan security:admin <reviewed-existing-email> --revoke`. These commands cannot create accounts and must not be exposed as HTTP endpoints.
6. Run `php artisan security:privatize-applicant-documents` (dry run). Investigate missing files or unsafe paths before proceeding. Back up document data securely. Run `php artisan security:privatize-applicant-documents --apply` only after approval: each public file is copied to private storage, SHA-256 verified, then its public copy removed. Existing differing private files fail closed with the original retained. Database path values stay unchanged. The operation is restartable; it is not an all-or-nothing transaction, so block concurrent uploads and resolve any interruption before reopening traffic.
7. Inventory orphaned documents and alternate public copies/caches separately. Verify all legacy document URLs are denied at the actual webserver/edge. Confirm public storage cannot execute PHP or other scripts. Application tests alone cannot validate Hostinger handler configuration.
8. Refresh config/routes/views using the approved release and restart relevant queue workers. Confirm deployed dependencies and assets match the reviewed release. Test guest and ordinary CMS denial, reviewed-admin access, self-service, authoring, safe uploads/private downloads, forms and homepage/hero rendering at desktop/mobile sizes.
9. Compare origin/edge content against legitimate data, purge only approved caches after evidence preservation, and perform Search Console recovery separately. No production recovery claim is justified solely by this PR.

## Rollback

- Keep the previous release and secure database/document backups with restricted access; record the exact release switch and migration steps.
- Prefer a forward fix or a known-safe release that retains the authorization boundary. Rolling back to the audited original commit reintroduces critical vulnerabilities. Keep CMS/traffic isolated if rollback is necessary.
- Leave the additive `is_admin` column and private documents in place during an application rollback. Do not drop the column or republish private files as a quick repair. Older code may not support private downloads; keep those unavailable until a compatible safe release is deployed.
- The migration's schema `down()` exists for isolated development rollback, but production use discards administrator membership. It requires a separate reviewed plan and backup.
- Do not restore a whole production database over new submissions or bulk unsanitize content. Restore individually verified data only under a coordinated recovery plan.

## Remaining risks / deliberately deferred work

- Active production spam, deployment-only files, poisoned database content, stolen hosting credentials, DNS/CDN changes and persistence remain outside repository remediation. The earlier audit confirmed public spam; this branch does not clean it.
- ECharts major upgrade to a patched 6.x release needs chart compatibility/visual checks; kept visible in the separate vendor scanner. Do not expose untrusted chart HTML/options in the meantime.
- Server-side sanitization cannot determine whether approved administrators are intentionally publishing SEO spam, nor remove malicious links already stored in navigation/company settings. Review existing content and accounts; add audit logging/MFA and more granular editorial roles in a later phase.
- Hosting headers/CSP/HSTS, session revocation on password resets, advanced upload malware scanning/re-encoding and privacy retention need further work. Existing notification GET mutations and stored notification redirects remain; no production headers or infrastructure were modified here.
- Service slugs still change on edits; insight detail and some dormant controllers remain incomplete. Resolve these separately without masking incident symptoms with redirects or robots exclusions.
- Full responsive visual UAT, actual PHP 8.2/8.3 CI, Hostinger webserver-rule tests and production document migration have not been performed locally. They are release gates, not assumed successes.
