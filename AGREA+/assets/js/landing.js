/* ==========================================================================
   AGREA — landing page: nav state, reveal on scroll, gentle parallax, FAQ
   ========================================================================== */
(function () {
    "use strict";

    var root = document.documentElement;
    root.classList.add("lp-js");

    var reduced = !!(window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches);
    var nav = document.getElementById("lp-nav");
    var frame = document.querySelector(".lp-showcase-frame");

    function onScroll() {
        if (nav) {
            nav.classList.toggle("is-scrolled", window.scrollY > 8);
        }
        if (frame && !reduced) {
            var rect = frame.getBoundingClientRect();
            var vh = window.innerHeight || 1;
            var progress = (vh - rect.top) / (vh + rect.height);
            var offset = (progress - 0.5) * -22;
            frame.style.setProperty("--lp-parallax", offset.toFixed(1) + "px");
        }
    }
    window.addEventListener("scroll", onScroll, { passive: true });
    window.addEventListener("resize", onScroll);
    onScroll();

    var items = document.querySelectorAll(".lp-reveal");
    if ("IntersectionObserver" in window && !reduced) {
        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (!entry.isIntersecting) {
                    return;
                }
                var el = entry.target;
                var siblings = Array.prototype.slice.call(el.parentNode.querySelectorAll(".lp-reveal"));
                var index = siblings.indexOf(el);
                el.style.transitionDelay = Math.max(0, (index % 4) * 70) + "ms";
                el.classList.add("is-in");
                io.unobserve(el);
            });
        }, { threshold: 0.12, rootMargin: "0px 0px -40px 0px" });
        Array.prototype.forEach.call(items, function (el) { io.observe(el); });
    } else {
        Array.prototype.forEach.call(items, function (el) { el.classList.add("is-in"); });
    }

    /* FAQ: keep only one question open */
    var questions = Array.prototype.slice.call(document.querySelectorAll(".lp-q"));
    questions.forEach(function (item) {
        item.addEventListener("toggle", function () {
            if (!item.open) {
                return;
            }
            questions.forEach(function (other) {
                if (other !== item) {
                    other.open = false;
                }
            });
        });
    });
})();
