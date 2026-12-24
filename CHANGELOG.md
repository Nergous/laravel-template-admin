# Changelog

All notable changes to the project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and the project adheres to [semantic versioning](https://semver.org/).

## [Unreleased]

The admin was restructured (architecture, fixes and feature removals). These entries come
first in each section and are marked **Breaking** where an existing installation or
integration has to change. Earlier entries of this section describe intermediate states;
where they conflict (the bell, "sign in as", the forced password change, backup
encryption, the Inertia/Vue frontend, the job queue page), the first entries win.

### Added

- "Скачать медиа (ZIP)" on the backups page: `GET /admin/backups/media`
  (`backups.download`) streams every file of the media library — originals,
  thumbnails and size variants — without compression, logged as `media_exported`.
  New dependency `maennchen/zipstream-php` (needs `ext-zlib`, `ext-mbstring` and
  64-bit PHP).
- Blade components of the admin (`resources/views/components/admin`), the sidebar
  definition in `App\Support\Navigation` and the layout data in
  `AdminLayoutComposer`.
- record-level authorization through policies (`UserPolicy`, `RolePolicy`)
  applied with `can:` route middleware; a record above the actor answers 403.
- permanent deletion of users — the "Удалить навсегда" checkbox in
  `TrashConfirmDialog` sends `force=1` to `DELETE /admin/users/{user}` and
  `DELETE /admin/users/bulk`.
- admin accent color — settings tab "Оформление" (`appearance.accent`), nine
  presets (`AccentPreset`, `AccentColor`, `AccentPicker`, `accents.css`), applied as
  `<html data-accent>` and the shared `accent` prop.
- `MediaPicker` can upload files; `GET /admin/media/browse` returns the upload
  limits in `upload` (`extensions`, `max_size_kb`, `max_files`) or `null` without
  `media.upload`.
- dashboard card "Требует внимания" (`DashboardAttention`): failed jobs, a
  stalled queue, a missing backup or one older than 48 hours.
- failed and successful sign-ins log the IP, the user agent and the reason of a
  failure; auth messages live in `lang/ru/auth.php`.
- `can_delete` on roles (deleting a role requires holding all its permissions)
  and `can_manage` on users in the API Resources.
- API Resources (`app/Http/Resources/{Access,Account,Media,System}`), filter
  FormRequests (`*FilterRequest` with the `SortsList`, `PaginatesList` and
  `ChoosesExport` traits), `SelectionRequest` (at most 500 ids) with
  `App\Support\Selection` (bulk actions in one transaction, chunked by id).
- string enums with `Concerns\HasLabel` (labels in `lang/ru/enums.php`); the
  `ActivityOccurred` event → `WriteActivityLog` listener → `ActivityRecorder` with an
  explicit actor; request-scoped services (`#[Scoped]`) and `#[Config]`/`#[Auth]`
  injection; model concerns `HasSearch` (with `$searchable`), `LogsActivity`,
  `TracksAuthor`; `MediaObserver`/`MediaTextObserver`; `DiagnoseHealth` for `/up`;
  the `ApplyRuntimeSettings` middleware; `ErrorPageResponder`;
  `ReferenceInUseException`.
- HTML sanitizing (`App\Support\Html\HtmlSanitizer`, `SafeUrl`, `SafeStyle`)
  with the Blade directives `@html`, `@htmlText`, `@htmlWithoutLinks`, `@htmlInline`,
  and the `HtmlEditor` rich-text field with a highlighted raw HTML mode.
- sitemap sources (`SitemapSource`, `SitemapEntry`, `SitemapChangeFrequency`)
  registered with the `Sitemap::SOURCES` container tag; none by default.
- `PermissionMigration::rename()`; the brand icon (favicon) and an
  "Открыть сайт" link in the sidebar; `NDatePicker` in the activity log.
- migrations `2026_10_06_000002`, `…000003`, `…000006` and `…000007` that drop
  `permissions.is_system`, `users.must_change_password`, impersonation and the
  notification columns.

- Account blocking, a forced password change on next login and the last-login time for
  users; a self-service profile page with password change and active sessions.
- Activity log filters (action, object type, user, dates), CSV export, links to the
  affected records, and login/failed-login entries.
- Unread notifications in the bell with "mark as read".
- Media library: server-side type filter, search, sorting and page size, file details,
  copying the link and replacing a file in place.
- Permissions matrix: search, whole-row and whole-group toggles, renaming, and
  system permissions that cannot be renamed or deleted.
- Database backups page (`backups.view`, `backups.create`).
- `resources/views/public.blade.php` with meta tags built from the SEO settings.
- `media:prune-orphans` (daily) and database/storage/queue checks in `/up`.
- "Sign in as": a superadmin can work under another account; the log records the
  impersonator.
- Job queue page (`queue.view`, `queue.manage`): pending jobs and failed jobs with
  retry/delete.
- Backups: deletion (`backups.delete`), separate rotation of manual dumps, optional
  libsodium encryption (`app:backup-key`, `app:db-backup-decrypt`) and an offsite copy
  to `BACKUP_DISK`.
- Media: `MEDIA_DISK` (S3-compatible storage), alt text, folders with bulk moving,
  stored width/height, upload checks before sending, failed-upload reports, per-type
  counts, and a warning before deleting a file used in the settings.
- Users: status and "must change password" filters, sorting by last login, bulk
  block/unblock, CSV export, recent activity on the user page, copying a generated password.
- Activity log: per-record history, date presets, readable field names; logouts, ended
  sessions, settings changes and user exports are logged.
- Dashboard: blocked users, sign-ins over 24 hours with a 7-day sparkline, media storage
  size, and queue/backup health.
- The bell counter refreshes in the background; the collapsed sidebar is remembered.
- Bell: category filter chips, per-user muted categories, and repeated failed sign-ins for
  one email grouped into a single item.
- Session expiry warning with "stay signed in", a keep-alive ping while the user is
  active, and a login redirect with a toast when a request hits an expired session.
- Media: cropping with aspect presets, a focal point, skipping duplicate uploads by
  content hash, a "used / unused" filter, folder counts, renaming and clearing folders,
  dragging files onto a folder, responsive copies with `srcset` and optional AVIF output
  (`MEDIA_IMAGE_FORMAT`).
- Users: a block reason, a column picker, and "back to list" links that keep filters.
- Activity log: an impersonator filter and diff highlighting for long values and lists.
- `/robots.txt` and `/sitemap.xml` built from the SEO settings, with an
  `App\Support\Sitemap` registry for project URLs; `X-Robots-Tag: noindex` on the admin panel.
- Backups: queued manual dumps with a pending state and the last failure on the page,
  verification of every dump, and `app:db-restore` with a safety dump taken first.
- Permissions `users.export`, `users.impersonate` and `backups.download`; a migration
  grants them to the roles that already had those abilities.
- Multi-value list filters for users and the activity log: values inside one filter
  combine with OR, different filters combine with AND (`?status[]=active&status[]=blocked`).
- Users and activity log export to Excel (XLSX) besides CSV, with a column choice
  (`App\Support\TableExport`, `App\Support\XlsxWriter`).
- `App\Support\MediaReferenceRegistry`: one place that lists the settings keys, foreign
  keys and text fields that point at media. `MediaUsageIndex` caches the lookup, and
  `MediaReferenceUpdater` rewrites the references when a file is replaced or cropped.
- Media folders are stored in `media_folders`, so an empty folder survives; folders
  are created with `POST /admin/media/folders` and report file counts and sizes.
- Dashboard: a link to images without alt text.
- Backups page warns when the nightly dump failed or is missing.
- `/up?full=1` additionally fails when the database queue is stalled.
- `MediaFactory`, `docs/deploy.md`, `docker/nginx.conf.example` and `npm run test:js`
  (Node test runner for `resources/js/lib`).
- CI checks migrations on MariaDB (rollback, re-run, restoring a dump over the new
  schema) and runs the JS tests.
- Browser tests on Playwright with axe (WCAG 2.1 A/AA in both themes):
  `npm run test:e2e` runs them against a separate SQLite file and refuses to start
  on any other database.
- List filters take several values: values of one filter combine with OR, filters
  combine with AND; each value shows as its own removable chip.
- Dashboard quick actions ("Создать пользователя", "Загрузить файлы"); statistic
  cards link to their lists, and the media card opens images without alt text.
- Breadcrumbs on record pages, a sticky save bar with the unsaved-changes state,
  tooltips for icon-only buttons and an XLSX/CSV export menu.
- `docs/frontend.md` describes the admin frontend.

### Changed

- **Breaking** — the admin panel has a new design and was migrated from Vue + Inertia
  to Blade templates with plain ES modules in `resources/js/admin` driven by
  `data-*` attributes and plain CSS in `resources/css/admin`. Custom Vue pages have
  to be rewritten in Blade (see `docs/frontend.md`). The Vite config is `vite.config.js`; the npm
  scripts `typecheck` and `test:js` are gone. Run `composer install`, `npm ci` and
  `npm run build` when upgrading.
- forms submit normally and redirect back; the permission matrix toggle routes
  answer `{ "message": … }` to JSON requests. Scripts send `X-CSRF-TOKEN` from the
  page's `<meta>` tag, and a 401 or 419 opens the "Сессия истекла" dialog instead
  of refreshing the token and retrying.
- controllers are grouped as `Admin/{Access,Account,Content/Media,System}`
  (plus the invokable `DashboardController` and `SearchController`), sign-in is
  `Auth\AuthenticatedSessionController`, FormRequests and services follow the same
  sections (`app/Services/{Access,Auth,Media,Site,System}`), robots/sitemap are
  `Site\RobotsController` and `Site\SitemapController`. **Breaking** for code that
  references the old `Admin*Controller`, `App\Support\RbacGuard`, `App\Support\Sitemap`
  or `App\Support\MediaReferenceRegistry` classes (now under `App\Services\…`).
- **Breaking** — the permission matrix routes were renamed:
  `admin.permissions.sync` → `admin.permissions.toggle` and
  `admin.permissions.sync-many` → `admin.permissions.toggle-many` (same URIs). A toggle
  that changes nothing is not logged; changes are logged as `permissions_granted` /
  `permissions_revoked`.
- **Breaking** — JSON and Inertia record payloads come from API Resources with
  snake_case keys: activity log entries, `creator_name`/`editor_name` (media details
  formerly `uploaded_by`/`updated_by`), `user.can_manage`, `role.can_delete`, upload rules
  `max_size_kb`/`max_files`. Media is exposed only through Resources.
- **Breaking** — `QUEUE_CONNECTION=sync` is the default: uploads and manual backups
  run inside the request. The `database` queue still works with your own
  `queue:work`.
- **Breaking** — the Docker image uses the stock FrankenPHP build (no xcaddy
  stage) and drops `pdo_pgsql`, `postgresql-client` and the `redis` extension; the
  compose stacks have no `redis` and no `queue` service (production: `app`, `scheduler`,
  `db`). The scheduler service uses `pull_policy: never` and has its healthcheck disabled.
- **Breaking** — `config/audit.php` is now `config/activity.php`; the initial
  admin settings moved to `config/rbac.php` (`rbac.initial_admin`).
- **Breaking** — a user or role above the actor now answers **403** (policy)
  instead of a 422 validation error on the `user`/`role` key.
- list filters are validated by FormRequests; an unknown export `format` is a
  validation error; XLSX exports are streamed.
- the superadmin `Gate::before` is registered in `AppServiceProvider`.
- the application name comes from the settings in `HandleInertiaRequests` and
  `admin.blade.php`; `config('app.name')` is no longer overwritten.
- the session cookie is `Secure` by default in production
  (`SESSION_SECURE_COOKIE`); the CSP allows `https:` images and adds `frame-src`.
- "remember me" survives a password change on the current device; activity log
  links to records respect the viewer's permissions.
- nergous-ui-vue 1.2.0; dates in forms convert through
  `toZonedInput`/`fromZonedInput`.
- the queue `retry_after` default follows the longest job (`DB_QUEUE_RETRY_AFTER`).
- The frontend moved to nergous-ui-vue 1.1.0: the toolbar, filters, chips, column
  picker, confirmation dialog, save bar, breadcrumbs, popovers, tooltips, hotkeys
  and Enter-to-submit come from the library, and its Russian locale replaces the
  labels each page used to pass.
- `AdminLayout` is a persistent Inertia layout: the sidebar, toasts, session timer
  and notification polling survive page changes. Pages set their header and
  breadcrumbs with `usePageHeader()`; sidebar items live in `layouts/partials/nav.ts`.
- Lists turn into labelled cards on phones (`NDataTable stacked`); "select all
  matching" is offered by the table itself.
- Date and number formatting is built on the library's `createFormat`.
- Contrast fixes found by axe on the permissions and backups pages and in warning
  alerts.
- Changing the email in the profile asks for the current password.
- `app:db-backup` names dumps in UTC and dumps SQLite with `VACUUM INTO`.
- Tests never write to `storage/logs` and ignore `MEDIA_DISK`/`BACKUP_DISK` from `.env`.
- Dates are stored in UTC; the timezone setting now only affects display.
- Search covers roles, finds media by display name and links users to their page.
- The dashboard shows only the statistics the user may view.
- "Sign in as" requires `users.impersonate` and the right to manage the target account
  instead of being superadmin-only.
- Queue `retry_after` defaults to 330 s and the upload job timeout is 300 s, so a long
  upload is not picked up by a second worker.
- MySQL dumps prefer `mariadb-dump`; PostgreSQL dumps use `--clean --if-exists`. The
  Docker image includes the MariaDB and PostgreSQL clients.
- The dashboard counts sign-ins with one aggregate query instead of loading every row.
- The static `public/robots.txt` was removed in favor of the generated one.
- Manual backups run as a queued `CreateBackup` job limited by `BACKUP_TIMEOUT`;
  queue `retry_after` accounts for it.
- `app:db-restore` puts the application into maintenance mode itself and clears the
  cache and permission cache afterwards.
- `HandleInertiaRequests` runs only on the `/admin` group; a signed-in user opening a
  guest page is sent to the dashboard.
- Bulk actions take a flat `{ all, ...filters }` payload; moving files takes `target`.
- Replacing a media file accepts only a file of the same type; replacing and cropping
  rewrite references in one transaction and delete old files after it commits.
- Uploads accept AVIF; upload progress is polled by batch id and reports processed
  files, errors and skipped duplicates.
- Notification endpoints moved to `NotificationController`.
- The container listens on `127.0.0.1:APP_PORT` only, behind a host nginx; the
  entrypoint creates the `storage` directories and sets their owner. `compose.dev.yaml`
  uses MariaDB.
- Missing foreign key indexes are added by a migration.

### Removed

- **Breaking** — the job queue section: the `/admin/queue*` routes, the
  `queue.view` and `queue.manage` permissions (deleted by a migration),
  `QueueController` and the failed-jobs and stalled-queue items of "Требует
  внимания". Queued jobs and `QUEUE_CONNECTION` are unaffected: use
  `php artisan queue:failed` / `queue:retry` for failed jobs; `/up?full=1` still
  reports a stalled `database` queue (`App\Services\System\QueueHealth`).
- **Breaking** — `inertiajs/inertia-laravel`, `HandleInertiaRequests`,
  `config/inertia.php`, the Vue components, the TypeScript sources and the
  `tests/js` unit tests.
- **Breaking** — "sign in as" (impersonation): the routes, the
  `users.impersonate` permission, the impersonator columns of the activity log and the
  log entries of entering and leaving the mode (deleted by a migration).
- **Breaking** — the forced password change on next login
  (`users.must_change_password`, the `RequirePasswordChange` middleware, the users list
  filter).
- **Breaking** — the notification bell: `NotificationController`, the
  `/admin/notifications/*` routes and the users' notification columns. The activity log
  stays.
- **Breaking** — the `permissions.is_system` column (`roles.is_system` stays).
- **Breaking** — backup encryption: `BackupCipher`, `app:backup-key`,
  `app:db-backup-decrypt`, `BACKUP_ENCRYPTION_KEY` and `*.enc` dumps. Decrypt existing
  encrypted dumps before upgrading.
- **Breaking** — the `media:backfill-thumbs` command, the queue worker service and
  Redis, the `role`/`role_or_permission` middleware aliases, `App\Http\Sorts` and
  `App\Http\Pagination` (replaced by the filter request traits).
- the S/M/L interface density switch (the medium density only).
- the dashboard roles, permissions, role distribution and system cards.
- compiled Blade views under `storage/framework/views` are no longer tracked.
- Creating, renaming and deleting permissions from the panel: the routes, the
  `PermissionRequest` and the `permissions.create`/`permissions.delete` permissions
  are gone; permissions are defined in code and seeders.
- The local `ConfirmModal`, `useConfirm` and `useHotkeys`, replaced by nergous-ui-vue.

### Fixed

- the stored MIME type matches the file after WebP/AVIF conversion.
- `MediaStorage::copy()` throws when the source cannot be read or the target
  cannot be written instead of returning a path to a missing file.
- CSV export writes quotes per RFC 4180 (no backslash escape character), so a
  value ending in `\` no longer breaks the row.
- an unknown export format no longer falls back silently to CSV.
- Media upload, file replacement and marking notifications as read sent no CSRF token
  after the token rotated (419 errors); `csrfHeaders()` now reads the `XSRF-TOKEN` cookie.
- Restoring a soft-deleted record was logged twice.
- Deleting a role or permission was logged before the delete ran.
- The users list ran a query per row to check management rights.
- The activity log export ran a query per row.
- A superadmin impersonating a user with a forced password change was locked into the profile.
- JPEG photos taken in portrait orientation were saved rotated.
- A user with `users.edit` could edit, block or delete a more privileged account.
- Passwords and remember tokens could land in the activity log diff.
- Restoring a user whose email was taken by another account returned a 500.
- Upload polling could pick up other admins' uploads and miscount files outside the
  current page; a failed upload job left orphaned files.
- The permissions matrix did not roll back a cell after a 403 or a network error and
  let view-only users click cells.
- Clearing the activity log accepted future dates and left no trace.
- Settings accepted a zero session lifetime and login limit.
- Search treated `%` and `_` as wildcards.
- `media:prune-orphans` deleted the responsive copies of images.
- `media:backfill-thumbs` treated responsive copies as originals and skipped AVIF files.
- `Setting::set()` and `setMany()` left stale values in the cache.
- The focal point could be saved with only one coordinate.
- An expired CSRF token or session made JSON actions fail silently.
- Deleting a user or role lost the list's filters, and deleting the last rows of the last
  page left an empty page.
- `media:prune-orphans` deleted temp files of upload jobs still waiting in the queue.
- An expired CSRF token on an Inertia request returns to the page with a warning;
  `apiFetch` refreshes the token and retries once.

### Security

- The superadmin passes every ability check through `Gate::before` and cannot be
  locked out by missing permission rows; the superadmin role's permissions cannot be
  changed from the role form.
- A role, including through the permissions matrix, can be changed only by someone who
  holds every permission it has. Saving a user or role without the roles or permissions
  field no longer clears them.
- Sign-in is limited per email + IP and separately per IP; profile actions that check
  the password are limited to 6 requests per minute.
- An empty `TRUSTED_PROXIES` trusts only `127.0.0.1` and `::1`; `X-Forwarded-For` is
  honored only behind a configured proxy.
- Ending a session in the profile also revokes "remember me"; ending other sessions
  keeps the current device signed in.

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

[2.1.2]: https://github.com/Nergous/laravel-template-admin/compare/v2.1.1...v2.1.2
[2.1.1]: https://github.com/Nergous/laravel-template-admin/compare/v2.1.0...v2.1.1
[2.1.0]: https://github.com/Nergous/laravel-template-admin/compare/v2.0.0...v2.1.0
[2.0.0]: https://github.com/Nergous/laravel-template-admin/compare/v1.2.2...v2.0.0
[1.2.2]: https://github.com/Nergous/laravel-template-admin/compare/v1.2.1...v1.2.2
[1.2.1]: https://github.com/Nergous/laravel-template-admin/compare/v1.2.0...v1.2.1
[1.2.0]: https://github.com/Nergous/laravel-template-admin/compare/v1.1.0...v1.2.0
[1.1.0]: https://github.com/Nergous/laravel-template-admin/compare/v1.0.0...v1.1.0
[1.0.0]: https://github.com/Nergous/laravel-template-admin/releases/tag/v1.0.0
