/**
 * Idle session handling.
 *
 * The server extends the session only on requests, so:
 *  - while the user is active, a ping every few minutes keeps the session alive;
 *  - the countdown runs from the last request that reached the server;
 *  - a minute before the end a dialog offers to stay signed in;
 *  - an expired session is reported instead of failing silently.
 *
 * Without <meta name="session-lifetime"> ("remember me") nothing expires.
 */
import { request } from "../lib/http.js";

const lifetimeMinutes = parseInt(
    document.querySelector('meta[name="session-lifetime"]')?.content ?? "",
    10,
);
const pingUrl = document.querySelector(
    'meta[name="session-ping-url"]',
)?.content;

const lifetime = lifetimeMinutes * 60 * 1000;
const warnBefore = Math.min(60 * 1000, lifetime / 2);
const keepAliveEvery = Math.min(5 * 60 * 1000, lifetime / 3);

let lastContact = Date.now();
let lastActivity = Date.now();
let timer = null;

function dialog(id, title, text, button) {
    document.getElementById(id)?.remove();
    const el = document.createElement("div");
    el.id = id;
    el.className = "modal show";
    el.dataset.static = "";
    el.setAttribute("role", "alertdialog");
    el.setAttribute("aria-modal", "true");
    el.innerHTML = `
        <div class="modal-content">
            <div class="modal-header"><h3 class="modal-title">${title}</h3></div>
            <div class="modal-body"><p>${text}</p></div>
            <div class="modal-footer"><button type="button" class="btn btn-primary">${button}</button></div>
        </div>`;
    document.body.appendChild(el);
    return el;
}

function showExpired() {
    clearTimeout(timer);
    document.getElementById("session-warning")?.remove();
    if (document.getElementById("session-expired")) return;

    const el = dialog(
        "session-expired",
        "Сессия истекла",
        "Чтобы продолжить, войдите заново. Несохранённые изменения на странице пропадут.",
        "Войти заново",
    );
    el.querySelector("button").addEventListener("click", () => {
        document.dispatchEvent(new CustomEvent("admin:leaving"));
        window.location.reload();
    });
}

async function ping() {
    try {
        await request(pingUrl, { method: "POST" });
        lastContact = Date.now();
        document.getElementById("session-warning")?.remove();
        schedule();
    } catch {
        // 401/419 raise admin:session-expired; a network error is retried
        // by the next activity.
    }
}

function schedule() {
    clearTimeout(timer);
    const left = lifetime - (Date.now() - lastContact);
    timer = setTimeout(warn, Math.max(0, left - warnBefore));
}

function warn() {
    if (Date.now() - lastActivity < keepAliveEvery) {
        ping();
        return;
    }

    const el = dialog(
        "session-warning",
        "Сессия скоро завершится",
        "Вы давно не работали в панели. Сессия вот-вот завершится, и несохранённые изменения на странице пропадут.",
        "Продолжить работу",
    );
    el.querySelector("button").addEventListener("click", ping);

    // Another tab may have extended the session: ask the server, not the clock.
    timer = setTimeout(ping, warnBefore + 1000);
}

document.addEventListener("admin:session-expired", showExpired);

if (Number.isFinite(lifetime) && lifetime > 0 && pingUrl) {
    ["click", "keydown", "input", "scroll"].forEach((type) => {
        document.addEventListener(
            type,
            () => {
                lastActivity = Date.now();
                if (Date.now() - lastContact > keepAliveEvery) {
                    lastContact = Date.now();
                    ping();
                }
            },
            { passive: true, capture: true },
        );
    });
    schedule();
}
