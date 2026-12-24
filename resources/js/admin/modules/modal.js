/**
 * Общее управление .modal: Escape закрывает, клик по overlay закрывает,
 * focus-trap, возврат фокуса, ARIA-атрибуты.
 *
 * Открытие/закрытие выполняется существующей логикой через class "show".
 * Этот модуль наблюдает через MutationObserver и дополняет поведение.
 */

const FOCUSABLE_SELECTOR = [
    "a[href]",
    "button:not([disabled])",
    "input:not([disabled])",
    "select:not([disabled])",
    "textarea:not([disabled])",
    '[tabindex]:not([tabindex="-1"])',
].join(",");

let activeModal = null;
let lastFocusedBeforeOpen = null;

function getFocusable(modal) {
    return Array.from(modal.querySelectorAll(FOCUSABLE_SELECTOR)).filter(
        (el) => !el.hasAttribute("disabled") && el.offsetParent !== null,
    );
}

function onOpen(modal) {
    // Повторная смена class у уже открытой модалки — не перезаписываем, куда вернуть фокус
    if (activeModal === modal) return;
    activeModal = modal;
    lastFocusedBeforeOpen = document.activeElement;

    // role="dialog" — один раз: если его уже задала разметка на .modal, контент не трогаем
    const content = ["dialog", "alertdialog"].includes(
        modal.getAttribute("role"),
    )
        ? null
        : modal.querySelector(".modal-content");
    if (content) {
        content.setAttribute("role", "dialog");
        content.setAttribute("aria-modal", "true");
        const heading = content.querySelector("h1, h2, h3, .modal-title");
        if (heading) {
            if (!heading.id) {
                heading.id = `modal-title-${Math.random().toString(36).slice(2, 8)}`;
            }
            content.setAttribute("aria-labelledby", heading.id);
        }
    }

    const focusable = getFocusable(modal);
    if (focusable.length > 0) {
        focusable[0].focus();
    }
}

function onClose(modal) {
    if (activeModal === modal) {
        activeModal = null;
        if (lastFocusedBeforeOpen && document.contains(lastFocusedBeforeOpen)) {
            lastFocusedBeforeOpen.focus();
        }
        lastFocusedBeforeOpen = null;
    }
}

/* Escape. Модалки с data-static (например, «Сессия истекла») так не закрываются. */
document.addEventListener("keydown", (e) => {
    if (e.key === "Escape" && activeModal) {
        e.preventDefault();
        if (activeModal.dataset.static !== undefined) return;
        activeModal.classList.remove("show");
    }
});

/* Click на overlay */
document.addEventListener("click", (e) => {
    if (!activeModal || activeModal.dataset.static !== undefined) return;
    if (e.target === activeModal) {
        activeModal.classList.remove("show");
    }
});

/* Focus trap */
document.addEventListener("keydown", (e) => {
    if (!activeModal || e.key !== "Tab") return;
    const focusable = getFocusable(activeModal);
    if (focusable.length === 0) return;

    const first = focusable[0];
    const last = focusable[focusable.length - 1];
    const active = document.activeElement;

    if (e.shiftKey && active === first) {
        e.preventDefault();
        last.focus();
    } else if (!e.shiftKey && active === last) {
        e.preventDefault();
        first.focus();
    }
});

/* MutationObserver на каждую .modal */
function watchModal(modal) {
    if (modal.dataset.modalWatched) return;
    modal.dataset.modalWatched = "1";
    const observer = new MutationObserver(() => {
        if (modal.classList.contains("show")) {
            onOpen(modal);
        } else {
            onClose(modal);
        }
    });
    observer.observe(modal, { attributes: true, attributeFilter: ["class"] });
    // Если модалка уже открыта в момент подключения наблюдателя
    // (например, show выставили синхронно сразу после append) — сразу
    // активируем её, иначе Escape не будет работать до следующего toggle.
    if (modal.classList.contains("show")) onOpen(modal);
}

document.querySelectorAll(".modal").forEach(watchModal);

/* Наблюдаем за динамически добавленными .modal (например, модалка хоткеев) */
new MutationObserver((mutations) => {
    for (const m of mutations) {
        m.addedNodes.forEach((node) => {
            if (!(node instanceof HTMLElement)) return;
            if (node.classList?.contains("modal")) watchModal(node);
            node.querySelectorAll?.(".modal").forEach(watchModal);
        });
    }
}).observe(document.body, { childList: true, subtree: true });
