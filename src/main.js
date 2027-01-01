// Entry point for site JS, loaded on every page. Build with `npm run build:js`.

// Remember the country a visitor picks (a card or suggestion on "/", or the header switcher), so "/" can offer it
// next time. Kept in localStorage, not a cookie, and never sent to the server. The privacy page says so: keep the two
// in step. The reading side is includes/country-detect.php.
document.addEventListener("click", function (event) {
    const link = event.target.closest("[data-country-choice]");
    if (!link) return;
    try {
        localStorage.setItem("ffl-country", link.getAttribute("data-country-choice"));
    } catch (e) {
        // Storage blocked (some private modes): the link still works, there is just nothing to remember.
    }
});

// Wide tables (.scroll-table): when one is wider than its box, say so above it, and let keyboard users focus the box
// and scroll it with the arrow keys. Checked again whenever the box changes size (rotation, fonts loading).
document.querySelectorAll(".scroll-table").forEach(function (box) {
    const hint = document.createElement("p");
    hint.className = "text-xs opacity-70 mb-1 print:hidden";
    hint.textContent = "Scroll the table sideways to see more.";
    hint.hidden = true;
    box.before(hint);

    new ResizeObserver(function () {
        const overflows = box.scrollWidth > box.clientWidth + 1;
        hint.hidden = !overflows;
        if (overflows) {
            box.tabIndex = 0;
            box.setAttribute("role", "region");
            box.setAttribute("aria-label", "Table, scrolls sideways");
        } else {
            ["tabindex", "role", "aria-label"].forEach(function (name) { box.removeAttribute(name); });
        }
    }).observe(box);
});
