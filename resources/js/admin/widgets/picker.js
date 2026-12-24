/**
 * Media library picker: search, pages, upload, choice of one file.
 *
 *   const file = await pickMedia({ type: "image", title: "Обложка" });
 *
 * Returns the MediaResource of the chosen file or null.
 */
import { escapeHtml } from "../lib/dom.js";
import { request } from "../lib/http.js";
import {
    checkFiles,
    uploadFiles,
    uploadProblems,
    uploadUrl,
} from "../lib/upload.js";
import { showToast } from "../lib/toast.js";

const ICONS = { video: "film", audio: "music", document: "file-text" };

export function pickMedia({ type = "", title = "Медиатека" } = {}) {
    const browseUrl = document.querySelector(
        'meta[name="media-browse-url"]',
    )?.content;
    if (!browseUrl) return Promise.resolve(null);

    const modal = document.createElement("div");
    modal.className = "modal";
    modal.setAttribute("role", "dialog");
    modal.setAttribute("aria-modal", "true");
    modal.setAttribute("aria-label", title);
    modal.innerHTML = `
        <div class="modal-content modal-wide media-picker">
            <div class="modal-header"><h3 class="modal-title">${escapeHtml(title)}</h3></div>
            <div class="modal-body">
                <div class="media-picker-toolbar">
                    <input type="search" class="media-picker-search" placeholder="Поиск по имени файла" aria-label="Поиск по имени файла">
                    <label class="btn btn-secondary btn-sm" hidden>
                        <i data-feather="upload" aria-hidden="true"></i> Загрузить
                        <input type="file" class="sr-only">
                    </label>
                </div>
                <p class="media-picker-status" role="status"></p>
                <div class="media-grid" data-grid></div>
                <div class="media-picker-pages">
                    <button type="button" class="btn btn-secondary btn-sm" data-prev>‹ Назад</button>
                    <span data-page></span>
                    <button type="button" class="btn btn-secondary btn-sm" data-next>Вперёд ›</button>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-cancel>Отмена</button>
                <button type="button" class="btn btn-primary" data-ok disabled>Выбрать</button>
            </div>
        </div>`;
    document.body.appendChild(modal);

    const grid = modal.querySelector("[data-grid]");
    const status = modal.querySelector(".media-picker-status");
    const search = modal.querySelector(".media-picker-search");
    const pages = modal.querySelector(".media-picker-pages");
    const ok = modal.querySelector("[data-ok]");
    const uploadButton = modal.querySelector("label");
    const fileInput = modal.querySelector('input[type="file"]');

    let items = [];
    let selected = null;
    let page = 1;
    let lastPage = 1;
    let rules = null;
    let sequence = 0;
    let timer;

    const render = () => {
        grid.innerHTML = items
            .map(
                (item) => `
            <button type="button" class="media-card ${selected?.id === item.id ? "is-selected" : ""}" data-id="${item.id}" aria-pressed="${selected?.id === item.id}">
                <span class="media-card-thumb">${
                    item.type === "image"
                        ? `<img src="${escapeHtml(item.thumb_url)}" alt="" loading="lazy">`
                        : `<i data-feather="${ICONS[item.type] ?? "file"}" aria-hidden="true"></i>`
                }</span>
                <span class="media-card-name">${escapeHtml(item.original_name)}</span>
            </button>`,
            )
            .join("");
        status.textContent = items.length ? "" : "Файлы не найдены";
        pages.hidden = lastPage <= 1;
        modal.querySelector("[data-page]").textContent =
            `${page} / ${lastPage}`;
        modal.querySelector("[data-prev]").disabled = page <= 1;
        modal.querySelector("[data-next]").disabled = page >= lastPage;
        ok.disabled = !selected;
    };

    const load = async () => {
        const current = ++sequence;
        const query = new URLSearchParams({ page });
        if (type) query.set("type", type);
        if (search.value.trim()) query.set("search", search.value.trim());
        status.textContent = "Загрузка…";
        try {
            const data = await request(`${browseUrl}?${query}`);
            if (current !== sequence) return;
            items = data.data;
            page = data.current_page;
            lastPage = data.last_page;
            rules = data.upload;
            uploadButton.hidden = !rules;
            if (rules) {
                fileInput.accept = rules.extensions
                    .map((ext) => `.${ext}`)
                    .join(",");
            }
            render();
        } catch (error) {
            if (current === sequence) status.textContent = error.message;
        }
    };

    const upload = async () => {
        const files = Array.from(fileInput.files);
        fileInput.value = "";
        if (files.length === 0) return;
        const errors = checkFiles(files, rules);
        if (errors.length) {
            showToast(errors.join(" "), "error");
            return;
        }
        const data = new FormData();
        files.forEach((file) => data.append("media[]", file));
        try {
            const result = await uploadFiles(uploadUrl(), data, {
                onProgress: (percent) =>
                    (status.textContent = `Загрузка: ${percent}%`),
                onProcessing: () => (status.textContent = "Обработка файла…"),
            });
            const problem = uploadProblems(result);
            if (problem) showToast(problem, "warning", { sticky: true });
            const uploaded = result.items[0];
            const existing = result.duplicates[0]?.existing_id;
            search.value = "";
            page = 1;
            await load();
            selected =
                uploaded ??
                items.find((item) => item.id === existing) ??
                selected;
            if (uploaded && !items.some((item) => item.id === uploaded.id)) {
                items.unshift(uploaded);
            }
            render();
        } catch (error) {
            status.textContent = "";
            showToast(error.message, "error");
        }
    };

    return new Promise((resolve) => {
        let done = false;
        const finish = (value) => {
            if (done) return;
            done = true;
            observer.disconnect();
            modal.classList.remove("show");
            setTimeout(() => modal.remove(), 300);
            resolve(value);
        };
        const observer = new MutationObserver(() => {
            if (!modal.classList.contains("show")) finish(null);
        });

        grid.addEventListener("click", (event) => {
            const card = event.target.closest("[data-id]");
            if (!card) return;
            selected = items.find(
                (item) => item.id === Number(card.dataset.id),
            );
            render();
        });
        grid.addEventListener("dblclick", (event) => {
            if (event.target.closest("[data-id]") && selected) finish(selected);
        });
        search.addEventListener("input", () => {
            clearTimeout(timer);
            timer = setTimeout(() => {
                page = 1;
                load();
            }, 300);
        });
        search.addEventListener("keydown", (event) => {
            if (event.key === "Enter") event.preventDefault();
        });
        fileInput.addEventListener("change", upload);
        modal.querySelector("[data-prev]").addEventListener("click", () => {
            page -= 1;
            load();
        });
        modal.querySelector("[data-next]").addEventListener("click", () => {
            page += 1;
            load();
        });
        modal
            .querySelector("[data-cancel]")
            .addEventListener("click", () => finish(null));
        ok.addEventListener("click", () => finish(selected));

        requestAnimationFrame(() => {
            modal.classList.add("show");
            observer.observe(modal, {
                attributes: true,
                attributeFilter: ["class"],
            });
            load();
        });
    });
}
