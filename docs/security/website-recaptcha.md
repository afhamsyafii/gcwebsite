# Website form security operator guide

Gold-Cheers uses the existing Google reCAPTCHA v2 Checkbox and its server-side SiteVerify endpoint. The admin page is **Form Security** at `/admin/recaptcha`. The existing `recaptcha.manage` permission controls configuration and the verification test.

## Choose the key type and hostnames

1. Open the Google reCAPTCHA console for an authorized project. Create a **website Checkbox** key. Keep domain verification enabled.
2. Configure the exact site hostnames you serve. The application production allowlist is `goldcheers.com.my` and `www.goldcheers.com.my`. Configure any narrower production selection consistently in the app and Google. Put development and staging hostnames on separate keys. Keep localhost, wildcard domains and Google test keys out of production.
3. In Google’s key details, obtain the compatible **legacy secret key** for a third-party or SiteVerify integration. The public site key and its matching legacy secret form a pair. Keep the secret in the approved secret-management channel.
4. Confirm the authorized project and usage limits before activation. Google’s current limits and pricing depend on the account and project. This change provisions no cloud resources or billing arrangements.

Sources [Create a website key](https://cloud.google.com/recaptcha/docs/create-key-website), [Find the legacy secret](https://cloud.google.com/recaptcha/docs/create-key-website#find_the_legacy_secret_key), [SiteVerify response contract](https://developers.google.com/recaptcha/docs/verify), [Google usage and pricing](https://cloud.google.com/recaptcha/pricing).

## Configure and verify in staging

Use the deployment secret-management mechanism on the local, development or staging environment. Set `APP_ENV` to the appropriate environment and supply the separate key pair and exact hostnames. A comma-separated hostname list is supported. The app rejects production hostnames in this non-production list.

```dotenv
RECAPTCHA_NONPROD_SITE_KEY=
RECAPTCHA_NONPROD_SECRET_KEY=
RECAPTCHA_NONPROD_HOSTNAMES=
```

Rebuild the application configuration cache and reload long-running application processes after a deployment environment change. In those environments, the deployment keys and hosts are the effective values. Production reads encrypted database configuration and intersects the stored hosts with the fixed production allowlist. CI uses synthetic, mocked verification independent of Google.

1. Sign in with an approved administrator account. Open Form Security, choose **Enable reCAPTCHA**, review the legacy Custom Forms flag, and leave new scopes off initially. Save and use **Verification test** to complete a fresh checkbox challenge in the configured environment.
2. Enable one public business scope at a time. Confirm the checkbox loads, a legitimate submission produces the expected receipt or feedback, and a missing or expired challenge fails with usable form feedback. Check privacy disclosures and keyboard access. Confirm that an accepted retry of a contact, Careers or Custom Forms submission produces the same outcome without creating duplicate records.
3. Repeat for remaining public scopes, including embedded Custom Forms and Knowledge Center and FAQ feedback. Feedback loads the Google script when the visitor opens the feedback controls.
4. Validate forgot-password and reset using synthetic staff accounts and the local mail test transport on staging. Review the operator recovery procedure before enabling Login or Staff invitations. Apply separate approval for real production verification and activation.

On production, enter the public site key and legacy secret in Form Security. A blank secret field retains the stored value. The app displays only a configured indicator. Use the explicit disable-and-clear control if decommissioning a key. Any Custom Form individually marked to require reCAPTCHA fails closed while the provider is unavailable, even if the master switch is off.

The master switch enables the provider and selected scopes. The **legacy policy for all public Custom Forms** still applies when the provider is enabled. The independent **Custom Forms** switch can also turn on verification for all standalone and embedded Custom Forms. An individual form's requirement takes precedence over both switches. Existing records keep their legacy flag and individual settings. The additive migration leaves every newly selectable scope off.

## Coverage

| Control | Protected submission route | Side effect after verification |
|---|---|---|
| Contact Us | POST `/contact-us` | Accept enquiry, receipt, staff notification and mail admission |
| Service quotations | POST `/services/{slug}` | Accept enquiry and associate the current service |
| Careers applications | POST `/careers/{slug}/apply` | Accept current vacancy application and private documents |
| Custom Forms | POST `/forms/{slug}` | Accept standalone or trusted CMS-embedded form and its private attachments |
| Knowledge Center feedback | POST `/knowledge-center/{slug}/feedback` | Record session-deduplicated article feedback |
| FAQ feedback | POST `/faqs/{slug}/feedback` | Record session-deduplicated FAQ feedback |
| Login | POST `/login` | Run existing staff credential and session checks |
| Forgot password | POST `/forgot-password` | Run Laravel password recovery and mail logic |
| Reset password | POST `/reset-password` | Validate the existing reset token and mutate the password |
| Staff invitations | POST `/staff/invitations/{invitation}` | Validate the existing invitation and activate the authorized staff account |

The route inventory also includes GET discovery and search, assets, pagination, public reading pages, robots and sitemap, signed verification, and private POSTs for email verification, password confirmation, logout and account management. Those retain their existing controls. Public registration stays disabled. Arbitrary ZIP/HTML uploads remain isolated in their sandbox. The app can only protect trusted CMS form markers and its own submission endpoints. Third-party forms retain their provider's controls.

## Verification and outages

The verifier sends only the server secret and one-time response to the fixed HTTPS SiteVerify endpoint. It uses exact host matching, a two-minute freshness window, ten seconds of future-clock tolerance and bounded connection and request timeouts. A timeout or ambiguous result requires a fresh challenge. The app does not retry the same response. The server rejects absent, malformed, expired and failed responses. Each protected auth scope has an extra per-IP verification budget of ten attempts per minute, alongside its existing security controls.

The app performs SiteVerify before write transactions. New business writes recheck the scope and verification configuration under lock, alongside existing eligibility and receipt rules. Login checks the configuration before credential validation and before allowing the resulting session to continue. The ordinary password and session-version guards remain authoritative. An accepted, correctly bound replay returns its existing receipt. Protected replays skip new queue admission and leave any earlier pending delivery eligible for the existing authorized recovery process.

During a provider outage, verify the incident and use the organization's trusted server console. To restore staff access temporarily, the authorized operator runs:

```shell
php artisan recaptcha:recover-auth --reviewed
```

The command clears the four auth scope selections, advances the settings version, and writes an audit event. It preserves the provider credentials, public scope settings, role assignments and legacy Custom Forms enforcement. Staff must still pass their normal credentials, token and session checks. Record the incident and verify restored access. Re-enable scopes individually after service returns and staging verification succeeds. The website has no public recovery switch.

For rotation, create the replacement pair on the authorized project, verify it on staging, then rotate the configuration in a reviewed window. Save both values together so they remain a pair. Keep the previous key until the new configuration and legitimate submission are verified, then retire it in Google. In-flight challenges can expire during rotation. Ask affected visitors to reload for a fresh challenge. Never paste a secret or response token into a ticket, log or screenshot.

## Migration and rollback

The migration adds the nullable `protected_scopes` JSON field to the existing singleton. Apply it before starting the new code. Existing keys, encrypted secret, approved hosts, settings version, permissions, records and historical submissions stay intact. Use the regular production migration command in an approved release window. Never run `migrate:fresh` on an existing database.

A code rollback can leave the additive column in place. Before rolling back, explicitly review and disable the ten new selections while leaving the provider, legacy Custom Forms flag and individual form flags as required. The migration refuses to remove the column while any new scope is selected. If login is blocked, follow the reviewed CLI recovery procedure, sign in normally, and complete the scope review. Redeploy the previous matching code and frontend assets together, then rebuild the route, view and configuration caches. There is no change to secret encryption or old enforcement rules to undo.

Consider Google’s `CreateAssessment` integration separately when its security, compatibility, operational and billing requirements have been reviewed. This release uses SiteVerify. [Create an assessment](https://cloud.google.com/recaptcha/docs/create-assessment-website).
