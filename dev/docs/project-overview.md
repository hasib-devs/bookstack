# BookStack Project Documentation

## 1. Introduction

BookStack is a Laravel-powered knowledge management platform for creating searchable documentation and wiki content. It
organizes content in a three-level hierarchy of shelves, books, chapters, and pages, offers fine-grained role-based access
control, provides WYSIWYG and Markdown editing, supports multi-language interfaces, and integrates with a variety of
authentication providers. This document gives developers an end-to-end overview of the codebase, architecture, workflows,
and operational practices for the repository.

## 2. Technology Stack Overview

- **Backend Framework:** Laravel 12 (PHP 8.2+) with Composer-based dependency management.
- **Database:** MySQL/MariaDB by default with support for PostgreSQL and SQLite; migrations live in `database/migrations`.
- **Caching & Sessions:** Configurable via Laravel drivers (file, database, Redis, etc.).
- **Search & Indexing:** Database-backed search with optional algebraic enhancements via Laravel components.
- **Frontend Tooling:** TypeScript/ES module bundle built with `esbuild`, SCSS compiled with `sass`, asset pipeline managed via
  `npm-run-all` scripts.
- **Auth Integrations:** Laravel Socialite for OAuth (GitLab, Microsoft, etc.), SAML via OneLogin, local auth, two-factor via
  `pragmarx/google2fa`.
- **File Storage:** Flysystem-backed adapters (local, S3, Google Cloud Storage) and Intervention Image for manipulation.
- **PDF/Export:** `dompdf` and `knplabs/knp-snappy` for document exports.
- **Testing:** PHPUnit 11, Laravel testing utilities, Jest for frontend, PHPStan & PHP_CodeSniffer for static analysis.

## 3. Repository Layout

```
app/                 Laravel application code organised by domain (Access, Activity, Api, Entities, Settings, …)
bootstrap/          Laravel bootstrap files and cache configuration
config/             Framework & custom configuration (auth, cache, filesystems, mail, services, etc.)
database/           Eloquent factories, migrations, seeders
public/             Public web root, compiled assets in `dist/`, uploads, entrypoint `index.php`
resources/          Blade templates, SCSS, icons, TypeScript/JS modules
routes/             Web (`web.php`) and API (`api.php`) route definitions
storage/            Application storage (logs, cache, uploads, framework)
tests/              PHP unit & feature tests grouped by domain
lang/               Localisation strings by locale code
vendor/             Composer-managed dependencies
```

Supporting directories include `dev/` for tooling (Dockerfiles, build scripts, licensing automation), `themes/` for
custom themes, and `pre-build/` resources for containerized builds.

## 4. Application Architecture

### 4.1 Request Flow

1. Incoming HTTP requests enter through `public/index.php` and are handled by Laravel's HTTP kernel.
2. Middleware layers (e.g. `app/Http/Middleware/Localization.php`, `app/Http/Middleware/Authenticate.php`) perform
   localization, security, and auth checks.
3. Routes defined in `routes/web.php` and `routes/api.php` delegate to controllers within `app/Http/Controllers` and
   module-specific namespaces (e.g. `app/Access/Controllers`, `app/Entities/Controllers`).
4. Controllers coordinate services (Settings, Permissions, Entities, Uploads), perform validation, and render Blade views or
   return JSON API responses.
5. Views within `resources/views` render HTML, leveraging helper functions from `app/App/helpers.php`, localized strings
   from `lang/`, and configuration values from the `setting()` service wrapper.

### 4.2 Domain Modules

- **Access:** Authentication flows, login services, SAML/OAuth integrations, password resets.
- **Activity:** Tracking of favourites, recently viewed entities, watches; includes `UserEntityWatchOptions` and
  `Activity/Models/View` for analytics.
- **Api:** JSON API controllers, transformers, request validation dedicated to external integrations.
- **Entities:** Domain models (Shelves, Books, Chapters, Pages) and queries such as `QueryRecentlyViewed` and
  `QueryTopFavourites`.
- **Settings:** User and system settings management via `SettingService`, feature toggles, UI preferences.
- **Uploads:** Handling of attachments and images through `ImageService`, storage drivers, and thumbnails.
- **Users:** Account management, profile settings, role management, search (`UserSearchController`).
- **Translation:** Locale management, language detection, translation helpers for the multi-lingual UI.

### 4.3 Helpers & Providers

- Global helpers (`app/App/helpers.php`) expose functions like `user()`, `userCan()`, `setting()`.
- Service providers in `app/App/Providers` register bindings, authentication policies, route model bindings, and macros.

## 5. Authentication & Authorization

- **Local Auth:** Standard email/password login managed by `Access\LoginService` and `app/Http/Controllers/Auth`.
- **OAuth:** Socialite drivers configured via `.env` (`services.php`) enabling external providers (GitLab, Microsoft, etc.).
- **SAML:** `Access\Controllers\Saml2Controller` integrates with OneLogin PHP-SAML, requiring metadata configuration.
- **Session Guard:** Laravel session guard is primary; API requests use token-based guards in `app/Http/Middleware/ApiAuthenticate.php`.
- **Permissions:** Role-based policies via `app/App/Providers/AuthServiceProvider.php`. Helpers `userCan()` and
  `userCanOnAny()` route to `PermissionApplicator` for entity-level enforcement.
- **Two-Factor Auth:** Managed through Google2FA library with backup codes stored in user settings.

## 6. Settings & Configuration

- **Global Settings:** Stored via `SettingService` with keys defined in `config/setting-defaults.php` and accessible via helper
  `setting('app-name')`.
- **User Preferences:** `SettingService::getForCurrentUser()` retrieves per-user options (theme, shortcuts, notification
  preferences). Keys typically prefixed with `user:<id>:` in storage.
- **Environment Variables:** `.env.example` provides defaults; critical entries include DB credentials, cache driver, mail
  transport, auth provider secrets.
- **Feature Flags:** `resources/views/settings/categories/features.blade.php` exposes toggle UI backed by settings keys.

## 7. Localization & Theming

- **Language Files:** Located in `lang/<locale>/*.php`, grouped by domain (auth, common, entities, settings, etc.).
- **Locale Detection:** `Localization` middleware uses `LocaleManager` to choose locale based on user preference, request
  headers, or defaults. The current locale influences Blade templates and Carbon date formatting.
- **Theming:** Users can supply overrides in `themes/<theme-name>/`. `theme_path()` resolves active theme assets.

## 8. Frontend Architecture

- **Script Organisation:** ES modules live in `resources/js` with controllers, components, and utilities aligned to Blade
  templates. Type definitions are stored in `resources/ts`.
- **Styles:** SCSS partials in `resources/sass` compile into `public/dist/styles.css`. Design system adheres to BookStack's
  utility classes.
- **Build Process:** `npm run build:js:dev` (`dev/build/esbuild.js`) transpiles JS/TS; `npm run build:css:dev` compiles SCSS.
  Production builds (`npm run production`) minify assets. Live reload supported via `npm run dev`.
- **Icons:** SVG icons under `resources/icons` referenced via Blade `@icon` directive.
- **Client Features:** Includes CodeMirror-based editors, drag-and-drop reordering, dynamic forms, and AJAX interactions.

## 9. Data & Storage

- **Database Schema:** Migrations in `database/migrations` define tables for entities, permissions, activity, settings, etc.
- **Factories & Seeders:** Located in `database/factories` and `database/seeders`, providing demo content and testing data.
- **Uploads:** Files stored under `storage/uploads` or cloud providers; `ImageService` handles resizing and caching.
- **Cache:** Configurable caching backends. Local dev defaults to filesystem caches in `storage/framework/cache`.
- **Backups:** `storage/backups` keeps user-triggered backups; scheduling handled via Laravel commands.

## 10. API Surface

- **REST API:** Defined in `routes/api.php`, controllers within `app/Api`. Provides JSON endpoints for entity management,
  search, and user actions. Authentication via API tokens or OAuth.
- **System CLI:** `bookstack-system-cli` Phar provides automation entrypoints for server environments.
- **Webhook/Events:** Activity recorded in `Activity/Models/View`; watchers notified via `UserEntityWatchOptions` utilities.

## 11. Development Environment Setup

### 11.1 Prerequisites

- PHP 8.2 with extensions: curl, dom, fileinfo, gd, json, mbstring, xml, zip.
- Composer 2.6+
- Node.js 22 (see `dev/docker/entrypoint.node.sh` and `package.json`)
- npm 10+
- Database server (MySQL 8.x recommended for dev, though PostgreSQL or SQLite supported).

### 11.2 Initial Setup

```bash
cp .env.example .env
composer install
php artisan key:generate
npm install
npm run build
php artisan migrate --seed
php artisan serve # or use Docker compose below
```

Environment variables such as `APP_URL`, `DB_*`, `CACHE_DRIVER`, `QUEUE_CONNECTION`, `MAIL_MAILER`, and auth provider
credentials must be configured in `.env`.

### 11.3 Docker-Based Workflow

`docker-compose.yml` provides a dev stack with services:

- `db`: MySQL 8.4 with persistent volume `db`.
- `app`: PHP-FPM container building from `dev/docker/Dockerfile`, exposing port 8080, running migrations via entrypoint.
- `node`: Node 22 Alpine container for running asset builds and watchers.

Launch with:

```bash
docker compose up --build
```

### 11.4 File Permissions

Ensure writable directories: `storage/`, `bootstrap/cache/`, `public/uploads/`. On macOS/Linux:

```bash
php artisan storage:link
npm run permissions
```

## 12. Running & Deploying

- **Local:** `php artisan serve` for HTTP; queue workers via `php artisan queue:work` if using async jobs.
- **Production:** Use a web server (nginx/Apache) pointing to `public/`. Run `php artisan config:cache`, `route:cache`,
  `view:cache` for optimized boot. Build production assets with `npm run production`.
- **Migrations:** Deployments should execute `php artisan migrate --force` and relevant seeders.
- **Scheduling:** Configure cron to execute `php artisan schedule:run` every minute for scheduled tasks (backups, cleanups).
- **Backups & Assets:** Utilize `php artisan bookstack:backup` and offload uploads via S3 or GCS drivers if required.

## 13. Testing & Quality

- **Feature/Unit Tests:** `phpunit` configuration in `phpunit.xml`; run via `composer test`. Laravel base class `tests/TestCase.php`
  seeds testing DB (see `tests/CreatesApplication.php`).
- **Integration Suites:** Domain-specific tests under `tests/Activity`, `tests/Entity`, `tests/User`, etc.
- **Frontend Tests:** `npm test` runs Jest suites using jsdom environment.
- **Static Analysis:** `composer check-static` invokes PHPStan; `npm run ts:lint` ensures TypeScript correctness.
- **Code Style:** `composer lint` (PHP_CodeSniffer), `composer format` for automatic fixes, `npm run lint` for JS/TS.
- **Continuous Integration:** `pre-build/gc_build.yaml` (Google Cloud Build) documents pipeline steps for container-based deploys.

## 14. Logging, Monitoring & Troubleshooting

- **Logs:** Located in `storage/logs/laravel.log`. Configure log channel via `.env` (`LOG_CHANNEL`).
- **Debugging:** Enable Clockwork via `.env` (`APP_DEBUG=true`) and install browser extension to inspect requests. Xdebug config
  provided via `dev/docker/php/conf.d/xdebug.ini` for container environments.
- **Queue Failures:** `storage/framework/cache/data` stores failed jobs; monitor via `php artisan queue:failed`.
- **Common Issues:**
  - Permission errors: ensure writable storage paths.
  - Missing assets: run `npm run build` or `npm run production`.
  - Locale errors: verify language files exist and `LocaleManager` configuration matches `.env` (`APP_LOCALE`).

## 15. Key Artisan Commands

- `php artisan migrate`, `db:seed`, `migrate:refresh`
- `php artisan bookstack:create-admin` – bootstrap admin user.
- `php artisan bookstack:regenerate-search` – rebuilds search indexes.
- `php artisan bookstack:clear-cache` – clears application caches.
- `php artisan schedule:run`, `queue:work`, `queue:failed`

Refer to `app/Console/Commands` for complete command list and usage instructions.

## 16. Extensibility & Customisation

- **Theme Overrides:** Place Blade, asset, or translation overrides under `themes/<name>/`. Enable via `.env` (`APP_THEME`).
- **Custom Scripts:** Include additional JS/CSS by leveraging `layouts/parts/custom-head.blade.php` and
  `layouts/parts/custom-styles.blade.php` partials.
- **API Integrations:** Build against the JSON API endpoints; use personal access tokens for authentication.
- **Webhooks:** Extend activity events by listening to Laravel events on entities (created, updated, deleted).

## 17. Security Considerations

- Enforce HTTPS (`APP_URL` with https, behind proxy configure `TRUSTED_PROXIES`).
- Verify OAuth/SAML callback URLs and certificate validity.
- Regularly rotate application keys (`APP_KEY`) and database credentials.
- Keep dependencies updated via `composer update` and `npm update`; review `dev/checksums` for integrity checks.

## 18. Release Management

- Maintain semantic versioning using the `version` file at repository root.
- Tag releases in Git, bundle production assets (`npm run production`), cache configs, and produce release notes summarising
  major changes.
- Use `dev/licensing` scripts (`composer build-licenses`) to regenerate OSS license summaries when dependencies change.

## 19. Additional Resources

- **Project Website:** https://www.bookstackapp.com/
- **Documentation:** https://www.bookstackapp.com/docs/
- **Community Support:** GitHub Discussions & Discord listed on the project site.
- **Issue Tracker:** GitHub repository issues for bug reports and feature requests.

---

This document should equip contributors and operators with the knowledge needed to build, run, extend, and maintain the
BookStack application contained in this repository. Keep it updated as architecture, tooling, or operational practices evolve.
