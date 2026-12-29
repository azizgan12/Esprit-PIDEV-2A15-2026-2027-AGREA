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
        var themeButton = document.getElementById("agr-theme-btn");

    function syncThemeButton() {
        if (!themeButton) {
            return;
        }
        var isDark = root.getAttribute("data-theme") === "dark";
        themeButton.setAttribute("aria-label", isDark ? "Switch to light mode" : "Switch to dark mode");
        themeButton.setAttribute("aria-pressed", isDark ? "true" : "false");
        themeButton.innerHTML = isDark
            ? '<svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>'
            : '<svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg>';
    }

    if (themeButton) {
        syncThemeButton();
        themeButton.addEventListener("click", function () {
            var isDark = root.getAttribute("data-theme") === "dark";
            if (isDark) {
                root.removeAttribute("data-theme");
            } else {
                root.setAttribute("data-theme", "dark");
            }
            try {
                window.localStorage.setItem("agrea-theme", isDark ? "light" : "dark");
            } catch (error) {
                console.error("Could not save AGREA theme preference:", error);
            }
            syncThemeButton();
        });
    }

    var showcase = document.querySelector(".lp-showcase");
    var stackSlides = Array.prototype.slice.call(document.querySelectorAll(".lp-showcase .lp-slide"));
    if (showcase && stackSlides.length > 1) {
        var slideDots = Array.prototype.slice.call(showcase.querySelectorAll(".lp-dot-btn"));
        var activeSlide = parseInt(showcase.getAttribute("data-active") || "0", 10) || 0;
        if (activeSlide < 0 || activeSlide >= stackSlides.length) {
            activeSlide = 0;
        }
        var slideTimer = null;

        var applySlide = function (index) {
            activeSlide = ((index % stackSlides.length) + stackSlides.length) % stackSlides.length;
            var prevIndex = (activeSlide - 1 + stackSlides.length) % stackSlides.length;
            var nextIndex = (activeSlide + 1) % stackSlides.length;
            stackSlides.forEach(function (slide, i) {
                slide.classList.toggle("is-active", i === activeSlide);
                slide.classList.toggle("is-prev", i === prevIndex && prevIndex !== activeSlide);
                slide.classList.toggle("is-next", i === nextIndex && nextIndex !== activeSlide);
                slide.classList.toggle("is-hidden", i !== activeSlide && i !== prevIndex && i !== nextIndex);
                slide.setAttribute("aria-hidden", i === activeSlide ? "false" : "true");
            });
            slideDots.forEach(function (dot, i) {
                dot.classList.toggle("is-active", i === activeSlide);
                if (i === activeSlide) {
                    dot.setAttribute("aria-current", "true");
                } else {
                    dot.removeAttribute("aria-current");
                }
            });
        };

        var stopSlides = function () {
            if (slideTimer) {
                window.clearInterval(slideTimer);
                slideTimer = null;
            }
        };

        var startSlides = function () {
            stopSlides();
            if (!reduced) {
                slideTimer = window.setInterval(function () {
                    applySlide(activeSlide + 1);
                }, 5000);
            }
        };

        applySlide(activeSlide);
        startSlides();
        showcase.addEventListener("mouseenter", stopSlides);
        showcase.addEventListener("mouseleave", startSlides);
        showcase.addEventListener("focusin", stopSlides);
        showcase.addEventListener("focusout", startSlides);
        slideDots.forEach(function (dot) {
            dot.addEventListener("click", function () {
                applySlide(parseInt(dot.getAttribute("data-slide-dot") || "0", 10) || 0);
                startSlides();
            });
        });
    }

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
