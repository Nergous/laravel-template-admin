/**
 * Плавающая кнопка «наверх», появляется после прокрутки 400px.
 */

const btn = document.createElement("button");
btn.type = "button";
btn.className = "scroll-to-top";
btn.setAttribute("aria-label", "Наверх");
btn.setAttribute("title", "Наверх");
btn.innerHTML = '<i data-feather="arrow-up" aria-hidden="true"></i>';
document.body.appendChild(btn);

btn.addEventListener("click", () => {
    window.scrollTo({ top: 0, behavior: "smooth" });
});

let ticking = false;
function onScroll() {
    if (ticking) return;
    ticking = true;
    requestAnimationFrame(() => {
        btn.classList.toggle("show", window.scrollY > 400);
        ticking = false;
    });
}

window.addEventListener("scroll", onScroll, { passive: true });
