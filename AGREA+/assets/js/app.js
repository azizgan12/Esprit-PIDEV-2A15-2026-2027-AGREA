/* AGREA — small UI enhancements (no dependencies) */
(function () {
    "use strict";

    window.addEventListener("pageshow", function (event) {
        if (event.persisted) window.location.reload();
    });

    var reduceMotion = window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches;

    /* Mobile sidebar toggle */
    var toggle = document.querySelector(".sidebar-toggle");
    var backdrop = document.querySelector(".sidebar-backdrop");
    function setSidebar(open) {
        document.body.classList.toggle("sidebar-open", open);
        var drawer = document.getElementById("app-navigation");
        if (drawer) drawer.inert = !open;
        if (toggle) {
            toggle.setAttribute("aria-expanded", open ? "true" : "false");
            toggle.setAttribute("aria-label", open ? "Close navigation" : "Open navigation");
        }
    }
    if (toggle) toggle.addEventListener("click", function () {
        setSidebar(!document.body.classList.contains("sidebar-open"));
    });
    if (backdrop) backdrop.addEventListener("click", function () { setSidebar(false); });
    var closeButton = document.querySelector(".ig-drawer-close");
    if (closeButton) closeButton.addEventListener("click", function () { setSidebar(false); toggle.focus(); });
    document.addEventListener("keydown", function (e) {
        if (e.key === "Escape") {
            setSidebar(false);
            document.querySelectorAll(".account-menu[open]").forEach(function (menu) {
                menu.removeAttribute("open");
            });
        }
    });

    var accountMenu = document.querySelector(".account-menu");
    if (accountMenu) {
        document.addEventListener("click", function (event) {
            if (!accountMenu.contains(event.target)) accountMenu.removeAttribute("open");
        });
    }

    /* Show / hide password buttons */
    var eye = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>';
    var eyeOff = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>';

    document.querySelectorAll('.auth-container input[type="password"]').forEach(function (input) {
        var wrap = document.createElement("div");
        wrap.className = "password-wrap";
        input.parentNode.insertBefore(wrap, input);
        wrap.appendChild(input);

        var btn = document.createElement("button");
        btn.type = "button";
        btn.className = "password-toggle";
        btn.setAttribute("aria-label", "Show password");
        btn.innerHTML = eye;
        btn.addEventListener("click", function () {
            var show = input.type === "password";
            input.type = show ? "text" : "password";
            btn.innerHTML = show ? eyeOff : eye;
            btn.setAttribute("aria-label", show ? "Hide password" : "Show password");
        });
        wrap.appendChild(btn);
    });

    /* Count-up animation for stat numbers */
    document.querySelectorAll(".admin-stat-card h3").forEach(function (el) {
        var target = parseInt(el.textContent.trim(), 10);
        if (isNaN(target) || reduceMotion || target === 0 || el.closest("[data-static]")) return;
        var duration = 900;
        var start = null;
        el.textContent = "0";
        function step(ts) {
            if (start === null) start = ts;
            var p = Math.min((ts - start) / duration, 1);
            var eased = 1 - Math.pow(1 - p, 3);
            el.textContent = Math.round(target * eased);
            if (p < 1) requestAnimationFrame(step);
        }
        setTimeout(function () { requestAnimationFrame(step); }, 250);
    });

    function passwordRules(password) {
        return [
            password.length >= 8,
            /[A-Z]/.test(password),
            /[a-z]/.test(password),
            /[0-9]/.test(password),
            /[^A-Za-z0-9\s]/.test(password)
        ];
    }

    document.querySelectorAll("[data-password-strength]").forEach(function (input) {
        var meter = input.form && input.form.querySelector(".password-strength");
        if (!meter) return;

        function updateStrength() {
            var value = input.value;
            var score = passwordRules(value).filter(Boolean).length;
            var level = value.length === 0 ? "empty" : score <= 2 ? "weak" : score <= 4 ? "medium" : "strong";
            var labels = { empty: "Not entered", weak: "Weak", medium: "Medium", strong: "Hard" };
            meter.dataset.level = level;
            var label = meter.querySelector("[data-strength-label]");
            if (label) label.textContent = labels[level];
            meter.setAttribute("aria-label", "Password strength: " + labels[level]);
        }

        input.addEventListener("input", updateStrength);
        updateStrength();
    });

    /* Disable the submit button after the first click to prevent double posts */
    document.querySelectorAll(".auth-container form").forEach(function (form) {
        form.addEventListener("submit", function (event) {
            var btn = form.querySelector('button[type="submit"]');
            if (!event.defaultPrevented && btn) {
                setTimeout(function () { btn.disabled = true; btn.style.opacity = ".75"; }, 0);
            }
        });
    });
})();

/* Image preview for the upload dropzones (Plant Doctor, Equipment) */
(function () {
    "use strict";

    document.querySelectorAll('input[type="file"][data-image-preview]').forEach(function (input) {
        input.addEventListener("change", function () {
            var target = document.getElementById(input.getAttribute("data-image-preview"));
            if (!target) return;

            var file = input.files && input.files[0];
            if (!file || !/^image\//.test(file.type)) return;

            var placeholder = target.parentNode.querySelector(".pd-dropzone-placeholder");
            target.src = URL.createObjectURL(file);
            target.hidden = false;
            if (placeholder) placeholder.hidden = true;
        });
    });
})();

/* Plant Doctor chat: jump to the last message and name the attached photo */
(function () {
    "use strict";

    var scroll = document.getElementById("pd-thread-scroll");
    if (scroll) {
        scroll.scrollTop = scroll.scrollHeight;
    }

    var photo = document.getElementById("pd-chat-photo");
    var label = document.getElementById("pd-attach-name");
    if (photo && label) {
        photo.addEventListener("change", function () {
            var file = photo.files && photo.files[0];
            label.textContent = file
                ? "Ready to send: " + file.name + " (" + Math.round(file.size / 1024) + " KB)"
                : "Photo optional · text only asks the doctor a question.";
        });
    }
})();

/* Plant Doctor Pro: conversation search, prompt chips, send state */
(function () {
    "use strict";

    var search = document.getElementById("pd-rail-search");
    var list = document.getElementById("pd-rail-list");
    if (search && list) {
        search.addEventListener("input", function () {
            var query = search.value.trim().toLowerCase();
            Array.prototype.forEach.call(list.children, function (item) {
                var haystack = (item.getAttribute("data-search") || "").toLowerCase();
                item.hidden = query !== "" && haystack.indexOf(query) === -1;
            });
        });
    }

    var input = document.getElementById("pd-chat-message");
    document.querySelectorAll("[data-suggest]").forEach(function (chip) {
        chip.addEventListener("click", function () {
            if (!input) return;
            input.value = chip.getAttribute("data-suggest") || "";
            input.focus();
        });
    });

    var compose = document.querySelector(".pd-compose");
    if (compose) {
        compose.addEventListener("submit", function () {
            var button = compose.querySelector(".pd-compose-send");
            if (button && !button.disabled) {
                button.disabled = true;
                button.textContent = "Sending…";
            }
        });
    }
})();

/* "Analyse again": show that the request is running */
(function () {
    "use strict";
    document.querySelectorAll("[data-analysing]").forEach(function (button) {
        var form = button.form;
        if (!form) return;
        form.addEventListener("submit", function () {
            if (button.disabled) return;
            button.disabled = true;
            button.textContent = button.getAttribute("data-analysing") || "Working…";
        });
    });
})();


/* ==========================================================================
   AGREA â€” Liquid glass (auth) + reveal animations  (vanilla JS, no deps)
   ========================================================================== */
(function () {
    "use strict";

    var reduce = window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches;
    if (reduce) {
        return;
    }

    /* ---------------------------------------------------------- reveal on scroll */
    var cards = document.querySelectorAll(
        ".eq-card, .pd-card, .pay-card, .pay-tile, .users-table tbody tr"
    );

    if (cards.length) {
        if ("IntersectionObserver" in window) {
            var observer = new IntersectionObserver(function (entries) {
                entries.forEach(function (entry) {
                    if (entry.isIntersecting) {
                        entry.target.classList.add("is-in");
                        observer.unobserve(entry.target);
                    }
                });
            }, { threshold: 0.1, rootMargin: "0px 0px -30px 0px" });

            Array.prototype.forEach.call(cards, function (el, i) {
                el.classList.add("reveal");
                el.style.transitionDelay = (Math.min(i, 4) * 30) + "ms";
                observer.observe(el);
            });
        } else {
            Array.prototype.forEach.call(cards, function (el) { el.classList.add("is-in"); });
        }
    }

})();


/* ==========================================================================
   AGREA â€” creative front JS: theme, liquid nav pill, command palette,
   and page shortcuts. Vanilla, no dependencies, respects reduced motion.
   ========================================================================== */
(function () {
    "use strict";

    var reduce = window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches;
    var MOON = '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg>';
    var SUN = '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>';

    /* ------------------------------------------------------------ 1. theme */
    function applyTheme(theme) {
        if (theme === "dark") {
            document.documentElement.setAttribute("data-theme", "dark");
        } else {
            document.documentElement.removeAttribute("data-theme");
        }
        var btn = document.getElementById("agr-theme-btn");
        if (btn) {
            btn.innerHTML = theme === "dark" ? SUN : MOON;
            btn.setAttribute("aria-label", theme === "dark" ? "Switch to light mode" : "Switch to dark mode");
            btn.setAttribute("aria-pressed", theme === "dark" ? "true" : "false");
        }
    }

    var saved = null;
    try {
        saved = window.localStorage.getItem("agrea-theme");
    } catch (e) { saved = null; }
    var param = new URLSearchParams(window.location.search).get("theme");
    if (param === "dark" || param === "light") {
        saved = param;
        try { window.localStorage.setItem("agrea-theme", param); } catch (e) {}
    }
    applyTheme(saved === "dark" ? "dark" : "light");

    /* ------------------------------------------------------------ 2. topbar buttons */
    function topbar() {
        return document.querySelector("header.app-sidebar");
    }

    function createThemeButton() {
        var theme = document.createElement("button");
        theme.id = "agr-theme-btn";
        theme.className = "agr-theme-btn";
        theme.type = "button";
        theme.title = "Light / dark";
        theme.addEventListener("click", function () {
            var isDark = document.documentElement.getAttribute("data-theme") === "dark";
            applyTheme(isDark ? "light" : "dark");
            try { window.localStorage.setItem("agrea-theme", isDark ? "light" : "dark"); } catch (e) {}
            positionPill();
        });
        return theme;
    }

    function addTopbarButtons() {
        var bar = topbar();
        if (!bar) {
            var publicNav = document.querySelector(".lp-nav-links");
            if (!document.getElementById("agr-theme-btn")) {
                var publicTheme = createThemeButton();
                if (publicNav) {
                    publicTheme.classList.add("lp-theme-btn");
                    var language = publicNav.querySelector(".lp-lang");
                    publicNav.insertBefore(publicTheme, language);
                } else {
                    publicTheme.classList.add("agr-theme-floating");
                    document.body.appendChild(publicTheme);
                }
            }
            applyTheme(document.documentElement.getAttribute("data-theme") === "dark" ? "dark" : "light");
            return;
        }
        var anchor = bar.querySelector(".account-menu") || bar.querySelector("nav");

        if (!document.getElementById("agr-cmd-btn")) {
            var cmd = document.createElement("button");
            cmd.id = "agr-cmd-btn";
            cmd.className = "agr-cmd-btn";
            cmd.type = "button";
            cmd.innerHTML = 'Search <kbd>Ctrl K</kbd>';
            cmd.addEventListener("click", function () { openPalette(); });
            bar.insertBefore(cmd, anchor);
        }

        if (!document.getElementById("agr-theme-btn")) {
            var theme = createThemeButton();
            bar.insertBefore(theme, anchor);
        }
        applyTheme(document.documentElement.getAttribute("data-theme") === "dark" ? "dark" : "light");
    }

    /* ------------------------------------------------------------ 3. nav pill */
    function positionPill() {
        var nav = document.querySelector("header.app-sidebar nav");
        if (!nav) {
            return;
        }
        var pill = nav.querySelector(".agr-nav-pill");
        if (!pill) {
            pill = document.createElement("span");
            pill.className = "agr-nav-pill";
            pill.setAttribute("aria-hidden", "true");
            nav.appendChild(pill);
        }
        var active = nav.querySelector("a.active");
        if (!active) {
            pill.style.opacity = "0";
            return;
        }
        var nr = nav.getBoundingClientRect();
        var ar = active.getBoundingClientRect();
        pill.style.opacity = "1";
        pill.style.width = ar.width + "px";
        pill.style.transform = "translate3d(" + (ar.left - nr.left) + "px, 0, 0)";
    }

    /* ------------------------------------------------------------ 4. command palette */
    var palette = null;
    var paletteInput = null;
    var paletteList = null;
    var paletteItems = [];
    var paletteIndex = 0;

    function collectItems() {
        var links = document.querySelectorAll('header.app-sidebar a[href*="action="], .ig-drawer a[href*="action="]');
        var seen = {};
        var items = [];
        Array.prototype.forEach.call(links, function (a) {
            var href = a.getAttribute("href");
            if (!href || seen[href]) {
                return;
            }
            seen[href] = true;
            var label = (a.textContent || "").replace(/\\s+/g, " ").trim();
            if (!label) {
                return;
            }
            if (/^AGREA.*Grow greener/i.test(label)) {
                label = "Home";
            }
            var action = href.replace(/^.*action=/, "").split("&")[0];
            items.push({ label: label, href: href, hint: action });
        });
        /* a few extras that live off the topbar */
        [
            ["Plant Doctor Pro", "index.php?action=plantPaywall", "plans"],
            ["Edit profile", "index.php?action=editProfile", "profile"],
            ["Security settings", "index.php?action=securitySettings", "security"],
            ["Logout", "index.php?action=logout", "logout"]
        ].forEach(function (row) {
            if (!seen[row[1]] && document.querySelector('a[href="' + row[1] + '"]')) {
                seen[row[1]] = true;
                items.push({ label: row[0], href: row[1], hint: row[2] });
            }
        });
        return items;
    }

    function renderPalette() {
        var q = (paletteInput.value || "").trim().toLowerCase();
        var visible = paletteItems.filter(function (item) {
            return q === "" || item.label.toLowerCase().indexOf(q) !== -1;
        });
        paletteList.innerHTML = "";
        paletteIndex = 0;
        if (!visible.length) {
            paletteList.innerHTML = '<li class="agr-palette-empty" style="cursor:default">No page matches that search.</li>';
            return;
        }
        visible.forEach(function (item, i) {
            var li = document.createElement("li");
            li.dataset.active = i === 0 ? "true" : "false";
            li.innerHTML = '<span style="margin:0;font-size:14px">' + item.label + '</span><span>' + item.hint + "</span>";
            li.addEventListener("mouseenter", function () { setPaletteIndex(i); });
            li.addEventListener("click", function () { window.location.href = item.href; });
            paletteList.appendChild(li);
        });
        paletteList._visible = visible;
    }

    function setPaletteIndex(i) {
        var rows = paletteList.querySelectorAll("li");
        if (!rows.length) {
            return;
        }
        paletteIndex = Math.max(0, Math.min(i, rows.length - 1));
        Array.prototype.forEach.call(rows, function (row, idx) {
            row.dataset.active = idx === paletteIndex ? "true" : "false";
        });
        var current = rows[paletteIndex];
        if (current && current.scrollIntoView) {
            current.scrollIntoView({ block: "nearest" });
        }
    }

    function openPalette() {
        if (!palette) {
            return;
        }
        palette.classList.add("is-open");
        paletteInput.value = "";
        paletteItems = collectItems();
        renderPalette();
        setTimeout(function () { paletteInput.focus(); }, 20);
    }

    function closePalette() {
        if (palette) {
            palette.classList.remove("is-open");
        }
    }

    function buildPalette() {
        if (palette) {
            return;
        }
        palette = document.createElement("div");
        palette.className = "agr-palette";
        palette.setAttribute("role", "dialog");
        palette.setAttribute("aria-label", "Quick navigation");
        palette.innerHTML =
            '<div class="agr-palette-box">' +
            '<input type="search" placeholder="Where do you want to go?" autocomplete="off" spellcheck="false">' +
            '<ul class="agr-palette-list"></ul>' +
            '<div class="agr-palette-foot"><span><kbd>Up</kbd> <kbd>Down</kbd> move</span><span><kbd>Enter</kbd> open</span><span><kbd>Esc</kbd> close</span></div>' +
            "</div>";
        document.body.appendChild(palette);
        paletteInput = palette.querySelector("input");
        paletteList = palette.querySelector(".agr-palette-list");

        palette.addEventListener("click", function (event) {
            if (event.target === palette) {
                closePalette();
            }
        });
        paletteInput.addEventListener("input", renderPalette);
        paletteInput.addEventListener("keydown", function (event) {
            if (event.key === "ArrowDown") {
                event.preventDefault();
                setPaletteIndex(paletteIndex + 1);
            } else if (event.key === "ArrowUp") {
                event.preventDefault();
                setPaletteIndex(paletteIndex - 1);
            } else if (event.key === "Enter") {
                event.preventDefault();
                var rows = paletteList.querySelectorAll("li");
                if (rows[paletteIndex] && rows[paletteIndex].dataset.active === "true" && rows.length) {
                    window.location.href = paletteList._visible[paletteIndex].href;
                }
            } else if (event.key === "Escape") {
                closePalette();
            }
        });
    }

    document.addEventListener("keydown", function (event) {
        if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === "k") {
            event.preventDefault();
            if (!palette) {
                buildPalette();
            }
            if (palette.classList.contains("is-open")) {
                closePalette();
            } else {
                openPalette();
            }
        } else if (event.key === "Escape") {
            closePalette();
        }
    });

    /* ------------------------------------------------------------ boot */
    function boot() {
        addTopbarButtons();
        positionPill();
        buildPalette();
        window.addEventListener("resize", positionPill);
    }

    if (document.readyState === "loading") {
        document.addEventListener("DOMContentLoaded", boot);
    } else {
        boot();
    }
})();

/* deep link: ?palette=1 opens the command palette (useful for demos) */
(function () {
    try {
        if (new URLSearchParams(window.location.search).get("palette") === "1") {
            setTimeout(function () {
                document.dispatchEvent(new KeyboardEvent("keydown", { key: "k", ctrlKey: true }));
            }, 350);
        }
    } catch (e) {}
})();

/* ==========================================================================
   AGREA — Plant Doctor: library filter + browser reminders
   ========================================================================== */
(function () {
    "use strict";

    /* ---------------------------------------------------------- library filter */
    var grid = document.getElementById("pd-lib-grid");
    if (grid) {
        var search = document.getElementById("pd-lib-search");
        var counter = document.getElementById("pd-lib-count");
        var empty = document.getElementById("pd-lib-empty");
        var typeButtons = document.querySelectorAll(".pd-lib-type");
        var cards = grid.querySelectorAll(".pd-lib-card");
        var activeType = "";

        var applyFilter = function () {
            var query = (search && search.value ? search.value : "").trim().toLowerCase();
            var shown = 0;

            Array.prototype.forEach.call(cards, function (card) {
                var typeOk = activeType === "" || card.getAttribute("data-type") === activeType;
                var searchOk = query === "" || (card.getAttribute("data-search") || "").indexOf(query) !== -1;
                var visible = typeOk && searchOk;
                card.hidden = !visible;
                if (visible) {
                    shown++;
                }
            });

            if (counter) {
                counter.textContent = "Showing " + shown + " of " + cards.length + " entries";
            }
            if (empty) {
                empty.hidden = shown !== 0;
            }
        };

        if (search) {
            search.addEventListener("input", applyFilter);
        }
        Array.prototype.forEach.call(typeButtons, function (button) {
            button.addEventListener("click", function () {
                activeType = button.getAttribute("data-type") || "";
                Array.prototype.forEach.call(typeButtons, function (other) {
                    other.classList.toggle("is-active", other === button);
                });
                applyFilter();
            });
        });
        applyFilter();
    }

    /* ---------------------------------------------------------- reminders */
    var notifyButton = document.getElementById("pd-notify-btn");
    var dueCount = notifyButton ? parseInt(notifyButton.getAttribute("data-due") || "0", 10) : 0;

    function showNotification() {
        if (!("Notification" in window) || Notification.permission !== "granted") {
            return;
        }
        try {
            new Notification("AGREA - Plant Doctor", {
                body: dueCount > 1
                    ? dueCount + " treatment reminders are due."
                    : "A treatment reminder is due.",
                tag: "agrea-plant-reminder"
            });
        } catch (e) {}
    }

    if (notifyButton) {
        notifyButton.addEventListener("click", function () {
            if (!("Notification" in window)) {
                notifyButton.textContent = "Notifications not supported";
                return;
            }
            if (Notification.permission === "granted") {
                showNotification();
                return;
            }
            Notification.requestPermission().then(function (permission) {
                notifyButton.textContent = permission === "granted"
                    ? "Notifications on"
                    : "Notifications blocked";
                if (permission === "granted") {
                    showNotification();
                }
            });
        });

        if (dueCount > 0) {
            showNotification();
        }
    }
})();


/* deep link: ?q=... pre-fills the plant library search */
(function () {
    try {
        var input = document.getElementById("pd-lib-search");
        if (!input) { return; }
        var q = new URLSearchParams(window.location.search).get("q");
        if (q) {
            input.value = q;
            input.dispatchEvent(new Event("input"));
        }
    } catch (e) {}
})();


/* ==========================================================================
   AGREA — Equipment: live search + filters without reloading the page
   ========================================================================== */
(function () {
    "use strict";

    var form = document.getElementById("eq-filter-form");
    var results = document.getElementById("eq-results");
    if (!form || !results) {
        return;
    }

    var timer = null;

    function buildParams() {
        var data = new FormData(form);
        var params = new URLSearchParams();
        data.forEach(function (value, key) {
            if (value !== "" && value !== null) {
                params.append(key, value);
            }
        });
        return params;
    }

    function refresh() {
        var params = buildParams();
        results.classList.add("is-loading");
        fetch("index.php?" + params.toString() + "&partial=1", { headers: { "X-Requested-With": "fetch" } })
            .then(function (response) { return response.text(); })
            .then(function (html) {
                results.innerHTML = html;
                results.classList.remove("is-loading");
                try {
                    history.replaceState(null, "", "index.php?" + params.toString());
                } catch (e) {}
            })
            .catch(function () {
                results.classList.remove("is-loading");
                form.submit();
            });
    }

    form.addEventListener("input", function (event) {
        if (event.target && event.target.type === "submit") {
            return;
        }
        clearTimeout(timer);
        timer = setTimeout(refresh, 260);
    });

    form.addEventListener("change", function (event) {
        if (event.target && event.target.type === "checkbox") {
            clearTimeout(timer);
            timer = setTimeout(refresh, 40);
            return;
        }
        clearTimeout(timer);
        timer = setTimeout(refresh, 120);
    });

    form.addEventListener("submit", function (event) {
        event.preventDefault();
        clearTimeout(timer);
        refresh();
    });

    Array.prototype.forEach.call(form.querySelectorAll("[data-category]"), function (button) {
        button.addEventListener("click", function () {
            var field = form.querySelector('input[name="category"]');
            if (field) {
                field.value = button.getAttribute("data-category") || "";
            }
            Array.prototype.forEach.call(form.querySelectorAll("[data-category]"), function (other) {
                other.classList.toggle("active", other === button);
            });
            clearTimeout(timer);
            refresh();
        });
    });
})();


/* ==========================================================================
   AGREA — Notification bell (polls the notifications API)
   ========================================================================== */
(function () {
    "use strict";

    var bell = document.getElementById("agr-bell");
    var panel = document.getElementById("agr-bell-panel");
    var list = document.getElementById("agr-bell-list");
    var badge = document.getElementById("agr-bell-count");
    var empty = document.getElementById("agr-bell-empty");
    var readAll = document.getElementById("agr-bell-readall");

    if (!bell || !panel) {
        return;
    }

    function escapeHtml(value) {
        return String(value === null || value === undefined ? "" : value).replace(/[&<>"']/g, function (char) {
            return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[char];
        });
    }

    function setBadge(unread) {
        if (!badge) {
            return;
        }
        if (unread > 0) {
            badge.hidden = false;
            badge.textContent = unread > 9 ? "9+" : String(unread);
        } else {
            badge.hidden = true;
        }
    }

    function render(items) {
        if (!list) {
            return;
        }
        if (!items || !items.length) {
            list.innerHTML = "";
            if (empty) {
                empty.hidden = false;
            }
            return;
        }
        if (empty) {
            empty.hidden = true;
        }
        list.innerHTML = items.map(function (item) {
            var link = item.link || "index.php?action=home";
            return '<li class="' + (item.read ? "is-read" : "") + '">' +
                '<a href="' + escapeHtml(link) + '" data-notify-id="' + item.id + '">' +
                "<strong>" + escapeHtml(item.title) + "</strong>" +
                (item.body ? "<span>" + escapeHtml(item.body) + "</span>" : "") +
                "<time>" + escapeHtml(String(item.at || "").slice(0, 16)) + "</time>" +
                "</a></li>";
        }).join("");
    }

    function load() {
        fetch("index.php?action=notificationsApi", {
            credentials: "same-origin",
            headers: { "X-Requested-With": "fetch" }
        }).then(function (response) {
            return response.ok ? response.json() : null;
        }).then(function (data) {
            if (!data) {
                return;
            }
            setBadge(data.unread || 0);
            render(data.items || []);
        }).catch(function () {});
    }

    function markRead(fields) {
        var body = new FormData();
        Object.keys(fields).forEach(function (key) {
            body.append(key, fields[key]);
        });
        if (window.AGREA_CSRF) {
            body.append("csrf_token", window.AGREA_CSRF);
        }
        return fetch("index.php?action=notificationsRead", {
            method: "POST",
            credentials: "same-origin",
            headers: { "X-Requested-With": "fetch" },
            body: body
        }).then(function (response) {
            return response.ok ? response.json() : null;
        }).catch(function () { return null; });
    }

    function openPanel(open) {
        panel.hidden = !open;
        bell.setAttribute("aria-expanded", open ? "true" : "false");
        if (open) {
            load();
        }
    }

    bell.addEventListener("click", function (event) {
        event.stopPropagation();
        openPanel(panel.hidden);
    });

    document.addEventListener("click", function (event) {
        if (!panel.hidden && !panel.contains(event.target) && event.target !== bell) {
            openPanel(false);
        }
    });

    document.addEventListener("keydown", function (event) {
        if (event.key === "Escape" && !panel.hidden) {
            openPanel(false);
        }
    });

    if (readAll) {
        readAll.addEventListener("click", function () {
            markRead({ all: "1" }).then(function () { load(); });
        });
    }

    if (list) {
        list.addEventListener("click", function (event) {
            var link = event.target.closest ? event.target.closest("a[data-notify-id]") : null;
            if (!link) {
                return;
            }
            event.preventDefault();
            var id = link.getAttribute("data-notify-id");
            var target = link.getAttribute("href");
            markRead({ id: id }).then(function () {
                window.location.href = target;
            });
        });
    }

    load();
    window.setInterval(load, 45000);
})();
