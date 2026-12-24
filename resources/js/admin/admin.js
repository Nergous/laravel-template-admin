/**
 * Admin panel scripts. Common modules load on every page; page widgets are
 * loaded only where their markup is present.
 */
import "./lib/icons.js";
import "./lib/toast.js";
import "./modules/action-handlers.js";
import "./modules/confirm.js";
import "./modules/modal.js";
import "./modules/theme.js";
import "./modules/sidebar.js";
import "./modules/session-timeout.js";
import "./modules/global-search.js";
import "./modules/hotkeys.js";
import "./modules/scroll-to-top.js";
import "./modules/password-toggle.js";
import "./modules/filters.js";
import "./modules/column-toggle.js";
import "./modules/export.js";
import "./modules/bulk-select.js";
import "./modules/form-page.js";
import "./modules/form-validation.js";
import "./modules/char-counter.js";
import "./modules/dirty-form.js";
import "./modules/list-url.js";

const widgets = [
    ["[data-editor]", () => import("./widgets/editor.js")],
    ["[data-media-field]", () => import("./widgets/media-field.js")],
    ["[data-media-library]", () => import("./pages/media.js")],
    ["[data-permission-matrix]", () => import("./pages/permissions.js")],
    ["[data-settings]", () => import("./pages/settings.js")],
    ["[data-backups]", () => import("./pages/backups.js")],
];

widgets.forEach(([selector, load]) => {
    if (document.querySelector(selector)) load();
});
