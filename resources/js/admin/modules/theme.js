/**
 * Light/dark theme, kept in localStorage. The inline script of the layout
 * applies it before the styles load.
 */
import { registerAction } from "./action-handlers.js";
import { renderIcons } from "../lib/icons.js";

const STORAGE_KEY = "admin-theme";

const current = () =>
    document.documentElement.getAttribute("data-theme") === "dark"
        ? "dark"
        : "light";

function updateToggle() {
    const dark = current() === "dark";

    document
        .querySelectorAll('[data-action="toggle-theme"]')
        .forEach((button) => {
            button.setAttribute("aria-pressed", String(dark));
            const icon = button.querySelector("i[data-feather], svg.feather");
            if (!icon) return;
            const next = document.createElement("i");
            next.setAttribute("data-feather", dark ? "sun" : "moon");
            next.setAttribute("aria-hidden", "true");
            icon.replaceWith(next);
        });
    renderIcons();
}

registerAction("toggle-theme", () => {
    const theme = current() === "dark" ? "light" : "dark";
    document.documentElement.setAttribute("data-theme", theme);
    try {
        localStorage.setItem(STORAGE_KEY, theme);
    } catch {
        // Storage is blocked: the theme is not remembered.
    }
    updateToggle();
});

updateToggle();
