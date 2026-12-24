/**
 * Off-canvas sidebar для мобильного/планшета.
 *
 * Действия:
 *   data-action="toggle-sidebar"  — кнопка-burger
 *   data-action="close-sidebar"   — overlay или крестик
 *
 * Дополнительно:
 *   Escape закрывает.
 *   Клик по .menu-item внутри sidebar закрывает (удобная навигация).
 *   Focus-trap активен пока sidebar открыт (только на < 1024px).
 *   Возврат фокуса на burger при закрытии.
 *   body.sidebar-open блокирует скролл.
 */

import { registerAction } from "./action-handlers.js";

const MOBILE_BREAKPOINT = "(max-width: 63.9375rem)"; /* 1024px */
const FOCUSABLE_SELECTOR = [
    "a[href]",
    "button:not([disabled])",
    "input:not([disabled])",
    "select:not([disabled])",
    "textarea:not([disabled])",
    '[tabindex]:not([tabindex="-1"])',
].join(",");

let lastFocusedBeforeOpen = null;

function getElements() {
    return {
        sidebar: document.getElementById("admin-sidebar"),
        overlay: document.querySelector(".sidebar-overlay"),
        toggleBtn: document.querySelector(".mobile-menu-toggle"),
    };
}

function isMobile() {
    return window.matchMedia(MOBILE_BREAKPOINT).matches;
}

function isOpen() {
    const { sidebar } = getElements();
    return sidebar?.classList.contains("open") ?? false;
}

function open() {
    const { sidebar, overlay, toggleBtn } = getElements();
    if (!sidebar || !overlay || !toggleBtn) return;

    lastFocusedBeforeOpen = document.activeElement;

    sidebar.classList.add("open");
    overlay.classList.add("show");
    overlay.hidden = false;
    document.body.classList.add("sidebar-open");
    toggleBtn.setAttribute("aria-expanded", "true");

    const first = sidebar.querySelector(FOCUSABLE_SELECTOR);
    first?.focus();
}

function close() {
    const { sidebar, overlay, toggleBtn } = getElements();
    if (!sidebar || !overlay || !toggleBtn) return;

    sidebar.classList.remove("open");
    overlay.classList.remove("show");
    overlay.hidden = true;
    document.body.classList.remove("sidebar-open");
    toggleBtn.setAttribute("aria-expanded", "false");

    if (lastFocusedBeforeOpen && document.contains(lastFocusedBeforeOpen)) {
        lastFocusedBeforeOpen.focus();
    } else {
        toggleBtn.focus();
    }
    lastFocusedBeforeOpen = null;
}

function toggleSidebar() {
    isOpen() ? close() : open();
}

/* ---------- Focus trap ---------- */

function trapFocus(e) {
    if (!isOpen() || !isMobile()) return;
    if (e.key !== "Tab") return;

    const { sidebar } = getElements();
    if (!sidebar) return;

    const focusable = Array.from(
        sidebar.querySelectorAll(FOCUSABLE_SELECTOR),
    ).filter((el) => !el.hasAttribute("disabled") && el.offsetParent !== null);

    if (focusable.length === 0) return;

    const first = focusable[0];
    const last = focusable[focusable.length - 1];
    const active = document.activeElement;

    if (e.shiftKey && active === first) {
        e.preventDefault();
        last.focus();
    } else if (!e.shiftKey && active === last) {
        e.preventDefault();
        first.focus();
    }
}

function onKeyDown(e) {
    if (e.key === "Escape" && isOpen()) {
        e.preventDefault();
        close();
        return;
    }
    trapFocus(e);
}

function onMenuClick(e) {
    if (!isOpen() || !isMobile()) return;
    const item = e.target.closest(".menu-item");
    if (!item) return;
    setTimeout(close, 0);
}

function onResize() {
    if (!isMobile() && isOpen()) {
        close();
    }
}

registerAction("toggle-sidebar", () => toggleSidebar());
registerAction("close-sidebar", () => close());

document.addEventListener("keydown", onKeyDown);
document.addEventListener("click", onMenuClick);
window.addEventListener("resize", onResize);
