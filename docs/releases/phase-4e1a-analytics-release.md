# Phase 4E.1a · Analytics remediation and release gates

The local feature started at `3a7767a4bc93724e1a209bb31aaccc978c79c7ee`. Its base is current `main` at `7385c9c2d275802213da997cb7c070bfcfdd4f4b`, which includes PR #33 merge `1d04f961edc4db6ee92bf14733f7f836b9905da5`. Three commits followed that merge. The `APP_TIMEZONE` support and `.htaccess` ignore rule remain in place. The public storage-maintenance route added by `86013c7` was removed as requested. Existing physically deployed links and the tracked Apache containment file remain in place.

## Analytics behavior

- Eligible public article GETs render with or without consent. The HTTP controller performs no popularity write. The consented page-view collector is the only counter writer for public traffic. Each newly accepted event is recorded once. The first eligible view of a published Insight per 30-minute-inactivity analytics session increments its historical total by one. Repeat navigation can add a dashboard page view without adding another popularity count. Retries, prefetches, background tabs, rejected consent and traffic while analytics is disabled add no article counts. A publication change before the event is recorded cannot increment an ineligible article.
- The stable internal Insight ID deduplicates even after a slug change. The ID is nullable in retained analytics. Its index supports the per-session lookup. Article deletion is independent of analytics retention. The existing popularity total, article listing, related content and editorial timestamps are preserved.
- Normally, consent changes update open eligible tabs through the same-origin browser channel. The message contains the choice only and leaves the receiving tab on its current page. Without channel support, the native accessible form works and the other tab obtains the current state on its next request. The HttpOnly cookie remains authoritative for collection and blocks requests sent after withdrawal. A request already admitted to the collector can finish.
- The identifier expires 90 days from the choice at the default configuration. Ordinary browsing keeps the original expiry. Decline or withdrawal stores an encrypted fixed preference with the same lifetime. The code currently derives both cookie expiries from `ANALYTICS_RETENTION_DAYS`. Page-view retention uses a separate 90-day UTC cutoff. The preview projects total deletions after eligible views and orphaned parents are removed. Apply rechecks remaining relationships, caps each table at 10,000 removals per run and preserves historical visitor and article totals.

## Hostinger without SSH

1. Verify the private File Manager backup, database export and a tested staging restore. Keep the production `.env`, application key, queues, scheduler and workers in place. Build and upload the matching Vite output. Verify the current document root, tracked containment rules and existing public storage link. Use trusted CLI or one-time hPanel cron for any necessary link provisioning with `/opt/alt/php82/usr/bin/php artisan storage:link`. Verify the public target first. A working link requires no operation. Keep private files outside the target and use no force or unlink flags.
2. Verify `/opt/alt/php82/usr/bin/php -v` and `SELECT VERSION()` in staging. Keep `ANALYTICS_ENABLED=false`, `ANALYTICS_AUTO_PRUNE=false`, `ANALYTICS_SESSION_TIMEOUT=30`, `ANALYTICS_RETENTION_DAYS=90`, `ANALYTICS_TIMEZONE=Asia/Kuala_Lumpur` and both attribution lists empty unless reviewed. Preserve the owner’s existing `APP_TIMEZONE`, canonical HTTPS `APP_URL` and production settings.
3. Use temporary, one-shot Custom Cron entries with private logs. Check migration status and apply only these migrations in order. Skip a migration that is already marked as run. The second only adds the nullable association and index. An older Phase 4E.1 installation retains its existing analytics rows.

   ```sh
   /opt/alt/php82/usr/bin/php artisan migrate:status
   /opt/alt/php82/usr/bin/php artisan migrate --force --path=database/migrations/2026_12_03_100000_create_analytics_tables.php
   /opt/alt/php82/usr/bin/php artisan migrate --force --path=database/migrations/2026_12_04_100000_add_insight_id_to_analytics_page_views.php
   /opt/alt/php82/usr/bin/php artisan config:cache
   /opt/alt/php82/usr/bin/php artisan route:cache
   /opt/alt/php82/usr/bin/php artisan view:cache
   /opt/alt/php82/usr/bin/php artisan analytics:health
   /opt/alt/php82/usr/bin/php artisan analytics:prune
   ```
4. Verify the configured engine, deploy/schema health, dashboard timezone and reporting totals, CDN bypass of eligible HTML and both analytics POST routes, and the live HTTPS cookie attributes with two independent browser profiles. Test refusal, acceptance, live tab control updates where available and withdrawal. Confirm protected file delivery, public media, contact email and scheduler operation.
5. Approve the privacy text and retention procedure before activation. Keep automatic deletion disabled. For later authorized manual cleanup, preview, record and approve the UTC cutoff and counts, apply in bounded runs, verify health and run the preview again. Only synthetic and disposable fixtures were changed during this review.
6. To deactivate, set `ANALYTICS_ENABLED=false` and `ANALYTICS_AUTO_PRUNE=false` and rebuild config cache. Confirm view totals stop growing. If source recovery is needed, restore matched code and assets, refresh caches and preserve historical data and both additive migrations. Any recovery to the original main requires a reviewed hotfix or retained block for the old maintenance route. An original main cutback would also restore the old independent article counter, so retain the Phase 4E.1a consent correction or document and approve the fallback behavior before any cutback.

**Owner review is the next gate.** Production activation remains blocked by owner privacy and retention approval, the staging restore, actual Hostinger HTTPS and cache checks, and the approved release procedure. Automatic deletion remains outside this release approval.
