/** A file field filled from the media library (x-admin.forms.media). */
import { pickMedia } from "./picker.js";

document.querySelectorAll("[data-media-field]").forEach((field) => {
    const input = field.querySelector('input[type="hidden"]');
    const preview = field.querySelector("[data-media-preview]");
    const choose = field.querySelector("[data-media-choose]");
    const remove = field.querySelector("[data-media-remove]");

    const set = (value, src) => {
        input.value = value;
        preview.querySelector("img").src = src;
        preview.hidden = !value;
        remove.hidden = !value;
        input.dispatchEvent(new Event("change", { bubbles: true }));
    };

    choose?.addEventListener("click", async () => {
        const file = await pickMedia({ type: field.dataset.type });
        if (!file) return;
        set(
            field.dataset.store === "id" ? file.id : file.url,
            file.thumb_url || file.url,
        );
    });

    remove?.addEventListener("click", () => set("", ""));
});
