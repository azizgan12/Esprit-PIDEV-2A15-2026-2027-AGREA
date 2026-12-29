/* AGREA — pages of 8 for lists that are filtered or edited in the browser.
   Add data-paginate to the element whose children are the list items. */
(function () {
    "use strict";

    var SIZE = 8;

    function setup(box) {
        var nav = document.createElement("nav");
        nav.className = "pagination";
        nav.setAttribute("aria-label", "Pages");
        var anchor = box.tagName === "TBODY" ? box.closest("table") : box;
        if (box.tagName === "TBODY" && anchor.parentElement.matches(".users-table-container, .table-scroll")) {
            anchor = anchor.parentElement;
        }
        anchor.after(nav);

        function shown() {
            return Array.prototype.filter.call(box.children, function (item) { return !item.hidden; });
        }

        function pageOf(item) { return Math.floor(shown().indexOf(item) / SIZE) + 1; }

        var page = 1;
        var start = box.getAttribute("data-paginate-start");
        if (start === "last") page = Infinity;
        if (start === "active" && box.querySelector(":scope > .is-active")) {
            page = pageOf(box.querySelector(":scope > .is-active"));
        }

        function button(label, target) {
            var b = document.createElement("button");
            b.type = "button";
            b.textContent = label;
            b.addEventListener("click", function () { page = target; render(); });
            nav.appendChild(b);
        }

        function render() {
            var items = shown();
            var pages = Math.max(1, Math.ceil(items.length / SIZE));
            page = Math.min(Math.max(page, 1), pages);
            items.forEach(function (item, index) {
                item.classList.toggle("pg-off", Math.floor(index / SIZE) !== page - 1);
            });
            nav.textContent = "";
            nav.hidden = pages < 2;
            if (nav.hidden) return;
            if (page > 1) button("← Previous", page - 1);
            var info = document.createElement("span");
            var word = document.createElement("span");
            word.textContent = "Page";
            info.append(word, " " + page + " / " + pages);
            nav.appendChild(info);
            if (page < pages) button("Next →", page + 1);
        }

        new MutationObserver(function (records) {
            var changed = false;
            records.forEach(function (record) {
                if (record.type === "childList" && record.target === box) changed = true;
                if (record.attributeName === "hidden" && record.target.parentNode === box) {
                    changed = true;
                    page = 1;
                }
                // A field with an error must be visible: open its page.
                if (record.attributeName === "class" && record.target.classList.contains("is-invalid")) {
                    var item = record.target.closest(".pg-off");
                    if (item && item.parentNode === box) {
                        page = pageOf(item);
                        changed = true;
                    }
                }
            });
            if (changed) render();
        }).observe(box, { subtree: true, childList: true, attributes: true, attributeFilter: ["hidden", "class"] });

        render();
    }

    document.querySelectorAll("[data-paginate]").forEach(setup);
})();
