/**
 * Confirmation dialog.
 *
 * A form (or its submit button) with data-confirm asks before sending:
 *   <form data-confirm="Удалить копию?" data-confirm-title="Удаление"
 *         data-confirm-label="Удалить" data-confirm-tone="danger">
 *
 * Scripts call confirmDialog({ title, message, label, tone }) → Promise<boolean>.
 */
import { escapeHtml } from "../lib/dom.js";

export function confirmDialog({
    title = "Подтвердите действие",
    message = "",
    label = "Подтвердить",
    tone = "primary",
} = {}) {
    document.getElementById("confirm-dialog")?.remove();

    const modal = document.createElement("div");
    modal.id = "confirm-dialog";
    modal.className = "modal";
    modal.setAttribute("role", "alertdialog");
    modal.setAttribute("aria-modal", "true");
    modal.setAttribute("aria-labelledby", "confirm-dialog-title");
    modal.innerHTML = `
        <div class="modal-content">
            <div class="modal-header"><h3 class="modal-title" id="confirm-dialog-title">${escapeHtml(title)}</h3></div>
            <div class="modal-body"><p>${escapeHtml(message)}</p></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-cancel>Отмена</button>
                <button type="button" class="btn ${tone === "danger" ? "btn-danger" : "btn-primary"}" data-ok>${escapeHtml(label)}</button>
            </div>
        </div>`;
    document.body.appendChild(modal);

    return new Promise((resolve) => {
        let done = false;
        const finish = (result) => {
            if (done) return;
            done = true;
            observer.disconnect();
            modal.classList.remove("show");
            setTimeout(() => modal.remove(), 300);
            resolve(result);
        };
        // Escape and overlay clicks (modules/modal.js) only drop the class.
        const observer = new MutationObserver(() => {
            if (!modal.classList.contains("show")) finish(false);
        });

        modal
            .querySelector("[data-cancel]")
            .addEventListener("click", () => finish(false));
        modal
            .querySelector("[data-ok]")
            .addEventListener("click", () => finish(true));

        requestAnimationFrame(() => {
            modal.classList.add("show");
            observer.observe(modal, {
                attributes: true,
                attributeFilter: ["class"],
            });
        });
    });
}

document.addEventListener(
    "submit",
    (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) return;

        const source = event.submitter?.dataset.confirm
            ? event.submitter
            : form;
        const message = source.dataset.confirm;
        if (!message || form.dataset.confirmed) return;

        event.preventDefault();
        event.stopImmediatePropagation();

        const submitter = event.submitter;
        confirmDialog({
            title: source.dataset.confirmTitle,
            message,
            label: source.dataset.confirmLabel,
            tone: source.dataset.confirmTone,
        }).then((ok) => {
            if (!ok) return;
            form.dataset.confirmed = "1";
            form.requestSubmit(submitter ?? undefined);
            delete form.dataset.confirmed;
        });
    },
    true,
);
