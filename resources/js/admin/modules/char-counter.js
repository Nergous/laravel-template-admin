/**
 * Счётчик символов.
 *
 *   <textarea name="foo"></textarea>
 *   <x-admin.forms.char-counter for="foo" :max="2000" />
 *
 * Для полей с редактором Quill (textarea скрыт) считаем видимый текст
 * редактора, а не HTML-разметку — сервер проверяет лимит так же.
 */
document.querySelectorAll(".char-counter").forEach(bind);

export function bind(counter) {
    const name = counter.dataset.counterFor;
    const target = document.querySelector(`[name="${name}"]`);
    if (!target) return;

    const currentEl = counter.querySelector(".char-counter-current");
    const max = counter.dataset.max ? Number(counter.dataset.max) : null;

    const quillRoot = () =>
        document.querySelector(`#quill-${target.id} .ql-editor`);

    const length = () => {
        const root = quillRoot();
        if (root) {
            // Как сервер (ValidatesPublication): strip_tags + trim — переносы между
            // абзацами не считаются, символы — по кодовым точкам (mb_strlen), а не UTF-16
            return [...root.textContent.trim()].length;
        }
        return [...target.value].length;
    };

    const update = () => {
        const len = length();
        currentEl.textContent = len;
        if (max) {
            counter.classList.toggle(
                "char-counter-warn",
                len > max * 0.9 && len <= max,
            );
            counter.classList.toggle("char-counter-over", len > max);
        }
    };

    update();
    target.addEventListener("input", update);

    // Quill инициализируется позже (контроллер страницы) — подписываемся, когда появится
    const attach = () => {
        const root = quillRoot();
        if (!root) return false;
        new MutationObserver(update).observe(root, {
            childList: true,
            subtree: true,
            characterData: true,
        });
        update();
        return true;
    };
    if (!attach()) {
        const obs = new MutationObserver(() => {
            if (attach()) obs.disconnect();
        });
        obs.observe(target.parentNode, { childList: true });
    }
}
