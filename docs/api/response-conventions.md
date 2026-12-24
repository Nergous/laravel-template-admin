# Response conventions

Shapes and behaviour shared by the whole application, so they do not have to be
re-read from each controller.

## Three response types

| Type | What it is | When |
| ---- | ---------- | ---- |
| **Blade view** | `view('admin.xxx.index', [...])`: a full HTML page | admin GET pages |
| **Redirect** | `redirect()->route(...)` or `back()` with flash messages and/or validation errors | admin mutations (`store`, `update`, `destroy`, bulk actions) |
| **JSON** | `response()->json(...)`, an API Resource or `204` | the XHR endpoints in [json-endpoints.md](json-endpoints.md) |

Views receive models and paginators (some lists, such as the activity log,
receive arrays built by an API Resource) and print them escaped by Blade. JSON
responses are built with API Resources (`app/Http/Resources`, grouped by
section: `Account`, `Media`, `System`) with **snake_case** keys (`creator_name`,
`editor_name`, `max_size_kb`, …). The CSV/XLSX exports and the media ZIP are
streamed downloads.

Mutations redirect; the result is shown as a toast from the session flash on the
next page. After a list action the controller returns to the list the user
started from, with its filters, sorting and page
(`Controller::redirectToList()`). A page number past the end (after deleting the
last rows) redirects to the last page (`Controller::redirectPastLastPage()`).

A record that cannot be deleted because something still references it throws
an `App\Exceptions\ReferenceInUseException` (for media:
`MediaInUseException`); it renders as a redirect back with the `error` flash.

## Layout data

Source: `App\View\Composers\AdminLayoutComposer`, registered in
`AppServiceProvider` for the admin layout, the sign-in page and the error page,
so it is built for admin pages only.

| Variable | Contents | Views |
| -------- | -------- | ----- |
| `appName` | application name from the settings (`general.app_name`), falling back to `config('app.name')` when empty. The settings do not overwrite `config('app.name')` | all three |
| `favicon` | the favicon from the settings, else `/favicon.svg`; also the sidebar brand icon | all three |
| `accent` | accent color preset key (settings → appearance, `App\Enums\AccentPreset`), printed on `<html data-accent>` | all three |
| `navSections` | the sidebar (`App\Support\Navigation`), only the items the user may see, with badges `users`, `roles`, `permissions`, `media` (`App\Services\System\SidebarCounts`, cached for 30 s) | layout |
| `roleNames` | the user's role names | layout |
| `sessionLifetime` | idle session lifetime in minutes (settings → security); `null` for a "remember me" session | layout |

If the settings cannot be read (the database is down), the first three fall back
to the defaults, so the error page still renders. Flash messages (`success`,
`error`, `warning`, `info`) and validation errors are printed by
`<x-admin.ui.flash>`. Views show times in the display time zone
(`App\Services\System\DisplayTime`, settings → general; dates are stored in UTC)
and check permissions with `@can` for conditional rendering only.

## Errors

Every error response passes through `App\Exceptions\ErrorPageResponder`
(hooked up in `bootstrap/app.php`):

- **Admin** (`/admin/*`): with `APP_DEBUG=false`, statuses 403, 404, 429, 500
  and 503 render the `admin.error` view (also in maintenance mode). With
  `APP_DEBUG=true` the framework's own error screen is shown. JSON requests
  (`Accept: application/json`) always get the raw status.
- **Outside `/admin`:** there is no public site, so a non-JSON 404 page request
  redirects to `/admin` (also with `APP_DEBUG=true`).
- **419** on a non-JSON request redirects back with a warning, see below.

## CSRF and 419

A 419 means the CSRF token is stale (the page stayed open past the session, or
the user signed in again in another tab).

- **Plain forms** (`@csrf`): the server redirects back with the flash warning
  "Страница устарела, повторите действие"; the reload brings a fresh token.
- **Script requests** (`request()` in `resources/js/admin/lib/http.js`, and the
  `XMLHttpRequest` uploads in `lib/upload.js`): the token comes from the
  `csrf-token` meta tag. A 401 or 419 opens the "Сессия истекла" dialog with a
  button that reloads the page; the request is not retried.

## Pagination

List pages get a standard Laravel paginator; page links keep the query string,
so filters and sorting survive paging.

Page sizes (the `PaginatesList` trait of the list's filter request,
`app/Http/Requests/Concerns`):

| List | Page size |
| ---- | --------- |
| users, user trash, roles | `?per_page` from 10, 25, 50, 100; default 10 |
| media library | the same options, default 25 (`MediaFilterRequest::defaultPerPage()`) |
| activity log | 30, fixed |
| media picker (`/admin/media/browse`) | 24, fixed |

Values outside the whitelist fall back to the default. The table footer
(`<x-admin.table.pagination>`) offers the page sizes.

Sorting reads `?sort` and `?direction` through the `SortsList` trait of the
list's filter request: each request whitelists its columns in `sortable()`, and
anything else falls back to the default. The view gets `currentSort` and
`currentDirection` for the column headers.

Filters are validated by the same `*FilterRequest`. A multi-value filter is sent
by the filter form as `name[]=…`, and a comma list (`?role=a,b`) is read the
same way (`App\Support\FilterValues`); the values are combined with OR.

## Exports

`GET …/export` routes (users, activity log) take the list filters plus
`format` (`csv` or `xlsx`, CSV by default; any other value is a 422) and
`columns` (comma list of column keys, empty for all). The response is a
streamed `App\Http\Responses\TableDownload` built from an `app/Exports/*`
definition (`App\Support\Export\TableExport`) and written by `CsvWriter` or
`XlsxWriter`. Rows are streamed in chunks, so a large list is never loaded into
memory. The user export is logged (`users_exported`, with the row count).

`GET /admin/backups/media` (`backups.download`) streams every file under
`media/` of the media disk as `media-Y-m-d-His.zip` (stored without
compression, built while it is sent; `App\Services\System\Backup\MediaArchive`)
and logs `media_exported` with the file count. With no files it redirects back
with an `info` flash.

## Infrastructure routes

| Method | URI | What |
| ------ | --- | ---- |
| GET | `/up` | liveness (`App\Listeners\DiagnoseHealth`): the database answers `select 1` and `storage/app` is writable; 200 or 500. Used by the Docker health check; the scheduler container waits for it. A queue backlog does not fail it |
| GET | `/up?full=1` | the same plus the queue: 500 when, with the `database` queue driver, a runnable job has waited more than 15 minutes (`QueueHealth::STALLED_AFTER_MINUTES`). For external monitoring |
| GET | `/` | redirect to `/admin` |
| GET | `/robots.txt` | `Site\RobotsController`, generated from the SEO settings; `Disallow: /` when indexing is off |
| GET | `/sitemap.xml` | `Site\SitemapController`: URLs from the `SitemapSource` classes tagged with `App\Services\Site\Sitemap::SOURCES` (none by default); 404 when indexing or the sitemap is off |

## Media metadata

`PATCH /admin/media/{media}` (`UpdateMediaRequest`, `media.edit`) updates any of:

- `original_name` — display name, required when sent, ≤255, no `/`, `\` or
  control characters;
- `alt` — ≤255, empty clears it;
- `folder` — folder path (≤255, no `\`, control characters, `.` or `..`
  segments), empty takes the file out of any folder;
- `focal_x`, `focal_y` — focal point as fractions 0..1, always sent as a pair;
  `null` resets it to the centre.

The stored file name does not change, so links and thumbnails keep working.
Success redirects back with a flash message; changes go to the activity log.

## Versioning

The `/admin/*` routes are versionless and change together with the views and
scripts in the same commit. If an external API is ever needed, it goes into its own prefix
(for example `/api/v1`) with token authentication, outside the admin session and
CSRF, and with its own documentation.
