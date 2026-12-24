/**
 * Upload to the media library: an XHR with transfer progress, then polling of
 * the batch until every file has arrived, failed or turned out to be a
 * duplicate (with QUEUE_CONNECTION=sync the first poll already has everything).
 */
import { csrfToken, request } from "./http.js";
import { formatBytes, pluralize } from "./format.js";

const POLL_WINDOW_MS = 3 * 60 * 1000;
const POLL_FIRST_DELAY_MS = 500;
const POLL_MAX_DELAY_MS = 10_000;

export const uploadUrl = () =>
    document.querySelector('meta[name="media-upload-url"]')?.content ?? "";
const pollUrl = () =>
    document.querySelector('meta[name="media-poll-url"]')?.content ?? "";

/** Client-side mirror of App\Support\Media\UploadRules; the server decides. */
export function checkFiles(files, rules) {
    const errors = [];
    if (files.length > rules.max_files) {
        errors.push(
            `Можно загрузить не более ${rules.max_files} ${pluralize(rules.max_files, "файла", "файлов", "файлов")} за раз, выбрано ${files.length}.`,
        );
    }
    const allowed = new Set(rules.extensions.map((ext) => ext.toLowerCase()));
    for (const file of files) {
        const ext = file.name.includes(".")
            ? file.name.split(".").pop().toLowerCase()
            : "";
        if (!allowed.has(ext)) {
            errors.push(
                `«${file.name}»: недопустимый формат${ext ? ` .${ext}` : ""}.`,
            );
        } else if (file.size > rules.max_size_kb * 1024) {
            errors.push(
                `«${file.name}»: ${formatBytes(file.size)}, допустимо не больше ${formatBytes(rules.max_size_kb * 1024)}.`,
            );
        }
    }
    return errors;
}

function send(url, formData, onProgress) {
    return new Promise((resolve, reject) => {
        const xhr = new XMLHttpRequest();
        xhr.open("POST", url);
        xhr.setRequestHeader("Accept", "application/json");
        xhr.setRequestHeader("X-Requested-With", "XMLHttpRequest");
        xhr.setRequestHeader("X-CSRF-TOKEN", csrfToken());
        xhr.upload.onprogress = (event) => {
            if (event.lengthComputable) {
                onProgress(Math.round((event.loaded / event.total) * 100));
            }
        };
        xhr.onload = () => {
            let data = null;
            try {
                data = JSON.parse(xhr.responseText);
            } catch {
                // An HTML error page: the status alone is reported.
            }
            if (xhr.status === 401 || xhr.status === 419) {
                document.dispatchEvent(
                    new CustomEvent("admin:session-expired"),
                );
            }
            if (xhr.status >= 200 && xhr.status < 300 && data) {
                resolve(data);
                return;
            }
            const first = data?.errors
                ? Object.values(data.errors)[0]?.[0]
                : null;
            reject(
                new Error(
                    first ??
                        data?.message ??
                        "Проверьте размер и формат файлов и попробуйте снова.",
                ),
            );
        };
        xhr.onerror = () => reject(new Error("Нет связи с сервером."));
        xhr.send(formData);
    });
}

const wait = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

/**
 * @param {string} url Upload or replace endpoint
 * @param {FormData} formData
 * @param {{ onProgress?: (percent: number) => void, onProcessing?: () => void }} [hooks]
 * @returns {Promise<{ items: object[], failed: object[], duplicates: object[], pending: number }>}
 */
export async function uploadFiles(url, formData, hooks = {}) {
    const { queued, batch } = await send(
        url,
        formData,
        hooks.onProgress ?? (() => {}),
    );
    hooks.onProcessing?.();

    const deadline = Date.now() + POLL_WINDOW_MS;
    let delay = POLL_FIRST_DELAY_MS;
    let result = { items: [], failed: [], duplicates: [] };
    let done = 0;

    while (done < queued && Date.now() + delay < deadline) {
        await wait(delay);
        delay = Math.min(Math.round(delay * 1.5), POLL_MAX_DELAY_MS);
        try {
            result = await request(
                `${pollUrl()}?batch=${encodeURIComponent(batch)}`,
            );
        } catch (error) {
            if (error.status === 401 || error.status === 419) throw error;
            continue; // a network error: try on the next tick
        }
        done =
            result.items.length +
            result.failed.length +
            result.duplicates.length;
    }

    return { ...result, pending: Math.max(0, queued - done) };
}

/** A message about files that did not make it, or null. */
export function uploadProblems({ failed, duplicates, pending }) {
    const parts = [];
    if (failed.length) {
        parts.push(
            `Не обработаны: ${failed.map((file) => `«${file.name}»: ${file.error}`).join("; ")}.`,
        );
    }
    if (duplicates.length) {
        parts.push(
            `Уже есть в медиатеке: ${duplicates.map((file) => `«${file.name}»`).join(", ")}.`,
        );
    }
    if (pending) {
        parts.push(
            "Часть файлов ещё обрабатывается — обновите страницу позже.",
        );
    }
    return parts.length ? parts.join(" ") : null;
}
