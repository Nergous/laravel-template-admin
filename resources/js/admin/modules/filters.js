/**
 * List filters.
 *
 *  - selects, date fields and checkbox dropdowns apply at once;
 *  - search applies on Enter or after a pause, and the caret is restored;
 *  - on narrow screens the "Фильтры" button expands the controls.
 */
import { registerAction } from "./action-handlers.js";

const SEARCH_DELAY = 800;
const FOCUS_KEY = "admin-filter-focus";

const form = document.getElementById("filtersForm");

function rememberFocus(input) {
    try {
        sessionStorage.setItem(
            FOCUS_KEY,
            JSON.stringify({
                path: location.pathname,
                caret: input.selectionStart,
            }),
        );
    } catch {
        // Without storage the focus is not restored.
    }
}

if (form) {
    const fields = () => form.querySelectorAll("input[name], select[name]");
    const submit = () => form.requestSubmit();

    form.addEventListener("submit", () => {
        // Empty values stay out of the address.
        fields().forEach((el) => {
            el.disabled = el.value === "";
        });
        document.querySelector(".card-table")?.classList.add("is-loading");
    });

    // Back from the bfcache: undo the state of the sent form.
    window.addEventListener("pageshow", (event) => {
        if (!event.persisted) return;
        fields().forEach((el) => {
            el.disabled = false;
        });
        document
            .querySelectorAll(".is-loading")
            .forEach((el) => el.classList.remove("is-loading"));
    });

    form.querySelectorAll("[data-filter-select]").forEach((el) => {
        el.addEventListener("change", submit);
    });

    // Checkbox dropdowns apply when closed with a changed set.
    form.querySelectorAll("details[data-filter-multi]").forEach((details) => {
        const value = () =>
            Array.from(details.querySelectorAll("input:checked"))
                .map((input) => input.value)
                .join(",");
        const initial = value();
        // data-resets="name": another choice makes that value meaningless.
        details.addEventListener("change", () => {
            const name = details.dataset.resets;
            if (name) form.querySelector(`input[name="${name}"]`)?.remove();
        });
        details.addEventListener("toggle", () => {
            if (!details.open && value() !== initial) submit();
        });
    });

    const search = form.querySelector("[data-filter-search]");
    if (search) {
        let timer;
        let last = search.value;
        const run = () => {
            clearTimeout(timer);
            rememberFocus(search);
            submit();
        };

        search.addEventListener("input", () => {
            clearTimeout(timer);
            timer = setTimeout(() => {
                if (search.value.trim() !== last.trim()) run();
            }, SEARCH_DELAY);
        });

        search.addEventListener("keydown", (event) => {
            if (event.key === "Enter") {
                event.preventDefault();
                run();
            }
            if (event.key === "Escape" && search.value) {
                event.preventDefault();
                search.value = "";
                run();
            }
        });

        try {
            const saved = JSON.parse(
                sessionStorage.getItem(FOCUS_KEY) || "null",
            );
            sessionStorage.removeItem(FOCUS_KEY);
            if (saved?.path === location.pathname) {
                search.focus();
                const caret = Math.min(
                    saved.caret ?? search.value.length,
                    search.value.length,
                );
                search.setSelectionRange(caret, caret);
            }
        } catch {
            // Without storage there is nothing to restore.
        }
        last = search.value;
    }

    registerAction("toggle-filters", (button) => {
        const open = button.closest("[data-filters]").classList.toggle("open");
        button.setAttribute("aria-expanded", String(open));
    });
}

// "Rows per page" in the table footer.
document
    .querySelectorAll(".per-page-form select[data-autosubmit]")
    .forEach((select) => {
        select.addEventListener("change", () => select.form.requestSubmit());
    });
