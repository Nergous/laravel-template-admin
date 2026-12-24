/**
 * Command palette and global search: Ctrl/Cmd+K or the "Поиск" button of the
 * sidebar. Sections and quick actions come from the layout (meta
 * "search-commands", already filtered by permission), found records from
 * GET /admin/search (GlobalSearch service).
 */
import { registerAction } from "./action-handlers.js";
import { escapeHtml } from "../lib/dom.js";
import { request } from "../lib/http.js";
import { renderIcons } from "../lib/icons.js";

const MIN_LENGTH = 2;
const DEBOUNCE = 200;
const TYPES = { user: "Пользователь", role: "Роль", media: "Файл" };

let overlay = null;
let input = null;
let list = null;
let results = [];
let active = -1;
let timer;
let sequence = 0;
let returnFocusTo = null;

function commands() {
    let items = [];
    try {
        items = JSON.parse(
            document.querySelector('meta[name="search-commands"]')?.content ??
                "[]",
        );
    } catch {
        // Without the list the search of records still works.
    }

    const toggle = document.querySelector('[data-action="toggle-theme"]');
    if (toggle) {
        const dark =
            document.documentElement.getAttribute("data-theme") === "dark";
        items.push({
            label: dark ? "Светлая тема" : "Тёмная тема",
            type: "Действие",
            icon: dark ? "sun" : "moon",
            run: () => toggle.click(),
        });
    }
    return items;
}

function message(text) {
    results = [];
    active = -1;
    list.innerHTML = `<div class="global-search-empty">${escapeHtml(text)}</div>`;
}

function render() {
    if (results.length === 0) {
        message("Ничего не найдено");
        return;
    }
    list.innerHTML = results
        .map((item, index) => {
            const tag = item.url ? "a" : "button";
            const attrs = item.url
                ? `href="${escapeHtml(item.url)}"`
                : `type="button"`;
            return `
        <${tag} ${attrs} class="global-search-item ${index === active ? "active" : ""}" data-index="${index}" role="option" aria-selected="${index === active}">
            <i data-feather="${escapeHtml(item.icon)}" aria-hidden="true"></i>
            <span class="global-search-item-body">
                <span class="global-search-item-label">${escapeHtml(item.label)}</span>
                ${item.meta ? `<span class="global-search-item-meta">${escapeHtml(item.meta)}</span>` : ""}
            </span>
            <span class="global-search-item-type">${escapeHtml(TYPES[item.type] ?? item.type)}</span>
        </${tag}>`;
        })
        .join("");
    renderIcons();
}

function show(items) {
    results = items;
    active = items.length > 0 ? 0 : -1;
    render();
}

// Sections and actions are filtered at once, so Enter right after typing picks
// what was typed; records are asked from the server after a pause.
function search() {
    const query = input.value.trim();
    const current = ++sequence;
    const needle = query.toLocaleLowerCase("ru");
    const local = commands().filter((item) =>
        item.label.toLocaleLowerCase("ru").includes(needle),
    );
    show(local);
    clearTimeout(timer);
    if (query.length < MIN_LENGTH) return;

    timer = setTimeout(async () => {
        try {
            const data = await request(
                `${overlay.dataset.url}?q=${encodeURIComponent(query)}`,
            );
            // A slower earlier request must not replace newer results.
            if (current !== sequence) return;
            const selected = active;
            results = [...local, ...(data.results ?? [])];
            active = results.length > 0 ? Math.max(selected, 0) : -1;
            render();
        } catch (error) {
            if (current === sequence && local.length === 0)
                message(error.message);
        }
    }, DEBOUNCE);
}

function move(delta) {
    if (results.length === 0) return;
    active = (active + delta + results.length) % results.length;
    render();
    list.querySelector(".active")?.scrollIntoView({ block: "nearest" });
}

function choose(item) {
    if (!item) return;
    if (item.url) {
        window.location.assign(item.url);
        return;
    }
    close();
    item.run();
}

function close() {
    overlay?.classList.remove("show");
    if (returnFocusTo && document.contains(returnFocusTo))
        returnFocusTo.focus();
    returnFocusTo = null;
}

function build(url) {
    overlay = document.createElement("div");
    overlay.className = "global-search-overlay";
    overlay.dataset.url = url;
    overlay.innerHTML = `
        <div class="global-search-box" role="dialog" aria-modal="true" aria-label="Глобальный поиск">
            <div class="global-search-input-wrap">
                <i data-feather="search" aria-hidden="true"></i>
                <input type="text" class="global-search-input" placeholder="Поиск, переходы, команды…" aria-label="Глобальный поиск" autocomplete="off">
                <kbd>Esc</kbd>
            </div>
            <div class="global-search-results" role="listbox"></div>
            <div class="global-search-hint"><kbd>↑</kbd><kbd>↓</kbd> навигация <kbd>Enter</kbd> открыть</div>
        </div>`;
    document.body.appendChild(overlay);
    renderIcons();
    input = overlay.querySelector("input");
    list = overlay.querySelector(".global-search-results");

    overlay.addEventListener("click", (event) => {
        if (event.target === overlay) close();
    });
    list.addEventListener("click", (event) => {
        const button = event.target.closest("button[data-index]");
        if (button) choose(results[Number(button.dataset.index)]);
    });
    overlay.addEventListener("keydown", (event) => {
        if (event.key === "Escape") {
            event.preventDefault();
            close();
        }
    });
    input.addEventListener("input", search);
    input.addEventListener("keydown", (event) => {
        if (event.key === "ArrowDown" || event.key === "ArrowUp") {
            event.preventDefault();
            move(event.key === "ArrowDown" ? 1 : -1);
        } else if (event.key === "Enter") {
            event.preventDefault();
            choose(results[active]);
        }
    });
}

function open() {
    const url = document.querySelector('meta[name="search-url"]')?.content;
    if (!url) return;
    if (!overlay) build(url);
    if (!overlay.classList.contains("show")) {
        returnFocusTo = document.activeElement;
    }
    overlay.classList.add("show");
    input.value = "";
    sequence += 1;
    show(commands());
    setTimeout(() => input.focus(), 50);
}

// event.code works in any keyboard layout.
document.addEventListener("keydown", (event) => {
    if ((event.metaKey || event.ctrlKey) && event.code === "KeyK") {
        event.preventDefault();
        open();
    }
});

registerAction("open-global-search", open);
