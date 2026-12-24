/**
 * Row selection and bulk actions.
 *
 * Markup: <input type="checkbox" id="check-all">, <input class="row-check"
 * value="{id}">, <x-admin.ui.bulk-bar>. Every <form data-bulk-form> gets the
 * selection just before it is sent: ids[] or, after "select all found",
 * all=1 with the list filters of the bar (data-filters).
 */
import { registerAction } from "./action-handlers.js";
import { hiddenInput } from "../lib/dom.js";

const bar = document.getElementById("bulk-bar");
const checkAll = document.getElementById("check-all");

if (bar && checkAll) {
    const count = bar.querySelector("[data-bulk-count]");
    const selectAll = bar.querySelector("[data-bulk-all]");
    const total = parseInt(bar.dataset.total ?? "0", 10);
    const filters = JSON.parse(bar.dataset.filters || "{}");
    let all = false;

    const boxes = () => Array.from(document.querySelectorAll(".row-check"));
    const checked = () => boxes().filter((box) => box.checked);
    const selected = () => (all ? total : checked().length);

    const update = () => {
        const picked = checked().length;
        const items = boxes();
        if (picked < items.length) all = false;

        bar.classList.toggle("show", picked > 0);
        document.body.classList.toggle("bulk-active", picked > 0);
        count.textContent = `Выбрано: ${selected()}`;
        if (selectAll) {
            selectAll.hidden = all || picked < items.length || total <= picked;
        }

        items.forEach((box) =>
            box
                .closest("tr, [data-selectable]")
                ?.classList.toggle("is-selected", box.checked),
        );
        checkAll.indeterminate = picked > 0 && picked < items.length;
        checkAll.checked = items.length > 0 && picked === items.length;
        document.dispatchEvent(new CustomEvent("admin:selection"));
    };

    const setAll = (value) => {
        boxes().forEach((box) => (box.checked = value));
        all = false;
        update();
    };

    document.addEventListener("change", (event) => {
        if (event.target.matches(".row-check")) update();
    });
    checkAll.addEventListener("change", () => setAll(checkAll.checked));

    registerAction("uncheck-all", () => setAll(false));
    registerAction("bulk-select-all", () => {
        all = true;
        update();
    });

    document.addEventListener(
        "submit",
        (event) => {
            const form = event.target;
            if (!form.matches?.("form[data-bulk-form]")) return;

            let holder = form.querySelector("[data-bulk-holder]");
            if (!holder) {
                holder = document.createElement("div");
                holder.dataset.bulkHolder = "";
                holder.hidden = true;
                form.appendChild(holder);
            }
            holder.replaceChildren();

            if (!all) {
                checked().forEach((box) =>
                    holder.appendChild(hiddenInput("ids[]", box.value)),
                );
                return;
            }

            holder.appendChild(hiddenInput("all", "1"));
            Object.entries(filters).forEach(([name, value]) => {
                if (Array.isArray(value)) {
                    value.forEach((item) =>
                        holder.appendChild(hiddenInput(`${name}[]`, item)),
                    );
                } else if (value !== null && value !== "") {
                    holder.appendChild(hiddenInput(name, value));
                }
            });
        },
        true,
    );

    // Modal texts may show the number of picked records: <span data-bulk-number>.
    document.addEventListener("click", (event) => {
        if (!event.target.closest('[data-action="open-modal"]')) return;
        document
            .querySelectorAll("[data-bulk-number]")
            .forEach((el) => (el.textContent = selected()));
    });

    update();
}
