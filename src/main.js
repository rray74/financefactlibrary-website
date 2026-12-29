// Entry point for site JS, loaded on every page. Build with `npm run build:js`.

// Remember the country a visitor picks (a card or suggestion on "/", or the header switcher), so "/" can offer it
// next time. Kept in localStorage, not a cookie, and never sent to the server. The privacy page says so: keep the two
// in step. The reading side is the inline script in public/index.php.
document.addEventListener("click", function (event) {
    const link = event.target.closest("[data-country-choice]");
    if (!link) return;
    try {
        localStorage.setItem("ffl-country", link.getAttribute("data-country-choice"));
    } catch (e) {
        // Storage blocked (some private modes): the link still works, there is just nothing to remember.
    }
});
