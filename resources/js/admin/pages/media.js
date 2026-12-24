/**
 * Media library: upload (button and drag and drop), the file drawer with
 * crop, focal point and replacement, lightbox, grid/list view, sorting and
 * moving files by dragging them onto a folder.
 *
 * Changes are ordinary form submits; the page reloads with a flash message.
 * The open file is kept in ?file=id, so its drawer reopens after the reload.
 */
import Cropper from "cropperjs";
import "cropperjs/dist/cropper.css";
import { escapeHtml, hiddenInput } from "../lib/dom.js";
import { formatBytes } from "../lib/format.js";
import { request } from "../lib/http.js";
import { showToast } from "../lib/toast.js";
import { checkFiles, uploadFiles, uploadProblems } from "../lib/upload.js";
import { renderIcons } from "../lib/icons.js";

const root = document.querySelector("[data-media-library]");
const FLASH_KEY = "admin.media.flash";
const VIEW_KEY = "admin.media.view";
const TYPES = {
    image: "Фото",
    video: "Видео",
    audio: "Аудио",
    document: "Документ",
    other: "Файл",
};

// Result of a finished upload, shown after the reload.
try {
    const saved = JSON.parse(sessionStorage.getItem(FLASH_KEY) || "null");
    sessionStorage.removeItem(FLASH_KEY);
    if (saved) {
        showToast(saved.text, saved.type, { sticky: saved.type !== "success" });
    }
} catch {
    // Without storage the message is lost; the list still shows the files.
}

function reloadWith(text, type = "success") {
    try {
        sessionStorage.setItem(FLASH_KEY, JSON.stringify({ text, type }));
    } catch {
        // See above.
    }
    document.dispatchEvent(new CustomEvent("admin:leaving"));
    location.reload();
}

function setParam(name, value) {
    const url = new URL(location.href);
    if (value === null) url.searchParams.delete(name);
    else url.searchParams.set(name, value);
    history.replaceState(null, "", url);
}

if (root) {
    const rules = JSON.parse(root.dataset.rules);
    setupView();
    setupSort();
    setupUpload(rules);
    setupDrawer(rules);
    setupLightbox();
    setupFolders();
}

function setupView() {
    const items = root.querySelector("[data-media-items]");
    const buttons = root.querySelectorAll("[data-view]");
    const apply = (view) => {
        items?.classList.toggle("is-list", view === "list");
        buttons.forEach((button) =>
            button.setAttribute(
                "aria-pressed",
                String(button.dataset.view === view),
            ),
        );
    };
    let view = "grid";
    try {
        view = localStorage.getItem(VIEW_KEY) === "list" ? "list" : "grid";
    } catch {
        // Storage may be blocked: the grid is the default.
    }
    buttons.forEach((button) =>
        button.addEventListener("click", () => {
            apply(button.dataset.view);
            try {
                localStorage.setItem(VIEW_KEY, button.dataset.view);
            } catch {
                // The view then lasts until the page is left.
            }
        }),
    );
    apply(view);
}

// One "sort" choice sets both query parameters of the list.
function setupSort() {
    const select = root.querySelector("[data-sort-select]");
    select?.addEventListener("change", () => {
        const form = select.form;
        const [sort, direction] = select.value.split(":");
        Object.entries({ sort, direction }).forEach(([name, value]) => {
            const input =
                form.querySelector(`input[name="${name}"]`) ??
                form.appendChild(hiddenInput(name, value));
            input.value = value;
        });
        form.requestSubmit();
    });
}

function setupUpload(rules) {
    const url = root.dataset.uploadUrl;
    if (!url) return;

    const input = document.querySelector("[data-upload-input]");
    const status = root.querySelector("[data-upload-status]");
    const text = root.querySelector("[data-upload-text]");
    const progress = root.querySelector("[data-upload-progress]");
    const overlay = root.querySelector("[data-drop-overlay]");
    let busy = false;

    const upload = async (files) => {
        if (files.length === 0 || busy) return;
        const errors = checkFiles(files, rules);
        if (errors.length) {
            showToast(errors.join(" "), "error", { sticky: true });
            return;
        }
        const data = new FormData();
        files.forEach((file) => data.append("media[]", file));
        if (root.dataset.folder) data.append("folder", root.dataset.folder);

        busy = true;
        status.hidden = false;
        try {
            const result = await uploadFiles(url, data, {
                onProgress: (percent) => {
                    text.textContent = `Загрузка: ${percent}%`;
                    progress.value = percent;
                },
                onProcessing: () => {
                    text.textContent = "Обработка файлов…";
                    progress.removeAttribute("value");
                },
            });
            const problem = uploadProblems(result);
            reloadWith(
                problem ?? `Загружено файлов: ${result.items.length}`,
                problem ? "warning" : "success",
            );
        } catch (error) {
            status.hidden = true;
            showToast(error.message, "error", { sticky: true });
        } finally {
            busy = false;
        }
    };

    const pick = () => {
        const files = Array.from(input.files);
        input.value = "";
        upload(files);
    };
    input.addEventListener("change", pick);
    // Files chosen before this module loaded (slow network).
    pick();

    // Files from the desktop, not the cards being moved between folders.
    const isFileDrag = (event) => event.dataTransfer?.types.includes("Files");
    let depth = 0;
    document.addEventListener("dragenter", (event) => {
        if (!isFileDrag(event)) return;
        depth += 1;
        overlay.hidden = false;
    });
    document.addEventListener("dragleave", (event) => {
        if (!isFileDrag(event)) return;
        depth = Math.max(0, depth - 1);
        overlay.hidden = depth === 0;
    });
    document.addEventListener("dragover", (event) => {
        if (isFileDrag(event)) event.preventDefault();
    });
    document.addEventListener("drop", (event) => {
        if (!isFileDrag(event)) return;
        event.preventDefault();
        depth = 0;
        overlay.hidden = true;
        upload(Array.from(event.dataTransfer.files));
    });
}

function setupDrawer(rules) {
    const drawer = document.getElementById("media-drawer");
    const formatDate = new Intl.DateTimeFormat("ru-RU", {
        dateStyle: "medium",
        timeStyle: "short",
        timeZone: root.dataset.timezone || undefined,
    });
    const date = (iso) => (iso ? formatDate.format(new Date(iso)) : "—");
    const set = (name, value) => {
        drawer
            .querySelectorAll(`[data-file="${name}"]`)
            .forEach((el) => (el.textContent = value || "—"));
    };
    const withId = (url, id) => url.replace("__ID__", id);
    const status = drawer.querySelector("[data-drawer-status]");
    let file = null;
    let sequence = 0;

    const fill = (details) => {
        file = details;
        const title = details.original_name || details.filename;
        set("name", title);
        set(
            "type",
            `${TYPES[details.type] ?? "Файл"} · ${details.mime_type ?? "—"}`,
        );
        set("size", formatBytes(details.size));
        const dimensions = details.dimensions;
        drawer.querySelector('[data-row="dimensions"]').hidden = !dimensions;
        set(
            "dimensions",
            dimensions ? `${dimensions.width} × ${dimensions.height} px` : "",
        );
        set("creator", details.creator_name);
        set("created", date(details.created_at));
        drawer.querySelector('[data-row="editor"]').hidden =
            !details.editor_name;
        set("editor", `${details.editor_name} · ${date(details.updated_at)}`);
        const absolute = new URL(details.url, location.origin).href;
        set("url", absolute);
        set("folder", details.folder);
        set("alt", details.alt);

        const preview = drawer.querySelector("[data-preview]");
        preview.innerHTML =
            details.type === "image"
                ? `<img src="${escapeHtml(details.thumb_url)}" alt="${escapeHtml(details.alt || title)}">`
                : `<i data-feather="file"></i>`;
        renderIcons();

        drawer.querySelector("[data-file-link]").href = details.url;
        drawer.querySelector("[data-copy-url]").dataset.text = absolute;
        drawer
            .querySelectorAll("[data-image-only]")
            .forEach((el) => (el.hidden = details.type !== "image"));

        const places = drawer.querySelector("[data-places]");
        places.hidden = !details.places?.length;
        drawer.querySelector("[data-places-list]").innerHTML = (
            details.places ?? []
        )
            .map((place) => {
                const name = place.title || (place.url ? "открыть" : "");
                const link =
                    place.url && name
                        ? ` — <a href="${escapeHtml(place.url)}">${escapeHtml(name)}</a>`
                        : name
                          ? ` — ${escapeHtml(name)}`
                          : "";
                return `<li>${escapeHtml(place.label)}${link}</li>`;
            })
            .join("");

        document.querySelectorAll("form[data-url]").forEach((form) => {
            form.action = withId(form.dataset.url, details.id);
        });
        const meta = drawer.querySelector("[data-meta-form]");
        if (meta) {
            meta.elements.original_name.value = title;
            meta.elements.alt.value = details.alt ?? "";
            meta.elements.folder.value = details.folder ?? "";
            meta.elements._file.value = details.id;

            // What was typed before the server refused the save.
            const old = JSON.parse(meta.dataset.old ?? "null");
            if (old && String(old.id) === String(details.id)) {
                ["original_name", "alt", "folder"].forEach((name) => {
                    meta.elements[name].value = old[name] ?? "";
                });
                delete meta.dataset.old;
            }
        }
    };

    const open = async (id) => {
        const current = ++sequence;
        file = null;
        drawer.classList.add("is-loading");
        drawer.hidden = false;
        document.body.classList.add("drawer-open");
        status.textContent = "Загрузка сведений…";
        setParam("file", id);
        try {
            const details = await request(withId(root.dataset.showUrl, id));
            if (current !== sequence) return;
            fill(details);
            drawer.classList.remove("is-loading");
            status.textContent = "";
        } catch (error) {
            if (current !== sequence) return;
            close();
            showToast(error.message, "error");
        }
    };

    const close = () => {
        sequence += 1;
        file = null;
        drawer.hidden = true;
        document.body.classList.remove("drawer-open");
        setParam("file", null);
    };

    root.addEventListener("click", (event) => {
        const opener = event.target.closest("[data-open-file]");
        if (opener) open(opener.dataset.openFile);
    });
    drawer.addEventListener("click", (event) => {
        if (
            event.target === drawer ||
            event.target.closest("[data-drawer-close]")
        ) {
            close();
        }
    });
    document.addEventListener("keydown", (event) => {
        if (
            event.key === "Escape" &&
            !drawer.hidden &&
            !document.querySelector(".modal.show")
        ) {
            close();
        }
    });

    // The deleted file must not be reopened after the redirect.
    drawer
        .querySelector("[data-delete-form]")
        ?.addEventListener("submit", (event) => {
            if (!event.defaultPrevented) setParam("file", null);
        });

    const replace = drawer.querySelector("[data-replace-input]");
    replace?.addEventListener("change", async () => {
        const next = replace.files[0];
        replace.value = "";
        if (!next || !file) return;
        const errors = checkFiles([next], { ...rules, max_files: 1 });
        if (errors.length) {
            showToast(errors.join(" "), "error");
            return;
        }
        const data = new FormData();
        data.append("file", next);
        try {
            const result = await uploadFiles(
                withId(replace.dataset.url, file.id),
                data,
                {
                    onProgress: (percent) =>
                        (status.textContent = `Загрузка: ${percent}%`),
                    onProcessing: () =>
                        (status.textContent = "Обработка файла…"),
                },
            );
            const problem = uploadProblems(result);
            reloadWith(
                problem ?? "Файл заменён",
                problem ? "warning" : "success",
            );
        } catch (error) {
            status.textContent = "";
            showToast(error.message, "error", { sticky: true });
        }
    });

    setupCrop(() => file, withId);
    setupFocal(() => file);

    const initial = new URL(location.href).searchParams.get("file");
    if (initial && /^\d+$/.test(initial)) open(initial);
}

function setupCrop(currentFile, withId) {
    const modal = document.getElementById("crop-modal");
    if (!modal) return;
    const image = modal.querySelector("[data-crop-image]");
    const save = modal.querySelector("[data-crop-save]");
    const chips = modal.querySelectorAll("[data-aspect]");
    let cropper = null;

    const destroy = () => {
        cropper?.destroy();
        cropper = null;
    };
    new MutationObserver(() => {
        if (!modal.classList.contains("show")) destroy();
    }).observe(modal, { attributes: true, attributeFilter: ["class"] });

    document.querySelector("[data-crop-open]").addEventListener("click", () => {
        const file = currentFile();
        if (!file) return;
        destroy();
        chips.forEach((chip) =>
            chip.classList.toggle("is-active", chip.dataset.aspect === "NaN"),
        );
        image.src = file.url;
        modal.classList.add("show");
        image.decode().then(
            () => {
                // checkOrientation and checkCrossOrigin would refetch the file,
                // which the CSP or a media disk without CORS would refuse.
                cropper = new Cropper(image, {
                    viewMode: 1,
                    autoCropArea: 0.8,
                    checkCrossOrigin: false,
                    checkOrientation: false,
                    zoomable: false,
                });
            },
            () => {
                modal.classList.remove("show");
                showToast("Не удалось загрузить изображение", "error");
            },
        );
    });

    chips.forEach((chip) =>
        chip.addEventListener("click", () => {
            chips.forEach((other) =>
                other.classList.toggle("is-active", other === chip),
            );
            cropper?.setAspectRatio(Number(chip.dataset.aspect));
        }),
    );

    save.addEventListener("click", async () => {
        const file = currentFile();
        if (!cropper || !file) return;
        const data = cropper.getData();
        const { naturalWidth, naturalHeight } = cropper.getImageData();
        const clamp = (value) => Math.min(1, Math.max(0, value));
        const x = clamp(data.x / naturalWidth);
        const y = clamp(data.y / naturalHeight);
        save.disabled = true;
        try {
            await request(withId(save.dataset.url, file.id), {
                method: "POST",
                body: {
                    x,
                    y,
                    width: Math.min(1 - x, data.width / naturalWidth),
                    height: Math.min(1 - y, data.height / naturalHeight),
                },
            });
            reloadWith("Изображение обрезано");
        } catch (error) {
            showToast(error.message, "error");
            save.disabled = false;
        }
    });
}

function setupFocal(currentFile) {
    const modal = document.getElementById("focal-modal");
    if (!modal) return;
    const form = modal.querySelector("[data-focal-form]");
    const stage = modal.querySelector("[data-focal-stage]");
    const dot = modal.querySelector("[data-focal-dot]");
    let point = null;

    const paint = () => {
        dot.hidden = !point;
        if (point) {
            dot.style.left = `${point.x * 100}%`;
            dot.style.top = `${point.y * 100}%`;
        }
        form.elements.focal_x.value = point ? point.x.toFixed(4) : "";
        form.elements.focal_y.value = point ? point.y.toFixed(4) : "";
    };
    const clamp = (value) => Math.min(1, Math.max(0, value));

    document
        .querySelector("[data-focal-open]")
        .addEventListener("click", () => {
            const file = currentFile();
            if (!file) return;
            stage.querySelector("img").src = file.url;
            point =
                file.focal_x != null && file.focal_y != null
                    ? { x: file.focal_x, y: file.focal_y }
                    : null;
            paint();
            modal.classList.add("show");
        });

    stage.addEventListener("click", (event) => {
        const rect = stage.getBoundingClientRect();
        point = {
            x: clamp((event.clientX - rect.left) / rect.width),
            y: clamp((event.clientY - rect.top) / rect.height),
        };
        paint();
    });

    stage.addEventListener("keydown", (event) => {
        const step = event.shiftKey ? 0.1 : 0.01;
        const delta = {
            ArrowLeft: [-step, 0],
            ArrowRight: [step, 0],
            ArrowUp: [0, -step],
            ArrowDown: [0, step],
        }[event.key];
        if (!delta) return;
        event.preventDefault();
        const from = point ?? { x: 0.5, y: 0.5 };
        point = { x: clamp(from.x + delta[0]), y: clamp(from.y + delta[1]) };
        paint();
    });

    modal.querySelector("[data-focal-clear]").addEventListener("click", () => {
        point = null;
        paint();
    });
}

function setupLightbox() {
    const box = document.getElementById("lightbox");
    const image = box.querySelector("img");
    const caption = box.querySelector("figcaption");
    const items = Array.from(root.querySelectorAll("[data-lightbox]"));
    let index = 0;

    const show = (next) => {
        index = (next + items.length) % items.length;
        const item = items[index];
        image.src = item.dataset.lightbox;
        image.alt = item.dataset.caption;
        caption.textContent = item.dataset.caption;
        box.querySelectorAll(".lightbox-nav").forEach(
            (button) => (button.hidden = items.length < 2),
        );
        box.classList.add("show");
    };

    items.forEach((item, i) => item.addEventListener("click", () => show(i)));
    box.querySelector(".lightbox-prev").addEventListener("click", () =>
        show(index - 1),
    );
    box.querySelector(".lightbox-next").addEventListener("click", () =>
        show(index + 1),
    );
    document.addEventListener("keydown", (event) => {
        if (!box.classList.contains("show")) return;
        if (event.key === "ArrowLeft") show(index - 1);
        if (event.key === "ArrowRight") show(index + 1);
    });
}

function setupFolders() {
    const rename = document.getElementById("rename-folder-modal");

    root.addEventListener("click", (event) => {
        const button = event.target.closest("[data-rename-folder]");
        if (!button || !rename) return;
        rename.querySelector("[data-rename-path]").value =
            button.dataset.renameFolder;
        // Renaming the open folder keeps it open under the new name.
        rename.querySelector("[data-rename-open]").value =
            button.dataset.renameFolder === root.dataset.folder ? "1" : "0";
        rename.querySelector('input[name="name"]').value = button.dataset.name;
        rename.classList.add("show");
        rename.querySelector('input[name="name"]').focus();
    });

    const form = document.querySelector("[data-drop-form]");
    if (!form) return;
    const TYPE = "application/x-media-ids";

    root.addEventListener("dragstart", (event) => {
        const card = event.target.closest?.(".media-card[data-id]");
        if (!card) return;
        const checked = Array.from(
            root.querySelectorAll(".row-check:checked"),
            (box) => box.value,
        );
        const ids = checked.includes(card.dataset.id)
            ? checked
            : [card.dataset.id];
        event.dataTransfer.setData(TYPE, JSON.stringify(ids));
        event.dataTransfer.effectAllowed = "move";
    });

    const target = (event) => {
        if (!event.dataTransfer.types.includes(TYPE)) return null;
        return event.target.closest("[data-drop-folder]");
    };
    root.addEventListener("dragover", (event) => {
        const folder = target(event);
        if (!folder) return;
        event.preventDefault();
        folder.classList.add("drag-over");
    });
    root.addEventListener("dragleave", (event) => {
        event.target
            .closest?.("[data-drop-folder]")
            ?.classList.remove("drag-over");
    });
    root.addEventListener("drop", (event) => {
        const folder = target(event);
        if (!folder) return;
        event.preventDefault();
        form.elements.target.value = folder.dataset.dropFolder;
        JSON.parse(event.dataTransfer.getData(TYPE)).forEach((id) =>
            form.appendChild(hiddenInput("ids[]", id)),
        );
        form.requestSubmit();
    });
}
