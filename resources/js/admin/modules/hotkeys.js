/**
 * Глобальные горячие клавиши админки.
 *
 * Проверяем e.code (физическую клавишу), а не e.key — иначе в русской
 * раскладке «n» приходит как «т», а «/» как «.», и ничего не работает.
 *
 *   /          — фокус в поиск по списку
 *   N          — создать новую запись (кнопка в шапке страницы)
 *   Shift + /  — список горячих клавиш (?)
 *   Ctrl + S   — сохранить форму
 *   Ctrl + Enter — сохранить форму (из любого поля)
 *   Ctrl + K   — глобальный поиск (global-search.js)
 *
 * data-action="show-hotkeys" — кнопка в сайдбаре открывает ту же справку.
 */

import { registerAction } from "./action-handlers.js";

const isTypingTarget = (el) => {
    if (!el) return false;
    const tag = el.tagName;
    return (
        tag === "INPUT" ||
        tag === "TEXTAREA" ||
        tag === "SELECT" ||
        el.isContentEditable
    );
};

function submitActiveForm() {
    const form =
        document.activeElement?.closest("form[data-main-form]") ||
        document.querySelector("form[data-main-form]") ||
        document.activeElement?.closest(".card form");
    if (!form) return false;

    const primary =
        document.querySelector(
            `button[type="submit"][form="${form.id}"].btn-primary`,
        ) ||
        form.querySelector(
            'button[type="submit"].btn-primary, button[type="submit"]',
        );
    if (primary) primary.click();
    else form.requestSubmit?.();
    return true;
}

document.addEventListener("keydown", (e) => {
    const mod = e.ctrlKey || e.metaKey;

    // Ctrl/Cmd + Enter или Ctrl/Cmd + S — сохранить форму
    if (
        mod &&
        !e.altKey &&
        (e.code === "Enter" || e.code === "NumpadEnter" || e.code === "KeyS")
    ) {
        if (submitActiveForm()) e.preventDefault();
        return;
    }

    if (isTypingTarget(document.activeElement)) return;
    if (mod || e.altKey) return;
    if (document.querySelector(".modal.show")) return;

    if (e.code === "Slash" && e.shiftKey) {
        e.preventDefault();
        showHotkeysHelp();
    } else if (e.code === "Slash") {
        const searchInput = document.querySelector(
            '[data-filter-search], .filters input[name="search"]',
        );
        if (searchInput) {
            e.preventDefault();
            searchInput.focus();
            searchInput.select();
        }
    } else if (e.code === "KeyN" && !e.shiftKey) {
        const createBtn = document.querySelector("[data-hotkey-create]");
        if (createBtn) {
            e.preventDefault();
            createBtn.click();
        }
    }
});

function showHotkeysHelp() {
    let modal = document.getElementById("hotkeys-modal");
    if (!modal) {
        const mod = /Mac|iPhone|iPad/.test(navigator.platform) ? "⌘" : "Ctrl";
        modal = document.createElement("div");
        modal.id = "hotkeys-modal";
        modal.className = "modal";
        modal.setAttribute("role", "dialog");
        modal.setAttribute("aria-modal", "true");
        modal.innerHTML = `
            <div class="modal-content">
                <div class="modal-header">
                    <h3 class="modal-title">Горячие клавиши</h3>
                </div>
                <div class="modal-body">
                    <p class="text-muted text-sm" style="margin-bottom: 0.75rem">Работают в любой раскладке.</p>
                    <dl class="hotkeys-list">
                        <dt><kbd>${mod}</kbd>+<kbd>K</kbd></dt><dd>Поиск по всей админке</dd>
                        <dt><kbd>/</kbd></dt><dd>Поиск по текущему списку</dd>
                        <dt><kbd>N</kbd></dt><dd>Создать новую запись</dd>
                        <dt><kbd>${mod}</kbd>+<kbd>S</kbd></dt><dd>Сохранить форму</dd>
                        <dt><kbd>${mod}</kbd>+<kbd>Enter</kbd></dt><dd>Сохранить форму (из любого поля)</dd>
                        <dt><kbd>Esc</kbd></dt><dd>Закрыть окно / меню / очистить поиск</dd>
                        <dt><kbd>?</kbd></dt><dd>Этот список</dd>
                    </dl>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-primary" data-action="close-hotkeys">Понятно</button>
                </div>
            </div>
        `;
        document.body.appendChild(modal);
        modal
            .querySelector('[data-action="close-hotkeys"]')
            .addEventListener("click", () => {
                modal.classList.remove("show");
            });
        modal.addEventListener("click", (e) => {
            if (e.target === modal) modal.classList.remove("show");
        });
        void modal.offsetHeight;
    }
    requestAnimationFrame(() => modal.classList.add("show"));
}

registerAction("show-hotkeys", () => showHotkeysHelp());
