/* ==========================================================================
   AGREA — Assistant: multi-conversation chat, voice, feedback, action buttons
   ========================================================================== */
(function () {
    "use strict";

    var form = document.getElementById("bot-form");
    var input = document.getElementById("bot-input");
    var thread = document.getElementById("bot-thread");
    var mic = document.getElementById("bot-mic");
    var hint = document.getElementById("bot-hint");
    var toggle = document.getElementById("bot-voice-toggle");
    var conversationField = document.getElementById("bot-conversation");
    var shell = document.querySelector(".bot-shell");

    if (!form || !input || !thread) {
        return;
    }

    var voiceOn = false;
    var localeMap = { en: "en-US", fr: "fr-FR", ar: "ar-TN" };
    var speechLang = localeMap[(window.AGREA_LOCALE || "en").slice(0, 2)] || "en-US";

    function languageOf(text) {
        if (/[\u0600-\u06FF]/.test(text)) {
            return "ar-TN";
        }
        if (/\b(le|la|les|des|une|est|pour|avec|bonjour|merci|m[ée]t[ée]o|plante|maladie)\b/i.test(text)) {
            return "fr-FR";
        }
        return "en-US";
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

    function csrf() {
        var field = form.querySelector('input[name="csrf_token"]');
        return field ? field.value : (window.AGREA_CSRF || "");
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
        if (messageId) {
            row.setAttribute("data-message-id", messageId);
        }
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

    function speak(text) {
        if (!voiceOn || !("speechSynthesis" in window)) {
            return;
        }
        try {
            window.speechSynthesis.cancel();
            var utterance = new SpeechSynthesisUtterance(String(text).replace(/\*\*/g, ""));
            utterance.lang = speechLang;
            utterance.rate = 1;
            window.speechSynthesis.speak(utterance);
        } catch (e) {}
    }

    function setConversation(id) {
        if (!id) {
            return;
        }
        if (conversationField) {
            conversationField.value = String(id);
        }
        if (shell) {
            shell.setAttribute("data-conversation", String(id));
        }
        try {
            var url = new URL(window.location.href);
            url.searchParams.set("c", String(id));
            window.history.replaceState(null, "", url.toString());
        } catch (e) {}
    }

    function send(text) {
        text = (text || "").trim();
        if (text === "") {
            return;
        }
        addBubble("user", text);
        input.value = "";
        var bubble = addBubble("bot", "…");
        bubble.classList.add("is-typing");

        var body = new FormData(form);
        body.set("message", text);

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
                speechLang = localeMap[(data.lang || "en")] || languageOf(data.reply);
                bubble.innerHTML = format(data.reply) + actionsHtml(data.actions || []) + feedbackHtml(data.message_id || 0);
                if (data.conversation_id) {
                    setConversation(data.conversation_id);
                }
                speak(data.reply);
            } else {
                bubble.textContent = (data && data.error) || "Sorry, I could not answer that.";
            }
            thread.scrollTop = thread.scrollHeight;
        }).catch(function () {
            bubble.classList.remove("is-typing");
            bubble.textContent = "The assistant could not be reached. Check your connection and try again.";
        });
    }

    form.addEventListener("submit", function (event) {
        event.preventDefault();
        send(input.value);
    });

    Array.prototype.forEach.call(document.querySelectorAll("[data-bot-suggest]"), function (button) {
        button.addEventListener("click", function () {
            send(button.getAttribute("data-bot-suggest") || "");
        });
    });

    if (toggle) {
        toggle.addEventListener("click", function () {
            voiceOn = !voiceOn;
            toggle.setAttribute("aria-pressed", voiceOn ? "true" : "false");
            toggle.textContent = voiceOn ? "Voice replies: on" : "Voice replies: off";
            if (voiceOn) {
                if (!("speechSynthesis" in window)) {
                    hint.textContent = "This browser cannot speak. Voice replies are unavailable.";
                } else {
                    speak("Voice replies are on.");
                }
            } else if ("speechSynthesis" in window) {
                window.speechSynthesis.cancel();
            }
        });
    }

    var Recognition = window.SpeechRecognition || window.webkitSpeechRecognition;
    if (!Recognition) {
        if (mic) {
            mic.disabled = true;
            mic.title = "Voice input is not supported in this browser";
        }
        if (hint) {
            hint.textContent = "Voice input is not supported in this browser — type your question instead.";
        }
    } else if (mic) {
        mic.addEventListener("click", function () {
            var recognition = new Recognition();
            recognition.lang = speechLang;
            recognition.interimResults = false;
            recognition.maxAlternatives = 1;

            mic.classList.add("is-listening");
            if (hint) {
                hint.textContent = "Listening… speak now.";
            }

            recognition.onresult = function (event) {
                var transcript = event.results[0][0].transcript;
                mic.classList.remove("is-listening");
                if (hint) {
                    hint.textContent = "Voice input works in Chrome, Edge and Safari.";
                }
                send(transcript);
            };
            recognition.onerror = function () {
                mic.classList.remove("is-listening");
                if (hint) {
                    hint.textContent = "Microphone error — check the permission, or type instead.";
                }
            };
            recognition.onend = function () {
                mic.classList.remove("is-listening");
            };

            try {
                recognition.start();
            } catch (e) {
                mic.classList.remove("is-listening");
            }
        });
    }

    /* feedback 👍 / 👎 */
    document.addEventListener("click", function (event) {
        if (!event.target.closest) {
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
        body.set("csrf_token", csrf());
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
})();
