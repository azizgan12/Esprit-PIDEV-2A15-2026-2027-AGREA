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
  const preview = document.createElement('div');
  mediaInput.closest('label').after(preview);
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
