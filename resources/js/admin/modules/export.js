/** Export dialog: the checked columns go as one "columns" parameter. */

document.querySelectorAll("form[data-export]").forEach((form) => {
    form.addEventListener("submit", (event) => {
        const checked = Array.from(
            form.querySelectorAll("[data-export-column]:checked"),
        ).map((input) => input.value);

        if (checked.length === 0) {
            event.preventDefault();
            return;
        }
        form.elements.columns.value = checked.join(",");
        form.closest(".modal").classList.remove("show");
    });
});
