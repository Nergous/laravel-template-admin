/**
 * Rich text field: Quill over the textarea plus a raw HTML mode.
 *
 * Quill keeps a limited set of markup. Content with tables, figures, anchors and
 * the like stays in HTML mode; switching it to the visual mode asks first. The
 * server sanitizes the saved HTML (App\Support\Html\HtmlSanitizer).
 */
import Quill from "quill";
import "quill/dist/quill.snow.css";
import { confirmDialog } from "../modules/confirm.js";
import { pickMedia } from "./picker.js";

// Tags the visual mode would lose.
const UNSUPPORTED =
    /<(table|figure|figcaption|hr|div|small|caption)\b|<a\b[^>]*\bname\s*=/i;

const TOOLBAR = [
    [{ header: [2, 3, 4, false] }],
    ["bold", "italic", "underline", "strike"],
    [{ script: "sub" }, { script: "super" }],
    [{ list: "ordered" }, { list: "bullet" }],
    ["blockquote", "code-block"],
    ["link"],
    ["clean"],
];

const TITLES = {
    ".ql-bold": "Жирный (Ctrl+B)",
    ".ql-italic": "Курсив (Ctrl+I)",
    ".ql-underline": "Подчёркнутый (Ctrl+U)",
    ".ql-strike": "Зачёркнутый",
    '.ql-script[value="sub"]': "Подстрочный",
    '.ql-script[value="super"]': "Надстрочный",
    '.ql-list[value="ordered"]': "Нумерованный список",
    '.ql-list[value="bullet"]': "Маркированный список",
    ".ql-blockquote": "Цитата",
    ".ql-code-block": "Блок кода",
    ".ql-link": "Ссылка",
    ".ql-image": "Картинка из медиатеки",
    ".ql-clean": "Убрать форматирование",
};

document.querySelectorAll("[data-editor]").forEach((root) => {
    const textarea = root.querySelector("textarea");
    const withMedia = root.dataset.media !== undefined;
    const label = document
        .querySelector(`label[for="${textarea.id}"]`)
        ?.textContent.replace("*", "")
        .trim();

    const tabs = document.createElement("div");
    tabs.className = "html-editor-tabs";
    tabs.innerHTML = `
        <button type="button" data-mode="visual">Визуально</button>
        <button type="button" data-mode="html">HTML</button>`;
    const visual = document.createElement("div");
    visual.className = "html-editor-visual";
    const host = document.createElement("div");
    visual.appendChild(host);
    root.prepend(tabs, visual);

    const toolbar = withMedia
        ? [...TOOLBAR.slice(0, -2), ["link", "image"], ["clean"]]
        : TOOLBAR;

    const quill = new Quill(host, {
        theme: "snow",
        modules: {
            toolbar: {
                container: toolbar,
                handlers: withMedia
                    ? {
                          async image() {
                              const range = this.quill.getSelection(true);
                              const file = await pickMedia({ type: "image" });
                              if (!file) return;
                              this.quill.insertEmbed(
                                  range.index,
                                  "image",
                                  file.url,
                                  "user",
                              );
                              this.quill.setSelection(range.index + 1);
                          },
                      }
                    : {},
            },
        },
    });

    quill.root.setAttribute("role", "textbox");
    quill.root.setAttribute("aria-multiline", "true");
    if (label) quill.root.setAttribute("aria-label", label);
    Object.entries(TITLES).forEach(([selector, title]) => {
        visual.querySelectorAll(`.ql-toolbar ${selector}`).forEach((button) => {
            button.title = title;
            button.setAttribute("aria-label", title);
        });
    });

    let mode = null;
    let loading = false;

    const load = () => {
        loading = true;
        quill.setContents(
            quill.clipboard.convert({ html: textarea.value }),
            "silent",
        );
        loading = false;
    };

    const show = (next) => {
        mode = next;
        visual.hidden = next !== "visual";
        textarea.hidden = next !== "html";
        tabs.querySelectorAll("button").forEach((button) => {
            button.setAttribute(
                "aria-pressed",
                String(button.dataset.mode === next),
            );
        });
    };

    quill.on("text-change", () => {
        if (loading || mode !== "visual") return;
        textarea.value =
            quill.getLength() <= 1
                ? ""
                : // Quill 2 exports every space as &nbsp;, which would stop lines
                  // from wrapping on the site.
                  quill
                      .getSemanticHTML()
                      .replace(/&nbsp;/g, " ")
                      .trim();
        textarea.dispatchEvent(new Event("input", { bubbles: true }));
    });

    tabs.addEventListener("click", async (event) => {
        const next = event.target.dataset.mode;
        if (!next || next === mode) return;
        if (next === "visual") {
            if (
                UNSUPPORTED.test(textarea.value) &&
                !(await confirmDialog({
                    title: "Перейти в визуальный режим?",
                    message:
                        "Редактор не поддерживает часть разметки (таблицы, блоки, якоря) — после правки она пропадёт.",
                    label: "Перейти",
                }))
            ) {
                return;
            }
            load();
        }
        show(next);
    });

    if (UNSUPPORTED.test(textarea.value)) {
        show("html");
    } else {
        load();
        show("visual");
    }
});
