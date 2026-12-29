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
    var imageField = document.getElementById("agrea-aw-image");
    var photoNote = document.getElementById("agrea-aw-photo-note");
    var voiceButton = document.getElementById("agrea-aw-voice");

    var conversationId = 0;
    try {
        conversationId = parseInt(window.sessionStorage.getItem("agrea_aw_conv") || "0", 10) || 0;
    } catch (e) {}

    var voiceOn = false;
    try {
        voiceOn = window.localStorage.getItem("agrea-voice") === "1";
    } catch (e) {}
    var speechLang = "en-US";

    function languageOf(text) {
        if (/[\u0600-\u06FF]/.test(text)) {
            return "ar-TN";
        }
        if (/\b(le|la|les|des|une|est|pour|avec|bonjour|merci|m[ée]t[ée]o|plante|maladie)\b/i.test(text)) {
            return "fr-FR";
        }
        return "en-US";
    }

    function syncVoiceUi() {
        if (!voiceButton) {
            return;
        }
        voiceButton.setAttribute("aria-pressed", voiceOn ? "true" : "false");
        voiceButton.classList.toggle("is-on", voiceOn);
    }

    function speak(text, force) {
        if ((!voiceOn && !force) || !("speechSynthesis" in window)) {
            return;
        }
        try {
            window.speechSynthesis.cancel();
            var clean = String(text || "").replace(/\*\*/g, "").replace(/[•●]/g, "").replace(/\s+/g, " ").trim();
            if (!clean) {
                return;
            }
            var utterance = new SpeechSynthesisUtterance(clean);
            utterance.lang = force ? languageOf(clean) : speechLang;
            utterance.rate = 1;
            window.speechSynthesis.speak(utterance);
        } catch (e) {}
    }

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
            '<button type="button" class="bot-fb" data-assistant-speak aria-label="Read this answer out loud" title="Listen">🔊</button>' +
            '<button type="button" class="bot-fb" data-assistant-feedback data-message="' + messageId + '" data-value="1" aria-label="Good answer">👍</button>' +
            '<button type="button" class="bot-fb" data-assistant-feedback data-message="' + messageId + '" data-value="-1" aria-label="Bad answer">👎</button>' +
            "</div>";
    }

    function addBubble(role, text, actions, messageId, imageUrl, speakText) {
        var row = document.createElement("div");
        row.className = "bot-msg " + (role === "user" ? "is-user" : "is-bot");
        if (role !== "user") {
            row.setAttribute("data-speak", speakText || text || "");
        }
        var avatar = document.createElement("span");
        avatar.className = "bot-avatar";
        avatar.setAttribute("aria-hidden", "true");
        avatar.textContent = role === "user" ? "U" : "A";
        var bubble = document.createElement("div");
        bubble.className = "bot-bubble";
        bubble.innerHTML = format(text) + actionsHtml(actions) + feedbackHtml(messageId);
        if (imageUrl) {
            var img = document.createElement("img");
            img.className = "bot-img";
            img.src = imageUrl;
            img.alt = "Photo sent with the question";
            bubble.insertBefore(img, bubble.firstChild);
        }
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

    if (imageField) {
        imageField.addEventListener("change", function () {
            var file = imageField.files && imageField.files[0];
            if (photoNote) {
                photoNote.hidden = !file;
                photoNote.textContent = file ? "📎 " + file.name + " ready to send" : "";
            }
        });
    }

    syncVoiceUi();
    if (voiceButton) {
        voiceButton.addEventListener("click", function () {
            voiceOn = !voiceOn;
            try {
                window.localStorage.setItem("agrea-voice", voiceOn ? "1" : "0");
            } catch (e) {}
            syncVoiceUi();
            if (voiceOn) {
                speak("Voice replies are on.", true);
            } else if ("speechSynthesis" in window) {
                window.speechSynthesis.cancel();
            }
        });
    }

    form.addEventListener("submit", function (event) {
        event.preventDefault();
        var text = (input ? input.value : "").trim();
        var file = imageField && imageField.files && imageField.files.length ? imageField.files[0] : null;
        if (text === "" && !file) {
            return;
        }
        var preview = file && window.URL && window.URL.createObjectURL ? window.URL.createObjectURL(file) : null;
        if (input) {
            input.value = "";
        }
        if (photoNote) {
            photoNote.hidden = true;
            photoNote.textContent = "";
        }
        var userBubble = addBubble("user", text || "📷 Photo", [], 0, preview, "");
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
                speechLang = languageOf(data.reply);
                bubble.innerHTML = format(data.reply) + actionsHtml(data.actions || []) + feedbackHtml(data.message_id || 0);
                if (bubble.parentNode) {
                    bubble.parentNode.setAttribute("data-speak", data.reply);
                }
                if (data.conversation_id) {
                    conversationId = data.conversation_id;
                    syncConversation();
                }
                if (data.user_image && userBubble) {
                    var img = userBubble.querySelector(".bot-img");
                    if (img) {
                        img.src = data.user_image;
                    }
                }
                if (imageField) {
                    imageField.value = "";
                }
                speak(data.reply);
            } else {
                bubble.textContent = (data && data.error) || "Sorry, I could not answer that.";
                if (imageField) {
                    imageField.value = "";
                }
            }
            thread.scrollTop = thread.scrollHeight;
        }).catch(function () {
            bubble.classList.remove("is-typing");
            bubble.textContent = "The assistant could not be reached.";
        });
    });

    /* feedback + speak buttons inside the widget thread */
    thread.addEventListener("click", function (event) {
        if (!event.target.closest) {
            return;
        }
        var speakButton = event.target.closest("[data-assistant-speak]");
        if (speakButton) {
            event.preventDefault();
            var row = speakButton.closest(".bot-msg");
            speak(row ? (row.getAttribute("data-speak") || "") : "", true);
            return;
        }
        var button = event.target.closest("[data-assistant-feedback]");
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
