/**
 * "Back to the list" links of record pages (breadcrumbs and «Отмена») return to
 * the list as it was left: its filters, sort and page, remembered for the tab.
 */
const LIST_PATHS = /\/admin\/(users|roles)$/;
const PREFIX = "admin-list:";

try {
    if (LIST_PATHS.test(location.pathname)) {
        sessionStorage.setItem(PREFIX + location.pathname, location.search);
    }

    document
        .querySelectorAll(".breadcrumbs a, .form-actions-bar a")
        .forEach((link) => {
            const url = new URL(link.href);
            if (url.search || !LIST_PATHS.test(url.pathname)) return;
            const search = sessionStorage.getItem(PREFIX + url.pathname);
            if (search) link.href = url.pathname + search;
        });
} catch {
    // Storage is blocked: the links lead to the plain list.
}
