/* AGREA — form validation (no HTML5 validation).
   Each field lists its rules in data-rules="required|email|maxlen:100".
   A wrong field turns red and the reason is written above it. */
(function () {
    "use strict";

    var checks = {
        email: function (v) {
            return /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v) ? "" : "Enter a valid email address, like name@example.com.";
        },
        phone: function (v) {
            var digits = v.replace(/[\s().-]/g, "");
            return /^(\+|00)?[0-9]{8,15}$/.test(digits) ? "" : "Enter a valid phone number, like +216 12 345 678.";
        },
        cin: function (v) { return /^[0-9]{8}$/.test(v) ? "" : "CIN must be exactly 8 digits."; },
        code: function (v) { return /^[0-9]{6}$/.test(v) ? "" : "Enter the 6-digit code."; },
        person: function (v) {
            return /^[\p{L}\p{M}][\p{L}\p{M} .'’()-]*$/u.test(v) ? "" : "Use letters only (spaces, hyphens and apostrophes are allowed).";
        },
        coords: function (v) {
            var m = v.match(/^(-?\d{1,3}(?:\.\d+)?)\s*[,;\s]\s*(-?\d{1,3}(?:\.\d+)?)$/);
            return m && Math.abs(m[1]) <= 90 && Math.abs(m[2]) <= 180 ? "" : "Enter coordinates like 36.8065, 10.1815.";
        },
        number: function (v) { return /^-?([0-9]+(\.[0-9]+)?|\.[0-9]+)$/.test(v) ? "" : "Enter a number (use a dot for decimals)."; },
        int: function (v) { return /^-?[0-9]+$/.test(v) ? "" : "Enter a whole number."; },
        min: function (v, limit) { return Number(v) >= Number(limit) ? "" : "The value must be at least " + limit + "."; },
        max: function (v, limit) { return Number(v) <= Number(limit) ? "" : "The value must be at most " + limit + "."; },
        minlen: function (v, limit) { return v.length >= Number(limit) ? "" : "Use at least " + limit + " characters."; },
        maxlen: function (v, limit) { return v.length <= Number(limit) ? "" : "Use no more than " + limit + " characters."; },
        strong: function (v) {
            return v.length >= 8 && /[A-Z]/.test(v) && /[a-z]/.test(v) && /[0-9]/.test(v) && /[^A-Za-z0-9\s]/.test(v)
                ? "" : "Use 8+ characters with uppercase, lowercase, a number and a symbol.";
        },
        match: function (v, id) {
            var other = document.getElementById(id);
            return other && other.value === v ? "" : "The two passwords do not match.";
        },
        birthdate: function (v) {
            var date = new Date(v + "T00:00:00");
            return !isNaN(date) && date <= new Date() && date.getFullYear() >= 1900
                ? "" : "Enter a real birth date that is not in the future.";
        },
        after: function (v, id) {
            var other = document.getElementById(id);
            return !other || !other.value || v >= other.value ? "" : "The end date cannot be before the start date.";
        }
    };

    function fieldValue(field) {
        if (field.tagName === "FIELDSET") {
            var picked = field.querySelector("input:checked");
            return picked ? picked.value : "";
        }
        if (field.type === "password") return field.value;
        // Browsers submit line breaks as two characters.
        if (field.tagName === "TEXTAREA") return field.value.trim().replace(/\r?\n/g, "\r\n");
        return field.value.trim();
    }

    function fileProblem(field, rules) {
        var file = field.files && field.files[0];
        if (!file) return rules.indexOf("required") !== -1 ? "Choose a file." : "";
        for (var i = 0; i < rules.length; i++) {
            if (rules[i].indexOf("filemb:") === 0 && file.size > Number(rules[i].slice(7)) * 1024 * 1024) {
                return "The file must be " + rules[i].slice(7) + " MB or smaller.";
            }
        }
        var accepted = (field.getAttribute("accept") || "").split(",").filter(Boolean);
        return accepted.length && accepted.indexOf(file.type) === -1 ? "This file type is not allowed." : "";
    }

    function problem(field) {
        // A date typed only halfway has an empty value.
        if (field.validity && field.validity.badInput) return "Complete the date.";
        var rules = (field.getAttribute("data-rules") || "").split("|").filter(Boolean);
        if (field.type === "file") return fileProblem(field, rules);
        var value = fieldValue(field);
        if (value === "") return rules.indexOf("required") !== -1 ? "This field is required." : "";
        for (var i = 0; i < rules.length; i++) {
            var colon = rules[i].indexOf(":");
            var name = colon === -1 ? rules[i] : rules[i].slice(0, colon);
            var argument = colon === -1 ? "" : rules[i].slice(colon + 1);
            var message = checks[name] ? checks[name](value, argument) : "";
            if (message) return message;
        }
        return "";
    }

    var counter = 0;

    function show(field, message) {
        var anchor = field.closest(".password-wrap, .pd-compose-attach, .pd-dropzone, .video-picker") || field;
        var note = field.agrNote;
        if (!message) {
            if (note) note.remove();
            field.agrNote = null;
            field.classList.remove("is-invalid");
            field.removeAttribute("aria-invalid");
            field.removeAttribute("aria-describedby");
            return;
        }
        if (!note) {
            note = document.createElement("span");
            note.className = "field-error";
            note.id = "field-error-" + (++counter);
            note.setAttribute("role", "alert");
            anchor.parentNode.insertBefore(note, anchor);
            field.agrNote = note;
        }
        if (note.getAttribute("data-message") !== message) {
            note.setAttribute("data-message", message);
            note.textContent = message;
        }
        field.classList.add("is-invalid");
        field.setAttribute("aria-invalid", "true");
        field.setAttribute("aria-describedby", note.id);
    }

    function active(field) {
        var hidden = field.closest("[data-show-when]");
        return !field.disabled && !(hidden && hidden.hidden);
    }

    function validate(field) {
        var message = active(field) ? problem(field) : "";
        show(field, message);
        return !message;
    }

    // Capture phase: runs before any other submit handler (confirm boxes, spinners).
    document.addEventListener("submit", function (event) {
        var form = event.target;
        var first = null;
        form.querySelectorAll("[data-rules]").forEach(function (field) {
            if (!validate(field) && !first) first = field;
        });
        if (first) {
            event.preventDefault();
            event.stopImmediatePropagation();
            var target = first.tagName === "FIELDSET" ? first.querySelector("input:not(:disabled)") : first;
            if (target) target.focus();
        }
    }, true);

    // Check a field when the user leaves it, then keep the message up to date.
    function live(event) {
        var field = event.target.closest && event.target.closest("[data-rules]");
        if (!field) return;
        if (event.type === "focusout") {
            if (field.tagName !== "FIELDSET" && field.value !== "") validate(field);
        } else if (field.agrNote || event.type === "change") {
            validate(field);
        }
    }
    ["input", "change", "focusout"].forEach(function (type) { document.addEventListener(type, live); });

    // Blocks that only apply to one radio choice (authenticator setup).
    function toggleBlocks() {
        document.querySelectorAll("[data-show-when]").forEach(function (block) {
            var parts = block.getAttribute("data-show-when").split("=");
            var form = block.closest("form");
            var picked = form.querySelector('input[name="' + parts[0] + '"]:checked');
            block.hidden = !picked || picked.value !== parts[1];
        });
    }
    document.addEventListener("change", toggleBlocks);
    toggleBlocks();

    document.querySelectorAll("form").forEach(function (form) { form.noValidate = true; });
})();
