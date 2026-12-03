# Phase 4D staging and owner acceptance

Run these checks only on separately authorized staging or owner-controlled replicas. Use synthetic records, approved test mail recipients and the actual planned Hostinger deployment topology. Keep private evidence and redacted diagnostics under owner control. Phase 4C fixtures do not establish target-host behaviour.

## Prepare the release

1. Confirm the approved candidate SHA and lockfile hashes. Install production Composer dependencies from the lockfile. Build from `npm ci` and `npm run build`. Stage the matching application release, `vendor` tree and complete `public/build` directory including the Vite manifest. Keep the previous release's source, assets and vendor tree together.
2. Verify the target web and CLI PHP versions, GD, DOM/libxml, mbstring, ZIP, cURL, correct PDO driver and PCNTL in the supervised Linux worker runtime. Ensure consistent APP_KEY policy, canonical HTTPS APP_URL, secure cookies, debug off, protected configuration and writable private storage. Build config, route and view caches with staging settings. Record versions and checksum results without credentials.
3. Independently verify the public document root and webserver rules. Check legacy Client, Institution and applicant URLs, unapproved assets, private storage and URLs behind the reverse proxy or CDN. Compare referrer, no-store, nosniff, sandbox, frame, robots and TLS/HSTS behaviour with expectations by route. Confirm edge caches cannot serve retired private responses.

## Database and historical files

1. Inventory the actual migration ledger and database engine and collation on an authorized replica. Produce a verified schema/data snapshot and separately escrow application keys through the owner. Baseline schema rehearsal used `93e192019180f2703c46ca78cea9d51e8f55d948`. A full migration filename/hash inventory belongs in the release bundle.
2. Run `php artisan insights:taxonomy-preflight` on that replica before forward migration. Review duplicate or inconsistent IDs with the owner and retest revised data. Preserve original relationships and records. Verify that a blocked migration leaves records unchanged.
3. Apply only outstanding migrations using `php artisan migrate --force` in staging. For the rehearsal baseline the pending order is `2026_12_01_000002_classify_client_files`, `2026_12_01_000003_add_client_logo_catalogue`, then `2026_12_02_000001_protect_insight_taxonomy`. Phase 4C adds no migration. Compare prices, records, audit history, relationship counts, publication fields, CAPTCHA and SEO settings, Client paths and default/recovery queues. Check a repeat is a no-op.
4. Independently reconcile historical Client, Institution and other storage with an authorized inventory. Record the disposition and authorization for historical files. Do not infer public status from a legacy name. Preserve unclassified records and files during reconciliation.
5. Rehearse an application cutback with the compatible forward schema, or an owner-reviewed recovery from a verified clean backup if the earlier code cannot safely read the schema. Keep approved storage containment in place. A destructive historical database rollback is unsupported. Verify recovery time, integrity and access on an isolated environment and record OPS-01 sign-off.

## Queues and providers

- Confirm Hostinger supports the selected Linux process mechanism, SMTP timeouts, queue/database access, restart and monitoring. Use Supervisor for production unless separate scheduler acceptance has been demonstrated. Check the [queue deployment profiles](phase-4d1a-queue-deployment.md) and record read-only preflight, queue health and independent liveness evidence. Existing application jobs require `default` and recovery requires `password-recovery`. Example commands using the same application database and release follow. Provide a worker stop grace period above the relevant timeout.

  ```bash
  php artisan queues:work default --mode=supervisor
  php artisan queues:work password-recovery --mode=supervisor
  ```

- Configure database reservation timeout above the maximum job timeout, for example `DB_QUEUE_RETRY_AFTER=90`. Set `MAIL_SMTP_TIMEOUT=15` for SMTP and measure actual end-to-end behaviour with a non-logging mailer and an approved recipient. Verify that one unavailable worker leaves the other queue progressing, expired jobs do not send, alerts cover failures and oldest pending age, and neither credential URLs nor private recipient data enter mail/worker/proxy diagnostics. Review uncertain delivery and superseded invitation handling. [Password recovery and safe cutback](../security/password-recovery-operations.md)
- Verify the real reCAPTCHA provider on the explicitly approved staging hostname before enabling anything on production. Test visible/deferred widgets, failure help and owner recovery using the existing procedure. Preserve supported Maps and verify the existing consent/user-action loading.
- Confirm public legal content, approved third-party links, mail destinations and site metadata with the owner. Check the intended canonical domain, robots and sitemap safely in staging. Record Search Console and field metrics as separate production follow-up evidence.

## Sign-offs

- The independent reviewer approves the exact candidate, findings dispositions and the staff invitation transaction boundary.
- The owner approves the document/record reconciliation and verifies Hostinger infrastructure, TLS and containment.
- The operator verifies both real workers, approved SMTP, monitoring, backup restore and recovery rehearsal.
- A separate owner deployment decision records all gates and approves the exact release. Production remains **NO-GO** until every required item is evidenced.
