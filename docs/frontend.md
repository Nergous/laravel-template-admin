# Admin frontend

The admin panel is server-rendered: controllers return Blade views, navigation
is ordinary page loads and changes are ordinary form submits followed by a
redirect with a flash message. JavaScript only adds behaviour on top of that
markup. There is no SPA framework, no TypeScript and no CSS preprocessor: plain
ES modules in `resources/js/admin`, plain CSS in `resources/css/admin`, bundled
by Vite (`vite.config.js`). The npm runtime dependencies are `feather-icons`
(icons), `quill` 2 (rich text) and `cropperjs` 1 (image cropping); nothing is
loaded from a CDN. The JSON endpoints the scripts call are described in
[api/json-endpoints.md](api/json-endpoints.md).

## Layout of the code

```
resources/
├── css/admin/
│   ├── admin.css            # the entry: imports everything below
│   ├── tokens/              # variables, dark theme, accent presets, reset, typography
│   ├── utilities/  layouts/  components/  pages/
├── js/admin/
│   ├── admin.js             # entry of the panel pages
│   ├── auth.js              # entry of the sign-in page (icons, password toggle)
│   ├── lib/                 # http, upload, toast, icons, dom, format
│   ├── modules/             # behaviour common to all pages, bound by data-* attributes
│   ├── widgets/             # editor, media field, media picker
│   └── pages/               # media, permissions, settings, backups
└── views/
    ├── admin/               # layouts/ (app, head, sidebar), auth/, one folder per section, error
    ├── components/admin/    # Blade components: activity/, filters/, forms/, table/, ui/
    └── vendor/pagination/   # page links
```

`vite.config.js` has three entries: `resources/css/admin/admin.css`,
`resources/js/admin/admin.js` and `resources/js/admin/auth.js`. `admin.js`
imports the common modules on every page and loads a widget or page script
(`import()`) only when its markup is present:

| Selector                   | Script                   |
| -------------------------- | ------------------------ |
| `[data-editor]`            | `widgets/editor.js`      |
| `[data-media-field]`       | `widgets/media-field.js` |
| `[data-media-library]`     | `pages/media.js`         |
| `[data-permission-matrix]` | `pages/permissions.js`   |
| `[data-settings]`          | `pages/settings.js`      |
| `[data-backups]`           | `pages/backups.js`       |

## Pages and layout

A page extends the layout and fills the title and the content; dialogs go to the
`modals` stack, printed at the end of `<body>`:

```blade
@extends('admin.layouts.app')

@section('title', 'Пользователи')

@section('content')
    <x-admin.ui.page-header title="Пользователи" />
@endsection

@push('modals')
    <x-admin.ui.modal id="block-modal" title="Заблокировать">…</x-admin.ui.modal>
@endpush
```

`admin.layouts.app` prints the sidebar, the flash messages and the `<meta>` tags
the scripts read: `csrf-token`, `search-url`, `session-ping-url`,
`session-lifetime` (minutes; absent with "remember me"), `media-browse-url` (with
`media.view`), `media-upload-url` (with `media.upload`), `media-poll-url`
(with `media.upload` or `media.edit`) and `search-commands` (the sections and
quick actions of the command palette).

`App\View\Composers\AdminLayoutComposer` gives the layout, the sign-in page and
the error page the application name, the favicon and the accent color, and gives
the layout the sidebar, the user's role names and the session lifetime. The
sidebar is defined in `App\Support\Navigation::SECTIONS` (route, `active`
pattern, label, feather icon, permission); items without access are left out.
Count badges come from `App\Services\System\SidebarCounts`. The quick actions
of the palette (`Ctrl/Cmd+K`) are `Navigation::ACTIONS`; it lists them with the
sections and adds the records found by `GET /admin/search`.

### Blade components

| Component                                    | What it is                                                              |
| -------------------------------------------- | ----------------------------------------------------------------------- |
| `ui.page-header`                             | title, subtitle, `breadcrumbs` (label → URL); the slot holds the actions |
| `ui.modal`                                   | dialog (`id`, `title`, `open`, `wide`)                                  |
| `ui.bulk-bar`                                | floating bar of actions on the checked rows (`total`, `filters`)        |
| `ui.export`                                  | "Экспорт" button and its dialog (`action`, `columns`, `query`)          |
| `ui.delete-user-modal`                       | the user deletion dialog with the "Удалить навсегда" checkbox           |
| `ui.avatar`, `ui.badge`, `ui.date`, `ui.empty` | small pieces; `ui.date` shows a stored UTC time in the display zone   |
| `ui.flash`, `ui.skip-link`                   | used by the layout                                                      |
| `filters.filters`                            | GET filter form (`action`, `keep`, `reset`)                             |
| `filters.search` / `select` / `multi` / `date` | filter fields                                                         |
| `filters.sort-link`                          | sortable column header                                                  |
| `table.table`                                | table card with the empty state and footer (`items`, `key`, `empty-text`, `empty-icon`) |
| `table.pagination`                           | "Показано X–Y из N", rows per page, page links                          |
| `forms.layout`, `forms.record-meta`          | form page with an aside; ID, dates and authors of a record              |
| `forms.field`, `input`, `textarea`, `select`, `toggle` | labelled fields with the validation error; nested names like `settings[seo][x]` work |
| `forms.form-actions`                         | floating save bar (`submit-label`, `cancel-url`, `form`)                |
| `forms.media`                                | a file from the media library                                           |
| `forms.editor`                               | rich-text field                                                         |
| `activity.line`, `activity.item`             | one entry of the activity log                                           |

All are used as `<x-admin.…>`, for example `<x-admin.filters.multi>`.
Permissions are checked in the views with `@can` / `$user->can()`; the routes
and FormRequests enforce them on the server regardless of what the page shows.

## Behaviour: `data-*` attributes

The CSP forbids inline handlers (`onclick`, `onsubmit`), so behaviour is bound
by attributes. Most of it is delegated or set up once on page load by the modules
in `modules/`.

### Actions, dialogs, rows

| Attribute | Effect |
| --------- | ------ |
| `data-action="open-modal"` `data-target="#id"` | opens a dialog with its forms reset (the export dialog keeps its choice); `data-url` becomes the action of its form, `data-name` fills `[data-modal-text]` |
| `data-action="close-modal"` | closes the dialog it sits in |
| `data-confirm` on a form or its submit button | asks before sending; `data-confirm-title`, `data-confirm-label`, `data-confirm-tone="danger"` |
| `<details data-dropdown>` | closes on an outside click and on Escape |
| `tr[data-row-url]` | a click on the row (not on a link or control) opens the record |
| `data-action="copy-text"` `data-text="…"` | copies the text |
| `data-action="toggle-theme"`, `toggle-sidebar`, `close-sidebar`, `open-global-search`, `show-hotkeys` | layout controls |
| `<i data-feather="name">` | replaced by the icon, also in markup added later |

Dialogs (`.modal`, open with the class `show`) close on Escape and on an overlay
click (unless `data-static`), keep the focus inside and return it to the opener.
Scripts ask for confirmation with `confirmDialog({ title, message, label, tone })`
from `modules/confirm.js`.

To add an action, register it and use its name in the markup:

```js
import { registerAction } from "./action-handlers.js";

registerAction("my-action", (trigger, event) => { /* … */ });
```

`data-action` runs on click, `data-action-change` on change.

### Lists

**Filters** (`modules/filters.js`, form `#filtersForm` from
`<x-admin.filters.filters>`). The address holds the state, so a filtered list can
be linked and reloaded.

- `[data-filter-select]` (selects and date fields) applies on change;
  `[data-filter-search]` on Enter or after a pause of 800 ms (Escape clears it,
  the caret is kept across the reload);
- `details[data-filter-multi]` applies when it closes with a changed choice. It
  sends `name[]=…`; the server (`App\Support\FilterValues`) also reads a comma
  list (`?status=active,blocked`). Values of one filter combine with OR, filters
  with AND;
- `data-resets="other"` on a filter drops the hidden input `other` when it
  changes;
- below 640 px the fields hide behind the "Фильтры" button (`toggle-filters`);
- empty fields are left out of the address;
- `.per-page-form select[data-autosubmit]` changes the page size.

**Columns.** `<table data-columns="key">` (the `key` prop of
`<x-admin.table.table>`) gets a column picker for the headers with `data-col`;
the choice is kept in `localStorage`.

**Phone layout.** Below 640 px table rows turn into cards, so give each cell a
`data-label` with the column name.

**Selection and bulk actions** (`modules/bulk-select.js`):

- `#check-all` in the header, `.row-check` with `value="{id}"` in the rows and
  `<x-admin.ui.bulk-bar>` below the table;
- every `form[data-bulk-form]` (in the bar or in a dialog) receives the
  selection when it is submitted: `ids[]`, or, after "Выбрать все найденные",
  `all=1` plus the list filters of the bar;
- `[data-bulk-number]` in a dialog shows the number of selected records;
  `[data-selectable]` marks a non-table item that gets `is-selected`;
- the selection lives only in the page: a filter change or another page starts
  anew.

The server skips records the user may not touch and reports their number in the
flash message; the contract is in
[api/json-endpoints.md](api/json-endpoints.md#bulk-action-payloads).

**Export.** `form[data-export]` (`<x-admin.ui.export>`) joins the checked
`[data-export-column]` boxes into the `columns` parameter.

### Forms

| Attribute | Effect |
| --------- | ------ |
| `form[data-main-form]` | the save bar shows whether there are unsaved changes, leaving the page asks first; fields outside the form (`form="…"`) count; `data-unsaved` marks a form re-shown after a validation error |
| `form[data-guard-unsaved]` | only asks before leaving with unsaved changes (no save bar) |
| `[data-dirty-indicator]`, `[data-clean-indicator]` | the two states of the save bar (part of `<x-admin.forms.form-actions>`) |
| `[data-visible-unchecked="name"]` | shown while the checkbox `name` is off |
| `[data-visible-changed="name"]` | shown while the input `name` differs from its `data-original` |
| `fieldset[data-check-group]`, `[data-check-group-all]` | the box in the legend switches the whole group |
| `data-action="generate-password"` `data-target="#id"` | puts a 20-character password into the field and copies it |
| `.char-counter[data-counter-for][data-max]` | character counter (`<x-admin.forms.textarea :max="…">`) |

Breadcrumbs and "Отмена" links that lead to the users or roles list return to it
with the filters, sort and page it was left with (`modules/list-url.js`).

After a validation error the page scrolls to the first field with an error and
opens the `<details>` around it. Every password field gets a show/hide button.

### Media field and editor

`<x-admin.forms.media name="…" :value="…" store="url|id" type="image">` renders
`[data-media-field]`: a hidden input, a preview and the "Выбрать"/"Убрать"
buttons (with `media.view`). The buttons open the picker (`pickMedia()` from
`widgets/picker.js`), which searches the library and, with `media.upload`,
uploads new files. `store="id"` sends the media id, otherwise the URL.

`<x-admin.forms.editor name="…" label="…" :value="…">` renders `[data-editor]`:
Quill with a raw HTML mode. Images and file links come from the media library
(the editor's `media` prop). Markup the visual editor would drop (tables,
figures, `div`, named anchors and some other tags) keeps the field in HTML mode
and asks before switching. The server must sanitize the saved HTML
(`App\Support\Html\HtmlSanitizer`). The base pages do not use it; it is ready for
project forms.

### Page scripts

- **Media library** (`[data-media-library]`): upload by button or drag and drop
  with the same checks as the server (`lib/upload.js`), the file drawer
  (`?file=<id>`) with crop, focal point and replace, the lightbox, grid/list view
  (kept in `localStorage`), sorting and dragging files onto a folder. Changes are
  form submits followed by a reload with a flash message.
- **Permission matrix** (`[data-permission-matrix]` with `data-toggle-url` and
  `data-bulk-url`): each checkbox is saved at once; group and row toggles send
  one bulk request. Requests run one at a time and the box is rolled back on an
  error.
- **Settings** (`form[data-settings]`): tabs with the open one in `?tab=`, a
  live preview of the accent color.
- **Backups** (`[data-backups][data-pending]`): reloads every 4 seconds while a
  dump is being created.

For a new page script, add `resources/js/admin/pages/xxx.js`, mark the page with
a `data-…` attribute and add the pair to the `widgets` list in `admin.js`.

## JSON requests, errors and the session

Scripts call JSON routes with `request()` from `lib/http.js`: it sends the
session cookie, `Accept: application/json`, `X-Requested-With` and
`X-CSRF-TOKEN` (from the `csrf-token` meta tag), and throws `HttpError` with the
first validation message. Uploads use `XMLHttpRequest` (`lib/upload.js`) for the
progress bar. A 401 or 419 raises the `admin:session-expired` event, and
`modules/session-timeout.js` shows the "Сессия истекла" dialog with a reload
button.

The same module keeps an active session alive (`POST /admin/session/ping`) and
warns before an idle one ends ("Сессия скоро завершится" → "Продолжить
работу").

Form submits need none of this: the server redirects back with field errors or a
flash message (`success`, `info`, `warning`, `error`). `ui.flash` prints them,
`lib/toast.js` runs them (success and info messages hide after 4 seconds, server
errors and warnings stay until closed) and `showToast(text, type)` adds one from
a script.

## Theme, accent color, hotkeys

**Theme.** The toggle stores `admin-theme` in `localStorage` and sets
`data-theme="dark"` on `<html>`. A small inline script with the CSP nonce
(`admin/layouts/head.blade.php`) applies it before the CSS loads.

**Accent color.** Settings → "Оформление" picks one of the
`App\Enums\AccentPreset` colors for all users. The server puts the key on
`<html data-accent>`, so the color is right from the first frame, and the
settings page previews an unsaved choice. The preset tokens (`--accent`,
`--accent-h`, `--accent-soft`, `--accent-on`, `--accent-ink`) for the light and
dark themes live in `resources/css/admin/tokens/_accents.css`. A new preset goes
into both places; `SettingsTest` checks that every key has light and dark
tokens.

**Hotkeys** are matched by the physical key, so they work in any layout:

| Keys | Action |
| ---- | ------ |
| `Ctrl/Cmd+K` | global search |
| `/` | focus the list search (`[data-filter-search]`) |
| `N` | create a record (`[data-hotkey-create]`) |
| `Ctrl/Cmd+S`, `Ctrl/Cmd+Enter` | submit `form[data-main-form]` |
| `?` (`Shift+/`) | the list of hotkeys |

## CSS

`admin.css` imports the files in order: tokens, utilities, layouts, components,
pages. Colors, spacing and radii come from the custom properties in `tokens/`;
the dark theme overrides them under `[data-theme="dark"]`. Add styles to the
component file they belong to, or add a file and import it in `admin.css`.

## Checks and tests

```bash
npm run format:check   # Prettier over the scripts and tooling configs (npm run format fixes)
npm run build          # production build
npm run test:e2e       # Playwright + axe
```

The behaviour of pages is covered by the PHP feature tests in `tests/Feature`
(HTTP and rendered views; they need no built assets). The browser tests in
`tests/e2e` cover what only a browser shows: filters, the save bar, the accent
preview, an upload, the phone layout and axe (WCAG 2.1 A/AA) checks in the light
and dark themes.

Before the first e2e run: `npm run build` and `npx playwright install chromium`.
The server script runs on a Node.js that executes TypeScript files directly
(22.18 or newer). `tests/e2e/server.ts` starts PHP on port 8765 (`E2E_PORT`; the
binary from `E2E_PHP`) with its own SQLite file and storage folder under
`storage/framework/testing/e2e`, writes `.env.e2e`, and stops unless the
application reports exactly that database and folder — the working database and
`storage/` are not touched.
