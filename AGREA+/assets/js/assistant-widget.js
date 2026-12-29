/* ==========================================================================
   AGREA — Floating assistant widget (available on every page with the sidebar)
   ========================================================================== */
(function () {
    "use strict";

    var root = document.getElementById("agrea-aw");
    if (!root) {
        return;
    }
    var toggle = document.getElementById("agrea-aw-toggle");
    var panel = document.getElementById("agrea-aw-panel");
    var close = document.getElementById("agrea-aw-close");
    var thread = document.getElementById("agrea-aw-thread");
    var form = document.getElementById("agrea-aw-form");
    var full = document.getElementById("agrea-aw-full");
    if (!toggle || !panel || !thread || !form) {
        return;
    }
    var input = form.querySelector('input[name="message"]');
    var convField = form.querySelector('input[name="conversation_id"]');

    var conversationId = 0;
    try {
        conversationId = parseInt(window.sessionStorage.getItem("agrea_aw_conv") || "0", 10) || 0;
    } catch (e) {}

    function syncConversation() {
        if (convField) {
            convField.value = String(conversationId || 0);
        }
        try {
            window.sessionStorage.setItem("agrea_aw_conv", String(conversationId || 0));
        } catch (e) {}
        if (full) {
            full.href = conversationId
                ? "index.php?action=chatbot&c=" + conversationId
                : "index.php?action=chatbot";
        }
    }

    function escapeHtml(value) {
        return String(value === null || value === undefined ? "" : value).replace(/[&<>"']/g, function (char) {
            return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[char];
        });
    }

    function format(text) {
        var safe = escapeHtml(text);
        safe = safe.replace(/\*\*(.+?)\*\*/gs, "<strong>$1</strong>");
        safe = safe.replace(/\*(.+?)\*/gs, "<em>$1</em>");
        return safe.split(/\r?\n/).map(function (line) {
            return line.trim() === "" ? "" : line.trim();
        }).join("<br>");
    }

    function actionsHtml(actions) {
        if (!actions || !actions.length) {
            return "";
        }
        return '<div class="bot-actions">' + actions.map(function (action) {
            return '<a class="bot-action" href="' + escapeHtml(action.href || "#") + '">' + escapeHtml(action.label || "") + "</a>";
        }).join("") + "</div>";
    }

    function feedbackHtml(messageId) {
        if (!messageId) {
            return "";
        }
        return '<div class="bot-feedback">' +
            '<button type="button" class="bot-fb" data-assistant-feedback data-message="' + messageId + '" data-value="1" aria-label="Good answer">👍</button>' +
            '<button type="button" class="bot-fb" data-assistant-feedback data-message="' + messageId + '" data-value="-1" aria-label="Bad answer">👎</button>' +
            "</div>";
    }

    function addBubble(role, text, actions, messageId) {
        var row = document.createElement("div");
        row.className = "bot-msg " + (role === "user" ? "is-user" : "is-bot");
        var avatar = document.createElement("span");
        avatar.className = "bot-avatar";
        avatar.setAttribute("aria-hidden", "true");
        avatar.textContent = role === "user" ? "U" : "A";
        var bubble = document.createElement("div");
        bubble.className = "bot-bubble";
        bubble.innerHTML = format(text) + actionsHtml(actions) + feedbackHtml(messageId);
        row.appendChild(avatar);
        row.appendChild(bubble);
        thread.appendChild(row);
        thread.scrollTop = thread.scrollHeight;
        return bubble;
    }

    function openPanel(open) {
        panel.hidden = !open;
        toggle.setAttribute("aria-expanded", open ? "true" : "false");
        if (open) {
            thread.scrollTop = thread.scrollHeight;
            if (input) {
                window.setTimeout(function () { input.focus(); }, 40);
            }
        }
    }

    toggle.addEventListener("click", function () { openPanel(panel.hidden); });
    if (close) {
        close.addEventListener("click", function () { openPanel(false); });
    }
    document.addEventListener("keydown", function (event) {
        if (event.key === "Escape" && !panel.hidden) {
            openPanel(false);
        }
    });

    form.addEventListener("submit", function (event) {
        event.preventDefault();
        var text = (input ? input.value : "").trim();
        if (text === "") {
            return;
        }
        if (input) {
            input.value = "";
        }
        addBubble("user", text);
        var bubble = addBubble("bot", "…");
        bubble.classList.add("is-typing");

        var body = new FormData(form);
        body.set("message", text);
        body.set("conversation_id", String(conversationId || 0));

        fetch("index.php?action=chatbotSend", {
            method: "POST",
            credentials: "same-origin",
            headers: { "X-Requested-With": "fetch" },
            body: body
        }).then(function (response) {
            return response.json();
        }).then(function (data) {
            bubble.classList.remove("is-typing");
            if (data && data.reply) {
                bubble.innerHTML = format(data.reply) + actionsHtml(data.actions || []) + feedbackHtml(data.message_id || 0);
                if (data.conversation_id) {
                    conversationId = data.conversation_id;
                    syncConversation();
                }
            } else {
                bubble.textContent = (data && data.error) || "Sorry, I could not answer that.";
            }
            thread.scrollTop = thread.scrollHeight;
        }).catch(function () {
            bubble.classList.remove("is-typing");
            bubble.textContent = "The assistant could not be reached.";
        });
    });

    /* feedback buttons inside the widget thread */
    thread.addEventListener("click", function (event) {
        var button = event.target.closest ? event.target.closest("[data-assistant-feedback]") : null;
        if (!button) {
            return;
        }
        event.preventDefault();
        var body = new URLSearchParams();
        body.set("message_id", button.getAttribute("data-message"));
        body.set("value", button.getAttribute("data-value"));
        var csrfField = form.querySelector('input[name="csrf_token"]');
        body.set("csrf_token", csrfField ? csrfField.value : (window.AGREA_CSRF || ""));
        fetch("index.php?action=assistantFeedback", {
            method: "POST",
            credentials: "same-origin",
            headers: { "X-Requested-With": "fetch" },
            body: body
        }).then(function (response) {
            return response.json();
        }).then(function (data) {
            if (!data || !data.ok) {
                return;
            }
            var box = button.parentNode;
            Array.prototype.forEach.call(box.querySelectorAll("[data-assistant-feedback]"), function (other) {
                other.classList.toggle("is-on", Number(other.getAttribute("data-value")) === data.feedback);
            });
        }).catch(function () {});
    });

    syncConversation();
})();
