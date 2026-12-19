# ALTIORA - Elevating Learning Everywhere
Learn. Track. Succeed.

Install: bash altiora-install.sh myschool
Update an existing project (run inside it): bash ../altiora-install.sh --update
Super admin: php artisan super:create you@example.com YourPassword

## Deploy on Render

Create a Render PostgreSQL database and a Web Service from this repository. Select the Docker runtime and use the root `Dockerfile`.

Set these environment variables in the web service.

- `APP_ENV=production`
- `APP_DEBUG=false`
- `APP_KEY` set to the output of `php artisan key:generate --show`
- `APP_URL` set to the public HTTPS URL
- `DB_CONNECTION=pgsql`
- `DB_URL` set to the database's internal connection URL

Set `RUN_MIGRATIONS=true` to run migrations on container startup. Remove it after the initial deployment if you run migrations separately. The container listens on Render's `PORT` variable.

For queued jobs, run a separate worker using `php artisan queue:work --tries=3` with the same environment and leave `RUN_MIGRATIONS` unset on the worker. Configure persistent storage or object storage for uploaded files that must survive deploys.

## Package upgrades

Run `php artisan migrate --force` after deploying the package upgrade changes. The upgrade request requires the new columns in `company_tickets`.

School admins request a package from Licence & package. A superadmin approves it under Company → Support. The current licence expiry is treated as the next payment date. On that date the new package starts and expiry advances by one month or year according to its billing period. If the licence has already expired or has no expiry, approval takes effect immediately.

Schedule `php artisan platform:apply-upgrades` daily on Render, or run Laravel’s scheduler. School requests also process due upgrades. Approval does not collect payment automatically.

Run `php tests/package-upgrade.php` to check scheduling with an isolated SQLite database.

## Public website and search

The home page, FAQ and feature pages publish canonical URLs, social previews and structured data. The sitemap is available at `/sitemap.xml` and crawler guidance at `/robots.txt`. Account and signed student pages receive a no-index response header.

For deployment, set `APP_URL` to the public HTTPS origin, such as `https://your-domain.example`. Refresh cached configuration with `php artisan config:clear` and rebuild it if your deployment uses configuration caching. Submit the sitemap URL in Google Search Console after verifying the domain.

The FAQ and feature content lives in `config/marketing.php`. The social image can be regenerated with `php scripts/generate-social-card.php` on a machine with GD, FreeType and a supported system font.

## Automation Studio

Administrators can open Automation Studio from the workspace. Teachers can open it inside an assigned class. Suggestions and prepared class drafts are generated locally. Drafts require review and are never sent automatically.

Optional AI drafting uses the OpenAI Responses API. Set `OPENAI_API_KEY` and, optionally, `OPENAI_DRAFT_MODEL` in the server environment. Refresh cached configuration with `php artisan config:clear` if needed. Staff must explicitly select AI drafting and consent before their notes are sent. Remove personal or sensitive information from notes first.

The chatbot card is a coming-soon preview. Run `php tests/automation-studio.php` to check the local and mocked AI flows.
