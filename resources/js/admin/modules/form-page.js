/**
 * Form page helpers:
 *  - data-action="copy-text" data-text="…" copies to the clipboard;
 *  - sections with errors open and the page scrolls to the first one;
 *  - room is left for the floating save bar.
 */
import { registerAction } from "./action-handlers.js";
import { showToast } from "../lib/toast.js";

registerAction("copy-text", async (button) => {
    try {
        await navigator.clipboard.writeText(button.dataset.text);
        showToast("Скопировано");
    } catch {
        window.prompt("Скопируйте:", button.dataset.text);
    }
});

// <div data-visible-unchecked="is_active"> is shown while the checkbox is off.
document.querySelectorAll("[data-visible-unchecked]").forEach((block) => {
    const name = block.dataset.visibleUnchecked;
    const box = document.querySelector(
        `input[type="checkbox"][name="${name}"]`,
    );
    box?.addEventListener("change", () => {
        block.hidden = box.checked;
    });
});

// <div data-visible-changed="email"> is shown while the input differs from its
// data-original value.
document.querySelectorAll("[data-visible-changed]").forEach((block) => {
    const name = block.dataset.visibleChanged;
    const input = document.querySelector(
        `input[name="${name}"][data-original]`,
    );
    input?.addEventListener("input", () => {
        block.hidden = input.value.trim() === input.dataset.original;
    });
});

// <fieldset data-check-group>: the box in the legend switches the whole group.
document.querySelectorAll("[data-check-group]").forEach((group) => {
    const all = group.querySelector("[data-check-group-all]");
    const boxes = Array.from(
        group.querySelectorAll('input[type="checkbox"]'),
    ).filter((box) => box !== all);

    const paint = () => {
        const on = boxes.filter((box) => box.checked).length;
        all.checked = on > 0 && on === boxes.length;
        all.indeterminate = on > 0 && on < boxes.length;
    };

    group.addEventListener("change", (event) => {
        if (event.target === all) {
            boxes.forEach((box) => (box.checked = all.checked));
        }
        paint();
    });
    paint();
});

// Uniform random integer in [0, max): rejection sampling avoids the modulo bias.
function randomBelow(max) {
    const limit = Math.floor(0x100000000 / max) * max;
    const buffer = new Uint32Array(1);
    do crypto.getRandomValues(buffer);
    while (buffer[0] >= limit);
    return buffer[0] % max;
}

// Matches the password policy, without characters that are easy to confuse.
function generatePassword(length = 20) {
    const sets = [
        "ABCDEFGHJKMNPQRSTUVWXYZ",
        "abcdefghijkmnpqrstuvwxyz",
        "23456789",
        "!@#$%^&*-_=+?",
    ];
    const all = sets.join("");
    const chars = sets.flatMap((set) => [
        set[randomBelow(set.length)],
        set[randomBelow(set.length)],
    ]);
    while (chars.length < length) chars.push(all[randomBelow(all.length)]);
    // Shuffle so the guaranteed classes do not sit at the start.
    for (let i = chars.length - 1; i > 0; i -= 1) {
        const j = randomBelow(i + 1);
        [chars[i], chars[j]] = [chars[j], chars[i]];
    }
    return chars.join("");
}

registerAction("generate-password", async (button) => {
    const input = document.querySelector(button.dataset.target);
    input.value = generatePassword();
    input.type = "text"; // the generated password stays visible
    input.dispatchEvent(new Event("input", { bubbles: true }));
    try {
        await navigator.clipboard.writeText(input.value);
        showToast("Пароль сгенерирован и скопирован в буфер обмена");
    } catch {
        showToast("Пароль сгенерирован — скопируйте его из поля", "info");
    }
});

if (document.querySelector(".form-actions-bar")) {
    document.body.classList.add("has-form-actions-bar");
}

const firstError = document.querySelector(".field.has-error");
if (firstError) {
    let details = firstError.closest("details");
    while (details) {
        details.open = true;
        details = details.parentElement?.closest("details") ?? null;
    }
    setTimeout(() => {
        firstError.scrollIntoView({ behavior: "smooth", block: "center" });
        firstError
            .querySelector("input:not([type=hidden]), select, textarea")
            ?.focus({ preventScroll: true });
    }, 300);
}
