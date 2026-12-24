/**
 * Settings: tabs kept in ?tab= and a live preview of the accent color.
 */
const form = document.querySelector("form[data-settings]");

if (form) {
    const tabs = Array.from(form.querySelectorAll("[data-tab]"));
    const root = document.documentElement;
    const saved = root.dataset.accent;
    // A hidden input has no separate default value: remember it here.
    const media = Array.from(
        form.querySelectorAll('[data-media-field] input[type="hidden"]'),
        (input) => [input, input.value],
    );

    const open = (tab) => {
        tabs.forEach((item) => {
            const active = item === tab;
            item.setAttribute("aria-selected", String(active));
            item.tabIndex = active ? 0 : -1;
            document.getElementById(item.getAttribute("aria-controls")).hidden =
                !active;
        });
        const url = new URL(location.href);
        if (tab === tabs[0]) url.searchParams.delete("tab");
        else url.searchParams.set("tab", tab.dataset.tab);
        history.replaceState(null, "", url);
    };

    tabs.forEach((tab, index) => {
        tab.tabIndex = tab.getAttribute("aria-selected") === "true" ? 0 : -1;
        tab.addEventListener("click", () => open(tab));
        tab.addEventListener("keydown", (event) => {
            const step = { ArrowRight: 1, ArrowLeft: -1 }[event.key];
            if (!step) return;
            const next = tabs[(index + step + tabs.length) % tabs.length];
            open(next);
            next.focus();
        });
    });

    form.addEventListener("change", (event) => {
        if (event.target.name === "settings[appearance][accent]") {
            root.dataset.accent = event.target.value;
        }
    });

    form.addEventListener("reset", () => {
        root.dataset.accent = saved;
        // Media fields keep their value in a hidden input, which reset leaves as
        // it is: reload to drop such changes too.
        const changed = media.some(([input, value]) => input.value !== value);
        if (changed) {
            document.dispatchEvent(new CustomEvent("admin:leaving"));
            location.reload();
        }
    });
}
