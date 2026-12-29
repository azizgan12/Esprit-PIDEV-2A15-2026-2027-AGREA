/* AGREA Community — character counter and auto-growing textarea */
(function () {
    "use strict";
    document.querySelectorAll("textarea[data-counter]").forEach(function (area) {
        var out = document.getElementById(area.getAttribute("data-counter"));
        function update() {
            if (out) out.textContent = area.value.length;
            area.style.height = "auto";
            area.style.height = Math.min(area.scrollHeight, 360) + "px";
        }
        area.addEventListener("input", update);
        update();
    });
})();

// Local attachment preview; no network request until publishing.
const mediaInput = document.querySelector('input[name="video"]');
if (mediaInput) {
  let url;
  const preview = document.getElementById('composer-preview') || document.createElement('div');
  if (!preview.parentNode) { mediaInput.closest('label').after(preview); }
  mediaInput.addEventListener('change', () => {
    if (url) URL.revokeObjectURL(url);
    preview.replaceChildren();
    const file = mediaInput.files[0];
    if (!file) return;
    if (file.size > 12 * 1024 * 1024) return; // validate.js shows the reason
    if (!['image/gif','video/mp4','video/webm'].includes(file.type)) return;
    url = URL.createObjectURL(file);
    const element = document.createElement(file.type === 'image/gif' ? 'img' : 'video');
    element.className = 'media-preview'; element.src = url;
    if (element.tagName === 'VIDEO') { element.controls = true; element.preload = 'metadata'; }
    else element.alt = 'GIF preview';
    preview.append(element);
  });
}


/* Reddit-style voting without reloading the page */
(function () {
    "use strict";
    var boxes = document.querySelectorAll("[data-vote-box]");
    if (!boxes.length) { return; }

    function csrf() {
        var field = document.querySelector('input[name="csrf_token"]');
        return field ? field.value : (window.AGREA_CSRF || "");
    }

    Array.prototype.forEach.call(boxes, function (box) {
        Array.prototype.forEach.call(box.querySelectorAll("form"), function (form) {
            form.addEventListener("submit", function (event) {
                event.preventDefault();
                var button = form.querySelector(".rd-arrow");
                if (!button) { return; }
                button.disabled = true;

                var data = new FormData(form);
                data.set("csrf_token", csrf());

                fetch("index.php?action=votePost", {
                    method: "POST",
                    credentials: "same-origin",
                    headers: { "X-Requested-With": "fetch" },
                    body: data
                }).then(function (response) { return response.json(); }).then(function (result) {
                    button.disabled = false;
                    if (!result || !result.ok) { return; }
                    var score = box.querySelector("[data-score]");
                    if (score) {
                        score.textContent = result.score;
                        score.classList.remove("rd-pop");
                        void score.offsetWidth;
                        score.classList.add("rd-pop");
                    }
                    var up = box.querySelector(".rd-up");
                    var down = box.querySelector(".rd-down");
                    if (up) {
                        up.classList.toggle("is-on", !!result.liked);
                        up.setAttribute("aria-pressed", result.liked ? "true" : "false");
                    }
                    if (down) {
                        down.classList.toggle("is-on", !!result.disliked);
                        down.setAttribute("aria-pressed", result.disliked ? "true" : "false");
                    }
                }).catch(function () {
                    button.disabled = false;
                    form.submit();
                });
            });
        });
    });
})();


/* infinite scroll: load the next page of posts when the sentinel becomes visible */
(function () {
    "use strict";
    var feed = document.getElementById("com-feed");
    var more = document.getElementById("rd-load-more");
    if (!feed || !more) { return; }

    var loading = false;
    var page = parseInt(more.getAttribute("data-page") || "1", 10);
    var pages = parseInt(more.getAttribute("data-pages") || "1", 10);
    var category = more.getAttribute("data-category") || "";
    var sort = more.getAttribute("data-sort") || "hot";
    var q = more.getAttribute("data-q") || "";

    function loadNext() {
        if (loading || page >= pages) { return; }
        loading = true;
        more.classList.add("is-loading");
        page += 1;
        var params = new URLSearchParams({ action: "community", partial: "feed", page: String(page), sort: sort });
        if (category) { params.set("category", category); }
        if (q) { params.set("q", q); }
        fetch("index.php?" + params.toString(), {
            credentials: "same-origin",
            headers: { "X-Requested-With": "fetch" }
        }).then(function (response) { return response.text(); }).then(function (html) {
            if (html && html.trim() !== "") {
                var holder = document.createElement("div");
                holder.innerHTML = html;
                while (holder.firstChild) { feed.appendChild(holder.firstChild); }
            }
            more.setAttribute("data-page", String(page));
            loading = false;
            more.classList.remove("is-loading");
            if (page >= pages) { more.hidden = true; }
        }).catch(function () {
            loading = false;
            more.classList.remove("is-loading");
        });
    }

    var link = more.querySelector("a");
    if (link) {
        link.addEventListener("click", function (event) { event.preventDefault(); loadNext(); });
    }
    if ("IntersectionObserver" in window) {
        var observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) { if (entry.isIntersecting) { loadNext(); } });
        }, { rootMargin: "400px 0px" });
        observer.observe(more);
    }
})();

/* comment likes (delegated: works in the feed and on the post page) */
(function () {
    "use strict";
    document.addEventListener("click", function (event) {
        var button = event.target.closest ? event.target.closest("[data-comment-like]") : null;
        if (!button) { return; }
        event.preventDefault();
        var field = document.querySelector('input[name="csrf_token"]');
        var body = new URLSearchParams();
        body.set("comment_id", button.getAttribute("data-comment-like"));
        body.set("csrf_token", field ? field.value : (window.AGREA_CSRF || ""));
        fetch("index.php?action=likeComment", {
            method: "POST",
            credentials: "same-origin",
            headers: { "X-Requested-With": "fetch" },
            body: body
        }).then(function (r) { return r.json(); }).then(function (result) {
            if (!result || !result.ok) { return; }
            button.classList.toggle("is-on", !!result.liked);
            button.setAttribute("aria-pressed", result.liked ? "true" : "false");
            var count = button.querySelector(".rd-clike-count");
            if (count) { count.textContent = result.count; }
        }).catch(function () {});
    });
})();


/* save / awards / share (delegated) */
(function () {
    "use strict";
    function csrf() {
        var field = document.querySelector('input[name="csrf_token"]');
        return field ? field.value : (window.AGREA_CSRF || "");
    }
    document.addEventListener("click", function (event) {
        if (!event.target.closest) { return; }

        var saveBtn = event.target.closest("[data-save-post]");
        if (saveBtn) {
            event.preventDefault();
            var body = new URLSearchParams();
            body.set("post_id", saveBtn.getAttribute("data-save-post"));
            body.set("csrf_token", csrf());
            fetch("index.php?action=savePost", {
                method: "POST", credentials: "same-origin",
                headers: { "X-Requested-With": "fetch" }, body: body
            }).then(function (r) { return r.json(); }).then(function (res) {
                if (!res || !res.ok) { return; }
                saveBtn.classList.toggle("is-on", !!res.saved);
                saveBtn.textContent = res.saved ? "Saved" : "Save";
                saveBtn.setAttribute("aria-pressed", res.saved ? "true" : "false");
            }).catch(function () {});
            return;
        }

        var awardBtn = event.target.closest("[data-award]");
        if (awardBtn) {
            event.preventDefault();
            var body2 = new URLSearchParams();
            body2.set("post_id", awardBtn.getAttribute("data-award-post"));
            body2.set("award", awardBtn.getAttribute("data-award"));
            body2.set("csrf_token", csrf());
            fetch("index.php?action=awardPost", {
                method: "POST", credentials: "same-origin",
                headers: { "X-Requested-With": "fetch" }, body: body2
            }).then(function (r) { return r.json(); }).then(function (res) {
                if (!res || !res.ok) { return; }
                var box = awardBtn.parentNode;
                if (!box) { return; }
                Array.prototype.forEach.call(box.querySelectorAll("[data-award]"), function (btn) {
                    var key = btn.getAttribute("data-award");
                    var count = btn.querySelector(".rd-award-count");
                    if (count) { count.textContent = (res.counts && res.counts[key]) || 0; }
                    btn.classList.toggle("is-on", (res.mine || []).indexOf(key) !== -1);
                });
            }).catch(function () {});
            return;
        }

        var shareBtn = event.target.closest("[data-share-post]");
        if (shareBtn) {
            event.preventDefault();
            var id = shareBtn.getAttribute("data-share-post");
            var url = window.location.origin + window.location.pathname + "?action=post&id=" + id;
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(url).then(function () {
                    var old = shareBtn.textContent;
                    shareBtn.textContent = "Link copied ✓";
                    setTimeout(function () { shareBtn.textContent = old; }, 1500);
                }).catch(function () { window.prompt("Copy this link", url); });
            } else {
                window.prompt("Copy this link", url);
            }
        }
    });
})();
