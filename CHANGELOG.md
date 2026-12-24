# Changelog

All notable changes to the project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and the project adheres to [semantic versioning](https://semver.org/).

## [3.0.0] — 2026-12-24

The admin panel has a new design and runs on Blade templates instead of Vue + Inertia.
Entries marked **Breaking** need changes in an existing installation or integration.

To upgrade: install PHP 8.6, back up the database, then run `composer install`,
`php artisan migrate`, `npm ci` and `npm run build`. Everyone has to sign in again. The
migrations also remove what existed only on `main` between releases ("sign in as", the
forced password change, the job queue page).

### Added

- Account blocking with a reason, the last sign-in time, a self-service profile page
  with password change and active sessions.
- Database backups page (`backups.view`, `backups.create`, `backups.download`,
  `backups.delete`): manual dumps with their own rotation, verification of every dump,
  an optional offsite copy to `BACKUP_DISK`, a warning when the nightly dump failed or is
  missing, and `app:db-restore` with a safety dump taken first.
- "Скачать медиа (ZIP)" on the backups page: `GET /admin/backups/media`
  (`backups.download`) streams every file of the media library, logged as
  `media_exported`. New dependency `maennchen/zipstream-php`.
- Media library: folders, server-side type filter, search and sorting, file details,
  replacing a file in place, cropping with aspect presets, a focal point, alt text,
  skipping duplicate uploads, responsive copies with `srcset`, AVIF uploads and optional
  AVIF output (`MEDIA_IMAGE_FORMAT`), S3-compatible storage (`MEDIA_DISK`), and where a
  file is used. `media:prune-orphans` runs daily.
- Users: status filter, sorting by last sign-in, bulk block/unblock and move to trash,
  permanent deletion, a column picker, recent activity on the user page.
- Activity log: filters by action, object, user and dates, per-record history, readable
  field names and diffs; sign-ins, failed sign-ins (with IP and user agent), sign-outs,
  settings changes and exports are logged.
- Users and activity log export to CSV and XLSX with a column choice
  (`users.export`).
- List filters take several values: values of one filter combine with OR, filters
  combine with AND.
- Dashboard: sign-ins over 24 hours with a 7-day sparkline, media storage size, quick
  actions and the card "Требует внимания".
- Permissions matrix: search and whole-group toggles.
- Admin accent color — nine presets in the settings tab "Оформление".
- Command palette (Ctrl+K) with sections, quick actions and record search.
- Session expiry warning with "stay signed in", a keep-alive ping while the user is
  active, and a dialog when a request hits an expired session.
- Breadcrumbs, a sticky save bar with the unsaved-changes state, and lists that turn into
  labelled cards on phones.
- `resources/views/public.blade.php`, `/robots.txt` and `/sitemap.xml` built from the SEO
  settings; sitemap sources are registered with the `Sitemap::SOURCES` container tag.
  Admin pages send `X-Robots-Tag: noindex`.
- HTML sanitizing (`App\Support\Html\HtmlSanitizer`) with the Blade directives `@html`,
  `@htmlText`, `@htmlWithoutLinks` and `@htmlInline`, and a rich-text field.
- Database, storage and queue checks in `/up`; `/up?full=1` also fails when the database
  queue is stalled.
- Browser tests on Playwright with axe (WCAG 2.1 A/AA in both themes) on a separate
  SQLite file and storage folder: `npm run test:e2e`. CI also checks migrations and
  restoring a dump on MariaDB.
- `docs/frontend.md`, `docs/deploy.md` and `docker/nginx.conf.example`.

### Changed

- **Breaking** — PHP 8.6 and Laravel 13 are required (were PHP 8.4 and Laravel 12); the
  Docker image and CI run on PHP 8.6, the tests on PHPUnit 12. Laravel 13 also checks the
  origin of form requests.
- **Breaking** — the session is stored as JSON and the cache no longer restores PHP objects
  (`cache.serializable_classes`): keep only arrays and scalars in both. Existing sessions
  end after the upgrade.
- **Breaking** — the admin panel was redesigned and migrated from Vue + Inertia to Blade
  templates with plain ES modules in `resources/js/admin` and plain CSS in
  `resources/css/admin`. Custom Vue pages have to be rewritten in Blade (see
  `docs/frontend.md`). The Vite config is `vite.config.js`; the npm script `typecheck` is
  gone.
- **Breaking** — controllers are grouped as `Admin/{Access,Account,Content/Media,System}`,
  sign-in is `Auth\AuthenticatedSessionController`, and services live in
  `app/Services/{Access,Auth,Media,Site,System}`. Code that references the old
  `Admin*Controller` classes has to be updated.
- **Breaking** — the permission matrix route `admin.permissions.sync` was renamed to
  `admin.permissions.toggle`.
- **Breaking** — `QUEUE_CONNECTION=sync` is the default: uploads and manual backups run
  inside the request. The `database` queue still works with your own `queue:work`.
- **Breaking** — the Docker image uses the stock FrankenPHP build and drops
  `pdo_pgsql`, `postgresql-client` and the `redis` extension. The compose stack has no
  `redis` and no `queue` service, uses MariaDB and listens on `127.0.0.1:APP_PORT` only,
  behind a reverse proxy on the host (see `docs/deploy.md`).
- **Breaking** — `config/audit.php` is now `config/activity.php`; the initial admin
  settings moved to `config/rbac.php` (`rbac.initial_admin`).
- **Breaking** — a user or role above the actor answers 403 (policy) instead of a 422
  validation error.
- Dates are stored in UTC; the timezone setting only affects display.
- `app:db-backup` names dumps in UTC, dumps SQLite with `VACUUM INTO` and prefers
  `mariadb-dump` for MySQL/MariaDB.
- The session cookie is `Secure` by default in production (`SESSION_SECURE_COOKIE`).
- Search covers roles, finds media by display name and links users to their page.
- The dashboard shows only the statistics the user may view.
- Missing foreign key indexes are added by a migration.

### Removed

- **Breaking** — `inertiajs/inertia-laravel`, `HandleInertiaRequests`,
  `config/inertia.php`, the Vue components and the TypeScript sources.
- **Breaking** — creating, renaming and deleting permissions from the panel, with the
  `permissions.create` and `permissions.delete` permissions. Permissions are defined in
  code and seeders.
- **Breaking** — the `media:backfill-thumbs` command, the `role`/`role_or_permission`
  middleware aliases and `App\Http\Sorts`.
- The notification bell, the S/M/L interface density switch and the role distribution on
  the dashboard.
- The static `public/robots.txt`, replaced by the generated one.
- Compiled Blade views under `storage/framework/views` are no longer tracked.

### Fixed

- Upload polling could pick up other admins' uploads and miscount files; a failed upload
  job left orphaned files.
- JPEG photos taken in portrait orientation were saved rotated.
- The stored MIME type did not match the file after conversion.
- Restoring a user whose email was taken by another account returned a 500.
- Restoring a soft-deleted record was logged twice; deleting a role was logged before the
  delete ran.
- The users list ran a query per row to check management rights.
- The permissions matrix did not roll back a cell after a 403 or a network error and let
  view-only users click cells.
- Clearing the activity log accepted future dates and left no trace.
- Settings accepted a zero session lifetime and login limit, and could leave stale values
  in the cache.
- Search treated `%` and `_` as wildcards.
- Deleting a user or role lost the list's filters.

### Security

- Updated Laravel to 13.49.0, Guzzle to 8.8.1, the Symfony components to 8.2 and the other
  dependencies, which fixes published advisories; `composer audit` and `npm audit` report
  none.
- A SQLite database in `database/` no longer gets into a locally built Docker image.
- A user with `users.edit` could edit or delete a more privileged account.
- Passwords and remember tokens could land in the activity log diff.
- A role can be changed only by someone who holds every permission it has. Saving a user
  or role without the roles or permissions field no longer clears them.
- The superadmin passes every ability check through `Gate::before` and cannot be locked
  out by missing permission rows.
- Sign-in is limited per email + IP and separately per IP; profile actions that check the
  password are limited to 6 requests per minute.
- An empty `TRUSTED_PROXIES` trusts only `127.0.0.1` and `::1`.
- Ending a session in the profile also revokes "remember me".

## [2.1.2] — 2026-09-24

### Added

- Added four screenshots and feature descriptions to the README, covering user
  lists, shareable user details, role editing, and the permissions matrix in light
  and dark themes (#21).

### Changed

- Updated frontend dependencies, including Inertia Vue 3.7.1, Vue 3.5.42, Vite
  8.3.0, and Laravel Vite Plugin 3.2.0, while preserving the TypeScript setup and
  the pinned `nergous-ui-vue` package (#38).
- Updated Composer dependencies, including Laravel 12.69.2, Inertia Laravel
  3.3.4, Spatie Laravel Permission 8.3.0, and development tooling (#39).
- Updated `actions/setup-node` from v6 to v7 (#41).

## [2.1.1] — 2026-09-23

### Fixed

- Removed unused Mercure and Vulcain modules from the FrankenPHP build. The
  latest Mercure release required Go 1.27 while the builder image supplied Go
  1.26, preventing the production image from building in CI.

## [2.1.0] — 2026-09-23

### Added

- Added shareable detail pages and dedicated create/edit pages for users and roles,
  with permission checks and navigation from their lists.
- Added `app:seed-fresh` for Docker startup: an empty database receives base RBAC
  once and, when `RUN_SEEDS=true`, initial users. Existing application data is left
  untouched on subsequent starts.

### Changed

- Switched the admin UI from the vendored component snapshot to the published
  `nergous-ui-vue` npm package.
- Migrated the frontend entry point, utilities, composables, and Vite config to
  TypeScript; added type checking and formatting checks to CI.
- Updated the user and role management documentation and removed obsolete local
  design-system synchronization notes.

### Removed

- Removed the vendored UI component snapshot from `resources/js/lib`.

## [2.0.0] — 2026-09-15

### Added

- Added media display-name renaming with dedicated authorization, validation,
  audit logging and UI support.
- Added production-grade password validation coverage and Russian validation
  messages for the admin forms.

### Changed

- Synchronized the shared Vue components with the hardened standalone UI package.
- Hardened admin search, audit labels, container startup and CI isolation checks.

### Removed

- Removed the optional Python bot module and its Laravel integration: bot-message
  administration, routes, permissions, migrations, Docker service and documentation.

### Security

- Updated `guzzlehttp/guzzle` to 7.15.5 and `league/commonmark` to 2.10.1,
  including their compatible transitive dependencies.
- Rebuild the official FrankenPHP module set with patched `kin-openapi`,
  `golang.org/x/crypto` and `google.golang.org/grpc` versions until the stable
  upstream image includes them.

## [1.2.2] — 2026-06-30

### Changed

- **Dependencies & toolchain modernized** (batched Dependabot backlog — #22, #23, #24, #25):
  - **Build:** migrated to **Vite 8** (new Rolldown bundler) + `laravel-vite-plugin` 3, with a
    re-sync of the vendored design-system snapshot (now published as `nergous-ui-vue`)
    so its `package.json` `exports` resolve under
    Rolldown's stricter resolution. Frontend: `vue` 3.5.39, `@inertiajs/vue3` 3.5.
  - **PHP:** `spatie/laravel-permission` 7 → **8**; dev tooling `laravel/pint` 1.29.3,
    `laravel/pail` 1.2.7, `laravel/sail` 1.63, `nunomaduro/collision` 8.9.4, `laravel/tinker` 3.
  - **Python bot:** `maxapi` 1.2.1, `aiohttp` 3.14.1, `pytest` 9.1.1.
  - **CI / images:** GitHub Actions majors (checkout 7, upload/download-artifact 7/8,
    setup-buildx 4, build-push 7, cache 6, setup-node 6, setup-python) — also clears the
    Node 20 deprecation warnings; Docker assets base image `node:20-alpine` → `node:26-alpine`.
- **Dependabot** now groups each ecosystem's minor/patch bumps into a single PR (majors stay
  individual) to cut PR noise.

## [1.2.1] — 2026-06-30

### Security

- Bumped `laravel/framework` to `12.62.0` and `symfony/mime` to `7.4.13` to patch two
  HIGH-severity CRLF-injection advisories (GHSA-5vg9-5847-vvmq and CVE-2026-45067)
  flagged by the prod-image vulnerability scan.

## [1.2.0] — 2026-06-30

### Added

- **Media attachments for bot messages.** A bot message can now carry files from the
  media library (photos, PDFs, …) — several at once, capped by `config('bot.max_attachments')`.
  They are picked in a new reusable `MediaPicker` modal (backed by `GET /admin/media/browse`,
  gated by `media.view`) inside the bot-message drawer, stored in the `bot_message_media`
  pivot keyed by the message `code` (independent of the text override — resetting the text
  keeps the attachments), and synced from `media_ids[]`. The Python bot joins them to `media`,
  reads the file from the Laravel public disk (`MEDIA_ROOT`; in Docker the storage volume is
  mounted read-only into the bot container) and uploads it to MAX via the `maxapi` library
  (`utils/messaging.py`). A file missing on disk is skipped, never fatal.

### Changed

- **Codebase internationalized to English.** All code comments (PHPDoc, inline,
  template, and CSS comments) across the PHP backend and the JS/Vue frontend were
  translated from Russian to English, along with the project documentation
  (`README.md`, `CLAUDE.md`, `docs/`, `modules/max-bot/README.md`, and this
  changelog). The application's user-facing UI and the `lang/ru` locale stay in
  Russian — only developer-facing comments and docs changed; no runtime behavior
  was affected.

## [1.1.0] — 2026-06-30

### Added

- **Roles in a drawer.** Creating and editing roles open in a right-hand drawer
  directly on the list page (`/admin/roles`) — just like users — rather than as separate
  pages. The permissions matrix collapses into a single column in the drawer. The
  controller's resource methods `create()`/`edit()` now redirect to `index`.
- **Activity log cleanup.** The "Activity log" page gained a "Clear log" button:
  a modal with a date picker deletes all events earlier than the selected day in a single
  bulk `DELETE`. The action is gated by a dedicated `activity-log.delete` permission and is
  accompanied by a flash message with the number of deleted records
  (`DELETE /admin/activity-log`, `admin.activity-log.clear`).
- **`npm run ds:pull`** — updating the vendored design-system snapshot from the
  canonical repository, now [`Nergous/nergous-ui-vue`](https://github.com/Nergous/nergous-ui-vue).

### Changed

- **⚠️ PHP 8.4 required.** The minimum PHP version was raised from `^8.2` to `^8.4`
  (`composer.json`, `composer.lock`, `README.md`); the CI matrix was reduced to a single
  version — 8.4. Installations on PHP 8.2/8.3 are no longer supported.
- The API documentation (`docs/api/permissions-matrix.md`, `docs/api/routes.snapshot.txt`)
  reflects the `activity-log.delete` permission and the cleanup route; the resource routes
  `roles.create`/`roles.edit`/`roles.show` are marked as stub redirects to
  `index` (the forms live in the drawer).

### Fixed

- **max-bot module**: the MAX API base URL was switched to
  `https://platform-api2.max.ru`; `API_BASE_URL` was added to `.env.example`.

### Removed

- The separate pages `resources/js/admin/pages/Roles/Create.vue` and `Edit.vue`
  (replaced by the drawer).
- Runtime session files are no longer tracked by git — a
  `storage/framework/sessions/.gitignore` was added (mistakenly committed in 1.0.0).

## [1.0.0] — 2026-06-30

The first release of the Laravel admin panel template: an Inertia + Vue 3 SPA, the
design system (now `nergous-ui-vue`), RBAC (spatie/laravel-permission), a media library with
asynchronous processing, an activity log, settings, and an optional bot module.

[3.0.0]: https://github.com/Nergous/laravel-template-admin/compare/v2.1.2...v3.0.0
[2.1.2]: https://github.com/Nergous/laravel-template-admin/compare/v2.1.1...v2.1.2
[2.1.1]: https://github.com/Nergous/laravel-template-admin/compare/v2.1.0...v2.1.1
[2.1.0]: https://github.com/Nergous/laravel-template-admin/compare/v2.0.0...v2.1.0
[2.0.0]: https://github.com/Nergous/laravel-template-admin/compare/v1.2.2...v2.0.0
[1.2.2]: https://github.com/Nergous/laravel-template-admin/compare/v1.2.1...v1.2.2
[1.2.1]: https://github.com/Nergous/laravel-template-admin/compare/v1.2.0...v1.2.1
[1.2.0]: https://github.com/Nergous/laravel-template-admin/compare/v1.1.0...v1.2.0
[1.1.0]: https://github.com/Nergous/laravel-template-admin/compare/v1.0.0...v1.1.0
[1.0.0]: https://github.com/Nergous/laravel-template-admin/releases/tag/v1.0.0
