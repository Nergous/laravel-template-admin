/**
 * Delegated handlers for data-action attributes (no inline onclick: CSP).
 *
 *   <button data-action="delete" data-id="…">
 *   registerAction('delete', (trigger, event) => { … });
 *
 * data-action-change does the same on "change". Forms with data-confirm are
 * handled by modules/confirm.js.
 */

const actions = {};

export function registerAction(name, handler) {
    actions[name] = handler;
}

document.addEventListener("click", (event) => {
    const trigger = event.target.closest("[data-action]");
    if (!trigger) return;

    const handler = actions[trigger.dataset.action];
    if (!handler) return;

    event.preventDefault();
    handler(trigger, event);
});

document.addEventListener("change", (event) => {
    const trigger = event.target.closest("[data-action-change]");
    if (!trigger) return;

    actions[trigger.dataset.actionChange]?.(trigger, event);
});

// Generic modal buttons:
//   <button data-action="open-modal" data-target="#export-modal">
//   <button data-action="close-modal">  — closes the modal it sits in
registerAction("open-modal", (trigger) => {
    const modal = document.querySelector(trigger.dataset.target);
    if (!modal) return;

    // A choice made for another row ("delete forever") must not carry over.
    // The export dialog keeps its columns: it does not depend on a row.
    modal
        .querySelectorAll("form:not([data-export])")
        .forEach((form) => form.reset());

    // data-url sets the action of the modal form (one modal for many rows).
    if (trigger.dataset.url) {
        const form = modal.querySelector("form");
        if (form) form.action = trigger.dataset.url;
    }
    modal.querySelectorAll("[data-modal-text]").forEach((el) => {
        el.textContent = trigger.dataset.name ?? "";
    });
    modal.classList.add("show");
});

registerAction("close-modal", (trigger) => {
    trigger.closest(".modal")?.classList.remove("show");
});

// <details data-dropdown> closes on outside click and Escape.
document.addEventListener("click", (event) => {
    document.querySelectorAll("details[data-dropdown][open]").forEach((el) => {
        if (!el.contains(event.target)) el.open = false;
    });
});

document.addEventListener("keydown", (event) => {
    if (event.key !== "Escape") return;
    document.querySelectorAll("details[data-dropdown][open]").forEach((el) => {
        el.open = false;
        el.querySelector("summary")?.focus();
    });
});

// A click anywhere in a table row opens the record; links, buttons and
// checkboxes inside the row keep their own behaviour.
document.addEventListener("click", (event) => {
    const row = event.target.closest("tr[data-row-url]");
    if (!row || event.defaultPrevented || window.getSelection().toString()) {
        return;
    }
    if (event.target.closest("a, button, input, label, select, form")) return;
    location.assign(row.dataset.rowUrl);
});
