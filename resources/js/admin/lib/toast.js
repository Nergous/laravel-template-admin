/**
 * Flash messages (toasts).
 *  - success hides after 4 s;
 *  - errors stay until closed (data-sticky);
 *  - hovering pauses the timer;
 *  - showToast() is for messages raised by scripts.
 */

function hide(el) {
    el.classList.remove("show");
    setTimeout(() => el.remove(), 300);
}

function arm(el) {
    requestAnimationFrame(() => el.classList.add("show"));

    el.querySelector("[data-flash-close]")?.addEventListener("click", () =>
        hide(el),
    );

    if (el.dataset.sticky) return;

    let timer = setTimeout(() => hide(el), 4000);
    el.addEventListener("mouseenter", () => clearTimeout(timer));
    el.addEventListener("mouseleave", () => {
        timer = setTimeout(() => hide(el), 2000);
    });
}

document.querySelectorAll(".flash-message").forEach(arm);

/**
 * @param {string} text
 * @param {'success'|'error'|'info'|'warning'} [type]
 * @param {{ sticky?: boolean }} [options]
 */
export function showToast(text, type = "success", options = {}) {
    const stack = document.querySelector("[data-flash-stack]") ?? document.body;
    stack.querySelectorAll(".flash-message").forEach(hide);

    const el = document.createElement("div");
    el.className = `flash-message ${type}`;
    el.setAttribute("role", type === "error" ? "alert" : "status");
    if (options.sticky ?? type === "error") el.dataset.sticky = "true";

    const span = document.createElement("span");
    span.className = "flash-message-text";
    span.textContent = text;
    el.appendChild(span);

    const close = document.createElement("button");
    close.type = "button";
    close.className = "flash-message-close";
    close.setAttribute("data-flash-close", "");
    close.setAttribute("aria-label", "Закрыть");
    close.textContent = "×";
    el.appendChild(close);

    stack.appendChild(el);
    arm(el);
    return el;
}
