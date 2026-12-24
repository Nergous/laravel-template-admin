/**
 * Permission matrix: a cell, a group column or a whole row is saved at once.
 * Requests go one at a time, so a later change cannot overtake an earlier one;
 * a refused change is rolled back.
 */
import { request } from "../lib/http.js";
import { showToast } from "../lib/toast.js";

const matrix = document.querySelector("[data-permission-matrix]");

if (matrix) {
    const { toggleUrl, bulkUrl } = matrix.dataset;
    let queue = Promise.resolve();

    const editableCells = (scope) =>
        Array.from(scope.querySelectorAll("[data-cell]:not(:disabled)"));

    const paintGroups = () => {
        matrix.querySelectorAll("[data-group-toggle]").forEach((box) => {
            const cells = editableCells(box.closest("tbody")).filter(
                (cell) => cell.dataset.role === box.dataset.role,
            );
            const on = cells.filter((cell) => cell.checked).length;
            box.checked = on > 0 && on === cells.length;
            box.indeterminate = on > 0 && on < cells.length;
        });
    };

    /** Saves cells already switched to `granted`; undoes them on failure. */
    const save = (cells, granted, url, data) => {
        paintGroups();
        queue = queue.then(async () => {
            try {
                await request(url, { method: "PATCH", body: data });
            } catch (error) {
                cells.forEach((cell) => (cell.checked = !granted));
                paintGroups();
                showToast(error.message, "error");
            }
        });
    };

    /** Switches many cells at once, sending only those that change. */
    const saveMany = (cells, granted) => {
        const changed = cells.filter((cell) => cell.checked !== granted);
        if (changed.length === 0) return;
        changed.forEach((cell) => (cell.checked = granted));
        save(changed, granted, bulkUrl, {
            role_ids: [
                ...new Set(changed.map((cell) => Number(cell.dataset.role))),
            ],
            permissions: [...new Set(changed.map((cell) => cell.value))],
            granted,
        });
    };

    matrix.addEventListener("change", (event) => {
        const box = event.target;
        if (box.matches("[data-cell]")) {
            save([box], box.checked, toggleUrl, {
                role_id: Number(box.dataset.role),
                permission: box.value,
                granted: box.checked,
            });
        }
        if (box.matches("[data-group-toggle]")) {
            const cells = editableCells(box.closest("tbody")).filter(
                (cell) => cell.dataset.role === box.dataset.role,
            );
            saveMany(cells, box.checked);
        }
    });

    matrix.addEventListener("click", (event) => {
        const button = event.target.closest("[data-row-toggle]");
        if (!button) return;
        const cells = editableCells(button.closest("tr"));
        saveMany(cells, !cells.every((cell) => cell.checked));
    });

    const search = document.getElementById("permission-search");
    search?.addEventListener("input", () => {
        const term = search.value.trim().toLowerCase();
        let found = false;
        matrix.querySelectorAll("tbody").forEach((group) => {
            const whole = group.dataset.matrixGroup.includes(term);
            let any = false;
            group.querySelectorAll("[data-matrix-row]").forEach((row) => {
                const match = whole || row.dataset.matrixRow.includes(term);
                row.hidden = !match;
                any ||= match;
            });
            group.hidden = !any;
            found ||= any;
        });
        matrix.querySelector("[data-matrix-empty]").hidden = found;
    });

    paintGroups();
}
