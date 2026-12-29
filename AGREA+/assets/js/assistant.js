/* ==========================================================================
   AGREA — Assistant: multi-conversation chat, voice, photos, feedback, actions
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
    var photo = document.getElementById("bot-photo");
    var photoName = document.getElementById("bot-photo-name");

    if (!form || !input || !thread) {
        return;
    }

    var voiceOn = false;
    try {
        voiceOn = window.localStorage.getItem("agrea-voice") === "1";
    } catch (e) {}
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
            '<button type="button" class="bot-fb" data-assistant-speak aria-label="Read this answer out loud" title="Listen">🔊</button>' +
            '<button type="button" class="bot-fb" data-assistant-feedback data-message="' + messageId + '" data-value="1" aria-label="Good answer">👍</button>' +
            '<button type="button" class="bot-fb" data-assistant-feedback data-message="' + messageId + '" data-value="-1" aria-label="Bad answer">👎</button>' +
            "</div>";
    }

    function addBubble(role, text, actions, messageId, imageUrl, speakText) {
        var row = document.createElement("div");
        row.className = "bot-msg " + (role === "user" ? "is-user" : "is-bot");
        if (messageId) {
            row.setAttribute("data-message-id", messageId);
        }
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

    function setVoiceUi() {
        if (!toggle) {
            return;
        }
        toggle.setAttribute("aria-pressed", voiceOn ? "true" : "false");
        toggle.classList.toggle("is-on", voiceOn);
        toggle.textContent = voiceOn ? "Voice replies: on" : "Voice replies: off";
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
        var file = null;
        if (photo && photo.files && photo.files.length) {
            file = photo.files[0];
        }
        if (text === "" && !file) {
            return;
        }
        var preview = file && window.URL && window.URL.createObjectURL ? window.URL.createObjectURL(file) : null;
        var userBubble = addBubble("user", text || "📷 Photo", [], 0, preview, "");
        input.value = "";
        if (photoName) {
            photoName.hidden = true;
            photoName.textContent = "";
        }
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
                if (bubble.parentNode) {
                    bubble.parentNode.setAttribute("data-speak", data.reply);
                }
                if (data.conversation_id) {
                    setConversation(data.conversation_id);
                }
                if (data.user_image && userBubble) {
                    var img = userBubble.querySelector(".bot-img");
                    if (img) {
                        img.src = data.user_image;
                    }
                }
                if (photo) {
                    photo.value = "";
                }
                speak(data.reply);
            } else {
                bubble.textContent = (data && data.error) || "Sorry, I could not answer that.";
                if (photo) {
                    photo.value = "";
                }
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

    if (photo) {
        photo.addEventListener("change", function () {
            var file = photo.files && photo.files[0];
            if (photoName) {
                photoName.hidden = !file;
                photoName.textContent = file ? "📎 " + file.name : "";
            }
            if (file && hint) {
                hint.textContent = "Photo ready — add a note or press Send. It will be analysed like a Plant Doctor photo.";
            }
        });
    }

    setVoiceUi();
    if (toggle) {
        toggle.addEventListener("click", function () {
            voiceOn = !voiceOn;
            try {
                window.localStorage.setItem("agrea-voice", voiceOn ? "1" : "0");
            } catch (e) {}
            setVoiceUi();
            if (voiceOn) {
                if (!("speechSynthesis" in window)) {
                    hint.textContent = "This browser cannot speak. Voice replies are unavailable.";
                } else {
                    speak("Voice replies are on.", true);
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

    /* conversations: search + rename */
    var list = document.getElementById("bot-conv-list");
    var empty = document.getElementById("bot-conv-empty");
    var search = document.getElementById("bot-conv-search");
    if (search && list) {
        search.addEventListener("input", function () {
            var q = search.value.trim().toLowerCase();
            var shown = 0;
            Array.prototype.forEach.call(list.children, function (li) {
                var title = (li.getAttribute("data-conv-title") || li.textContent || "").toLowerCase();
                var match = q === "" || title.indexOf(q) !== -1;
                li.hidden = !match;
                if (match) {
                    shown++;
                }
            });
            if (empty) {
                empty.hidden = shown !== 0;
            }
        });
    }
    if (list) {
        list.addEventListener("click", function (event) {
            var button = event.target.closest ? event.target.closest("[data-rename-id]") : null;
            if (!button) {
                return;
            }
            event.preventDefault();
            var current = button.getAttribute("data-rename-title") || "";
            var title = window.prompt("Rename this conversation", current);
            if (title === null) {
                return;
            }
            title = title.trim();
            if (title === "") {
                return;
            }
            var body = new URLSearchParams();
            body.set("conversation_id", button.getAttribute("data-rename-id"));
            body.set("title", title);
            body.set("csrf_token", csrf());
            fetch("index.php?action=assistantRename", {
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
                var li = button.closest("li");
                if (li) {
                    li.setAttribute("data-conv-title", data.title);
                    var strong = li.querySelector(".bot-conv-title");
                    if (strong) {
                        strong.textContent = data.title.length > 46 ? data.title.slice(0, 45) + "…" : data.title;
                    }
                }
                button.setAttribute("data-rename-title", data.title);
            }).catch(function () {});
        });
    }

    /* speak buttons */
    document.addEventListener("click", function (event) {
        if (!event.target.closest) {
            return;
        }
        var speakButton = event.target.closest("[data-assistant-speak]");
        if (!speakButton) {
            return;
        }
        event.preventDefault();
        var row = speakButton.closest(".bot-msg");
        var text = row ? (row.getAttribute("data-speak") || "") : "";
        if (!text) {
            var bubble = speakButton.closest(".bot-bubble");
            text = bubble ? bubble.textContent : "";
        }
        speak(text, true);
    });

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

    /* read the last answer out loud when the page opens and voice replies are on */
    if (voiceOn && thread) {
        var bots = thread.querySelectorAll(".bot-msg.is-bot[data-speak]");
        if (bots.length) {
            var last = bots[bots.length - 1].getAttribute("data-speak");
            if (last) {
                window.setTimeout(function () { speak(last); }, 250);
            }
        }
    }
})();
