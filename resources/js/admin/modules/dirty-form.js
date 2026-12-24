/**
 * Unsaved changes of a form[data-main-form]:
 *  - the save bar shows whether there is anything to save;
 *  - leaving the page asks first;
 *  - fields outside the form (form="…") are counted.
 * A form[data-guard-unsaved] has no save bar and only asks before leaving.
 */

let leaving = false;

document.addEventListener("admin:leaving", () => (leaving = true));

function serialize(form) {
    return JSON.stringify(
        Array.from(new FormData(form))
            .filter(([name]) => name !== "_token" && name !== "_method")
            .map(([name, value]) => [
                name,
                value instanceof File ? value.name : value,
            ]),
    );
}

const FORMS = "form[data-main-form], form[data-guard-unsaved]";

document.querySelectorAll(FORMS).forEach((form) => {
    const main = form.dataset.mainForm !== undefined;
    const dirtyEl = main && document.querySelector("[data-dirty-indicator]");
    const cleanEl = main && document.querySelector("[data-clean-indicator]");
    // After a server validation error the form holds old() values, but nothing
    // is saved yet.
    const notSaved = form.dataset.unsaved !== undefined;
    let initial = null;
    let submitting = false;
    let timer;

    const isDirty = () =>
        initial !== null && (notSaved || serialize(form) !== initial);

    const update = () => {
        const dirty = isDirty();
        if (main) document.body.classList.toggle("form-is-dirty", dirty);
        if (dirtyEl) dirtyEl.hidden = !dirty;
        if (cleanEl) cleanEl.hidden = dirty;
    };

    const schedule = () => {
        clearTimeout(timer);
        timer = setTimeout(update, 150);
    };

    // Widgets (editor, media fields) set their values during module setup.
    setTimeout(() => {
        initial = serialize(form);
        update();
    });

    ["input", "change", "click"].forEach((type) =>
        document.addEventListener(type, schedule, true),
    );

    // Bubbling phase: a handler that cancelled the submit keeps the warning.
    document.addEventListener("submit", (event) => {
        if (event.target === form && !event.defaultPrevented) submitting = true;
    });

    window.addEventListener("beforeunload", (event) => {
        if (submitting || leaving || !isDirty()) return;
        event.preventDefault();
        event.returnValue = "";
    });
});
