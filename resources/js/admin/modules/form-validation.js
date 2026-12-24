/**
 * Opens a collapsed <details> that holds an invalid field: otherwise the browser
 * cannot focus it and the form silently does not send.
 */
document.addEventListener(
    "invalid",
    (event) => {
        let details = event.target.closest?.("details");
        while (details) {
            details.open = true;
            details = details.parentElement?.closest("details") ?? null;
        }
    },
    true,
);
