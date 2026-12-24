/** A show/hide button next to every password field. */
import { renderIcons } from "../lib/icons.js";

document.querySelectorAll('.field input[type="password"]').forEach((input) => {
    const wrapper = document.createElement("div");
    wrapper.className = "password-input-wrapper";
    input.before(wrapper);
    wrapper.appendChild(input);

    const button = document.createElement("button");
    button.type = "button";
    button.className = "password-toggle";
    wrapper.appendChild(button);

    const paint = () => {
        const hidden = input.type === "password";
        button.setAttribute(
            "aria-label",
            hidden ? "Показать пароль" : "Скрыть пароль",
        );
        button.innerHTML = `<i data-feather="${hidden ? "eye" : "eye-off"}" aria-hidden="true"></i>`;
        renderIcons();
    };

    button.addEventListener("click", () => {
        input.type = input.type === "password" ? "text" : "password";
        paint();
    });
    paint();
});
