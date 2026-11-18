# Isolated staff browser acceptance

Requires Python Playwright/Chromium, PHP dependencies and built Vite assets. The scripts refuse remote hosts, non-testing environments and databases outside `/tmp/gc-phase2b-browser-*`. Fixtures refuse an existing account population. All recipients/passwords are synthetic. No live mail is used; encrypted queued jobs are consumed through a fake inbox into process memory, never token logs/files.

Set `APP_ENV=testing`, `DB_CONNECTION=sqlite`, `DB_DATABASE` to a fresh file under the required prefix, `APP_URL=http://127.0.0.1:8778`, `MAIL_MAILER=array`, `QUEUE_CONNECTION=database`, `SESSION_DRIVER=file`, `CACHE_STORE=array`, and a synthetic application key. Then:

1. Create the empty SQLite file and run `php artisan migrate --force`.
2. Run `php tests/Browser/staff-fixture.php`.
3. From `public/`, run PHP's local server on port 8778 with Laravel's `../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php` router.
4. From the repository root, run `python3 tests/Browser/staff-management.py` with the same environment.
5. Stop the owned server afterward. Never point these scripts at a deployment database.

Artifacts default to `/tmp/gc-phase2b-ui-evidence`; `STAFF_UI_ARTIFACTS` overrides that directory. They contain screenshots and PASS summaries, not message bodies or invitation URLs. The CI `Staff browser workflows` job runs this sequence and retains the safe artifacts for 14 days. Public hero assertions follow the merged baseline's H1 markup. Responsive screenshots disable transitions to capture settled mobile geometry; the test also checks that the main column is not offset off-screen.
