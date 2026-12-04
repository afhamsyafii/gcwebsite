# Phase 4E.1 · First-party visitor analytics

> Current counting semantics, migration order and activation gates are in [Phase 4E.1a](phase-4e1a-analytics-release.md). The original local implementation record follows.

Base commit `7385c9c2d275802213da997cb7c070bfcfdd4f4b` on `main`. Implementation is on local branch `feature/phase-4e1-visitor-analytics`. Owner approval of a CI-safe publication approach is required before any push, pull request or hosted workflow.

## Assessment and implementation

U20 / DA02 identified an unpopulated visitor collection path. The legacy migration and `Visitor` model support historical IP-based rows. The dashboard read those rows, and the unused `Admin\VisitorController` still contains the older listing and month query. No route points at that controller. The owner reported zero production legacy rows. Phase 4E.1 did not query or change production.

The repository has no active site-wide collector or analytics consent. Existing recruitment and public form consents govern those submissions. Session, CSRF and staff authentication cookies continue their existing purposes. Insights' existing article-level view counter is a separate editorial feature. It remains independent of the consented page-view report. The new dashboard stops querying legacy rows and preserves its existing `analytics.view` gate, date filters, chart, accessible table and other dashboard modules.

| New table | Purpose | Integrity and indexes |
| --- | --- | --- |
| `analytics_visitors` | Anonymous browser with first and last activity in UTC. Stores a SHA-256 digest of the browser's random 256-bit identifier. | Unique browser digest, indexed last-seen time. |
| `analytics_sessions` | Visitor's session, UTC start and last activity, normalized landing path and fixed-category attribution. | Visitor foreign key, visitor/latest-ID and activity indexes. |
| `analytics_page_views` | One accepted visible page event with server-issued random event ID, normalized path, route name and UTC timestamp. | Session foreign key, unique event ID, time index. |

The migration is additive. Parent removal is restricted while children exist. No legacy records are imported or interpreted as page views. The browser metric estimates the number of anonymous browser credentials. Multiple browsers or devices, clearing cookies, declined consent and cookie expiry affect the estimate. Two simultaneous first consent submissions without a prior preference can receive separate identifiers before the browser settles on its saved choice.

## Eligibility and consent

- Eligible successful top-level HTML routes cover home, About Us, Contact Us, Business Services and service details, Software Solutions, Insights list/detail, Careers list/vacancy, Knowledge Center list/category/article, FAQs list/detail and published Custom Page shells. The current Software Solutions catalogue presents product details on its listing and links externally. The repository has no separate public product detail route. A future first-party product route requires deliberate review before inclusion.
- Explicit route names gate measurement. Admin, authenticated accounts, auth, invitations, application forms, search endpoints, private confirmations or receipt flashes, private previews and downloads, standalone form routes, assets and embedded HTML documents, SEO files and health checks are outside the collector. Only successful GET responses with `text/html` and the public layout can receive a grant. HEAD, redirects, errors, identifiable bots, non-document fetches, prefetch and prerender are excluded. The browser only sends when a top-level document becomes visible. An HTML/ZIP custom page contributes a view through its top-level shell only.
- Collection and the new preference prompt default to off. When enabled, a native footer disclosure offers acceptance, rejection and later withdrawal with a standard same-origin CSRF-protected form. It works without JavaScript. Consent is required before storing an anonymous browser credential. A refusal saves only the fixed preference value so it can be respected. The app uses an encrypted, host-only `__Host-gc-analytics` cookie with Secure, HttpOnly, SameSite=Lax and a retention-length lifetime. Acceptance creates a new random identifier or reuses the currently accepted one. Withdrawal replaces the identifier with the declined preference, ends future browser collection and leaves previous rows subject to retention. An already accepted in-flight event may finish. Visitors keep normal site access regardless of preference.
- Paths are limited to the matched public route, safe ASCII slug characters and 255 bytes. Stored paths are lowercase without trailing slash, queries or fragments. Unusual encoded paths are omitted. For an external referrer the app derives a recognized or owner-reviewed domain, discards subdomains and stores no other referrer data. Unknown external domains contribute only the referral class. Organic, social, direct/unknown and campaign are approximate classifications. Campaign classification requires an exact approved `utm_campaign` value and stores only the class. The full user agent is not persisted. Session device and browser fields are coarse enums. Country is out of scope.

## Collection and reporting behaviour

A successful consented response embeds a five-minute authenticated grant bound to the encrypted preference cookie. The browser submits it asynchronously to one same-origin POST. The collector checks browser Origin and Fetch Metadata where present, grant expiry, cookie binding, content type, body length and a short request limit. It has no Laravel browsing session and does not update flash data or CSRF state. The server chooses the event ID, path and attribution. Replayed delivery of the same grant is idempotent. A genuine new top-level navigation receives a fresh grant. The browser makes one bounded retry when delivery fails or the collector returns 503. A successful page is unaffected by a collector failure.

The analytics transaction locks only the matching browser record. Its unique credential upsert, session selection and unique event insert serialize concurrent requests for that identifier. A session is reused until 30 minutes of inactivity. Known traffic attribution is captured once at the start of the session. The timestamp records when the visible event was accepted by the server in UTC. Disabling collection stops future acceptance. The collector has no mail queue dependency, synchronous external service or application-wide RBAC lock.

The dashboard reports page views today, this month, this year and all time retained. Counts exclude legacy rows. The trend keeps its existing presets and uses day or month boundaries in `ANALYTICS_TIMEZONE`, default `Asia/Kuala_Lumpur`. Boundaries convert to UTC before indexed query predicates. Summary, retained total and chart use three aggregate queries and return at most 31 buckets. The UI distinguishes zero data, disabled collection and unavailable data. Staff without `analytics.view` receive no analytics queries or values. CLI browser and session totals count their respective retained rows.

The collector protects same-origin ingestion and keeps credentials, event grants, raw payloads, raw IPs, referrer paths, form fields, full URLs and full user-agent strings out of analytics tables and application analytics logs. The collector's minute limiter uses 4,096 short keyed buckets derived from the framework-resolved client IP. Shared egress and bucket collisions can reduce counts. Deployment proxies must maintain the existing trusted-proxy boundary. Host access logs, intermediaries and other application modules have independent policies. Ensure the host does not capture collector request bodies or preference cookies. Latest main also contains an unrelated public route that invokes a storage-link maintenance command. Its application source warrants owner security review under a separate change. Phase 4E.1 did not invoke or alter that route.

CDN/full-page caching must respect private/no-store HTML and these POST routes. Cached personalised HTML, back-forward restores, disabled JavaScript, blocked scripts or cookies, browser privacy preferences, automation that impersonates a browser and pre-render variations can affect measurement. Browser grants are short lived. Recognized and allowlisted domains are estimates based on referrer data supplied by the browser. Production HTTPS, edge caching, PHP worker capacity, real referrers and traffic have to be verified on the intended host.

## Configuration and retention

| Setting | Default | Meaning |
| --- | --- | --- |
| `ANALYTICS_ENABLED` | `false` | Enable the opt-in surface and collection after owner review. |
| `ANALYTICS_SESSION_TIMEOUT` | `30` | This release validates a 30-minute inactivity interval. |
| `ANALYTICS_RETENTION_DAYS` | `90` | Retained history and preference lifetime, allowed range 7–365 days. |
| `ANALYTICS_AUTO_PRUNE` | `false` | Enable the reviewed daily maintenance at 03:35 reporting time through the existing Scheduler. |
| `ANALYTICS_TIMEZONE` | `Asia/Kuala_Lumpur` | IANA zone for reporting and optional retention scheduling. |
| `ANALYTICS_CAMPAIGNS` | Empty | Comma-separated reviewed lowercase identifiers, up to 40 characters per value. |
| `ANALYTICS_REFERRING_DOMAINS` | Empty | Comma-separated, reviewed registrable domains in lowercase ASCII. Avoid subdomains, wildcards and overloaded public suffixes. |

Run `php artisan analytics:health` for configuration, consent prerequisites, schema, aggregate row counts and last recorded UTC activity. HTTPS and browser/host behaviour still require separate evidence. Run `php artisan analytics:prune` for a read-only preview. It shows currently eligible old views and existing orphan rows. Applying can expose additional orphans after those views are removed. Independently approve the cutoff and backup before `php artisan analytics:prune --apply` or `ANALYTICS_AUTO_PRUNE=true`. Each application deletes at most 10,000 rows per table in bounded batches, checks for surviving children, and leaves `visitors` and unrelated data alone. Keep private retention output rotated. Monitor whether batches are keeping up with arrivals and review manual passes if a backlog develops. Keep tracking disabled unless a reviewed retention plan has an owner.

## Hostinger no-SSH runbook

1. Use File Manager or a provider snapshot to back up the exact current code, built frontend, private configuration, storage mapping and production database. Verify an owner-approved restore procedure. Record the current application key, cache and working permanent scheduler/queue settings through the approved private backup process. Keep backups, logs and marker directories outside the web document root.
2. Keep tracking and auto-pruning disabled while staging files. Upload the runtime manifest below and the matching production Vite build. Keep the live `.env`, storage, existing assets and vendor set. The phase adds no Composer or npm dependencies. Build from the reviewed local revision, upload the complete matching `public/build` output and switch its manifest with the assets present. Do not publish private configuration, scripts or administrative commands through a web route.
3. Through a temporary Hostinger Custom Cron entry, use the application directory and `/opt/alt/php82/usr/bin/php`. Run `artisan migrate:status` and record pending migrations privately. Review and apply the new analytics migration only after confirming the current database and prerequisite baseline. If any unexpected migrations are pending, pause for their review. Verify the three added tables and legacy row-count preservation with owner-controlled read-only SQL. Commands below are examples for approved owner execution.
4. Refresh configuration, route and Blade caches through temporary cron. Run `analytics:health` and the retention preview with collection disabled. Remove each temporary cron entry and check its private log and exit status before moving to the next step. Leave the working permanent Laravel scheduler and queue processes in place.
5. Update the privacy notice before enabling collection. State the purpose, first-party opt-in, collected fields, anonymous-browser estimate, recipients/access, retention, withdrawal and the privacy contact. Approve the separate retention plan and any campaign or referring domains. Use staging or an authorised release window to test HTTPS, Secure/HttpOnly/SameSite, a clean opt-out, reject and withdraw, accepted views across multiple pages, no tracking on staff/receipt/iframe pages, the dashboard gate, and unchanged contact queuing and emails.
6. After approval, set `ANALYTICS_ENABLED=true` in the private environment, refresh configuration, and compare health counters before and after a consented synthetic visit. Verify cache bypass and the origin on the public HTTPS hostname. Only enable auto-pruning after reviewing the preview and its operation through the existing cron.
7. To stop collection, set `ANALYTICS_ENABLED=false` and refresh config. Set `ANALYTICS_AUTO_PRUNE=false` if retention should pause for investigation. Leave analytics tables and the legacy table in place. On a software rollback restore a consistent source and asset set, refresh caches, preserve existing keys, queues and data, and keep the schema for forward recovery. Reapply a reviewed additive fix or retry the smoke test after correcting the cause. Some MySQL/MariaDB DDL commits independently of Laravel. A partial migration needs a reviewed forward repair or tested backup recovery.

In the Custom Cron frequency fields choose a short temporary interval. Use a new private marker for each reviewed action to prevent repeats. Replace the example path and inspect the log before removing the entry.

```sh
cd /absolute/path/to/laravel && (umask 077; mkdir storage/app/private/analytics-status-once && /opt/alt/php82/usr/bin/php artisan migrate:status) >> storage/logs/analytics-release.log 2>&1
```

Use the same private one-shot pattern for the expected migration and the following diagnostics. Only configure commands the owner has explicitly reviewed for the target database.

```sh
/opt/alt/php82/usr/bin/php artisan migrate --force --path=database/migrations/2026_12_03_100000_create_analytics_tables.php
/opt/alt/php82/usr/bin/php artisan config:cache
/opt/alt/php82/usr/bin/php artisan route:cache
/opt/alt/php82/usr/bin/php artisan view:cache
/opt/alt/php82/usr/bin/php artisan analytics:health
/opt/alt/php82/usr/bin/php artisan analytics:prune
```

In phpMyAdmin use metadata and aggregates only for the baseline comparison. The owner can record the same values before and after the migration and confirm that the new tables start empty.

```sql
SELECT COUNT(*) AS historical_rows, MAX(visited_at) AS last_historical_visit FROM visitors;
SELECT COUNT(*) AS anonymous_browsers FROM analytics_visitors;
SELECT COUNT(*) AS retained_sessions FROM analytics_sessions;
SELECT COUNT(*) AS retained_views, MAX(viewed_at) AS latest_event_utc FROM analytics_page_views;
```

## Changed-file upload manifest

| Area | Runtime files |
| --- | --- |
| Configuration and registration | `config/analytics.php`, `bootstrap/app.php`, `routes/web.php`, `routes/console.php`. Use `.env.example` as a reference only. |
| Migration | `database/migrations/2026_12_03_100000_create_analytics_tables.php`. |
| Application services | `app/Services/Analytics/Attribution.php`, `Collector.php`, `Preference.php`, `PublicPage.php`, `Reports.php`, `Settings.php` in that directory. |
| Controllers and middleware | `app/Http/Controllers/Admin/DashboardController.php`, `app/Http/Controllers/Frontend/AnalyticsController.php`, `app/Http/Middleware/PrepareAnalyticsPage.php`. |
| CLI | `app/Console/Commands/AnalyticsHealth.php`, `app/Console/Commands/PruneAnalytics.php`. |
| Views | `resources/views/admin/dashboard.blade.php`, `resources/views/components/front-layout.blade.php`, `resources/views/frontend/analytics/preferences.blade.php`. |
| Compiled delivery | `resources/js/analytics-page.js`, `resources/js/main1.js`, `resources/js/admin.js` are Vite source inputs. Deploy their matching complete `public/build` assets and manifest. |

Local test and documentation changes are `tests/Feature/Analytics/VisitorAnalyticsTest.php`, `tests/Feature/Admin/AdminRedesignTest.php`, `tests/Integration/analytics-mariadb.php`, `tests/Support/AnalyticsFixture.php`, `tests/Browser/admin-redesign-fixture.php`, `tests/Browser/admin-redesign.py` and this runbook. These files are unnecessary for runtime upload. Keep the Git branch and test evidence locally until publication is approved.

## Validation and disposition

- The full local PHP 8.2 and 8.4 suites each passed **700 tests and 7,257 assertions** with 12 added analytics tests. Existing dashboard authorization, contact, queued staff mail and public security regressions passed.
- The local MariaDB 11.8.9 analytics fixture passed the forward migration over an existing legacy row. It used six concurrent processes for first events and five for session expiry. Eleven submissions yielded seven distinct events, one browser and two sessions.
- With 100,057 synthetic page views, the application-service latency was 31.64 ms median and 39.05 ms p95 for a 30-day report (15 samples). Collector latency was 1.88 ms median and 2.04 ms p95 for 50 writes. Timing excludes HTTP and measures the isolated fixture only. The earlier chart query measured 132.94 ms median on the same workload. Indexed range counts reduced that time.
- All 118 existing MariaDB scenarios passed locally. Initial fixture setup failures were corrected for Client storage and taxonomy. The Insight Views and Knowledge suites passed after a rerun with local InnoDB snapshot isolation set to the older workflow default. MariaDB 11.8 had returned record-changed errors in those two suites. The new analytics concurrency fixture passed with MariaDB 11.8 defaults. Taxonomy upgrades passed on MariaDB and SQLite.
- The Chromium consent flow passed at 1440 and 390 pixels with a clean browser. It exercised a real CSRF rejection, keyboard consent, secure cookie attributes, two collected page views, withdrawal, refusal without JavaScript and no relevant console errors or overflow. A first smoke attempt timed out while the workspace was low on disk space. The existing homepage, contact and service, staff/email and admin dashboard browser workflows passed. The admin scenario was rerun after updating its visible-label selectors.
- The production asset build, cache compilation, PHP syntax and Pint checks, and Git whitespace checks passed. On a migrated fixture, health and the retention dry run left the SQLite database byte-identical. Cached scheduling kept all three existing maintenance tasks and added retention only when enabled.
- Standalone MySQL, actual Hostinger PHP/HTTPS, a live CDN and production volume have no local evidence. Hosted CI was intentionally left idle under the owner's quota restriction.

| Gate | Disposition |
| --- | --- |
| Implementation | The scoped first-party foundation is ready for review. |
| Local validation | See the recorded local checks above. |
| Owner review | Ready for review on the local branch. Owner approval is needed for consent text, privacy notice, data retention and CI-safe publication. |
| Production activation | **NO-GO** pending owner approval, target-host smoke tests, privacy notice, reviewed retention and CI-safe publication disposition. |

Phase 4E.2 reserves richer reporting, popular pages, traffic and device breakdowns and any authorized exports. Before defining Phase 4E.3, obtain owner approval for the next scope. Carry forward production measurement review, ongoing privacy and retention operations, and release acceptance. This implementation ends at Phase 4E.1.
