/**
 * Column picker of a <table data-columns="key">: every <th data-col="name"> can
 * be hidden; the choice is kept in localStorage.
 */
import { escapeHtml } from "../lib/dom.js";

document.querySelectorAll("table[data-columns]").forEach((table) => {
    const headers = Array.from(table.querySelectorAll("thead th"));
    const columns = headers
        .map((th, index) => ({ th, index, name: th.dataset.col }))
        .filter((column) => column.name);
    if (columns.length === 0) return;

    const key = `admin-columns:${table.dataset.columns}`;
    let hidden = [];
    try {
        hidden = JSON.parse(localStorage.getItem(key) || "[]");
    } catch {
        // Broken or blocked storage: every column is shown.
    }

    const apply = () => {
        const rows = Array.from(table.querySelectorAll("tbody tr"));
        columns.forEach(({ th, index, name }) => {
            const off = hidden.includes(name);
            th.hidden = off;
            rows.forEach((row) => {
                const cell = row.children[index];
                if (cell && !row.classList.contains("table-empty-row")) {
                    cell.hidden = off;
                }
            });
        });
    };

    const picker = document.createElement("details");
    picker.className = "column-toggle";
    picker.dataset.dropdown = "";
    picker.innerHTML = `
        <summary class="btn btn-sm btn-secondary"><i data-feather="columns" aria-hidden="true"></i> <span class="btn-label">Колонки</span></summary>
        <div class="column-toggle-menu">
            ${columns
                .map(
                    ({ th, name }) => `
                <label class="column-toggle-item">
                    <input type="checkbox" value="${escapeHtml(name)}" ${hidden.includes(name) ? "" : "checked"}>
                    <span>${escapeHtml(th.textContent.replace(/[↑↓]/g, "").trim())}</span>
                </label>`,
                )
                .join("")}
        </div>`;

    const slot = document.querySelector(".filters-extra");
    if (slot) slot.prepend(picker);
    else table.closest(".card").before(picker);

    picker.addEventListener("change", (event) => {
        // The filter form must not treat the checkbox as its field.
        event.stopPropagation();
        const { value, checked } = event.target;
        hidden = checked
            ? hidden.filter((name) => name !== value)
            : [...hidden, value];
        try {
            localStorage.setItem(key, JSON.stringify(hidden));
        } catch {
            // Without storage the choice lasts until the page is left.
        }
        apply();
    });

    apply();
});
