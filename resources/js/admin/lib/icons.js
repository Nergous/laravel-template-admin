/**
 * Feather icons. Markup: <i data-feather="name"></i>. Icons added later (rows
 * built in JS, modals) are rendered by the observer; renderIcons() does it at
 * once.
 */
import feather from "feather-icons";

export function renderIcons() {
    feather.replace();
}

let scheduled = false;

new MutationObserver((mutations) => {
    if (scheduled) return;
    const added = mutations.some((mutation) =>
        Array.from(mutation.addedNodes).some(
            (node) =>
                node.nodeType === Node.ELEMENT_NODE &&
                (node.matches("i[data-feather]") ||
                    node.querySelector("i[data-feather]")),
        ),
    );
    if (!added) return;

    scheduled = true;
    requestAnimationFrame(() => {
        scheduled = false;
        renderIcons();
    });
}).observe(document.body, { childList: true, subtree: true });

renderIcons();
