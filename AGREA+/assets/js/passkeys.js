/* ==========================================================================
   AGREA — passkeys (WebAuthn): sign in with Face ID / Windows Hello,
   and register a new passkey from the profile page.
   ========================================================================== */
(function () {
    "use strict";

    function b64urlToBytes(value) {
        var base64 = String(value || "").replace(/-/g, "+").replace(/_/g, "/");
        while (base64.length % 4) {
            base64 += "=";
        }
        var binary = atob(base64);
        var bytes = new Uint8Array(binary.length);
        for (var i = 0; i < binary.length; i++) {
            bytes[i] = binary.charCodeAt(i);
        }
        return bytes;
    }

    function bytesToB64url(buffer) {
        var bytes = new Uint8Array(buffer);
        var binary = "";
        for (var i = 0; i < bytes.length; i++) {
            binary += String.fromCharCode(bytes[i]);
        }
        return btoa(binary).replace(/\+/g, "-").replace(/\//g, "_").replace(/=+$/, "");
    }

    function csrfToken() {
        var field = document.querySelector('input[name="csrf_token"]');
        if (field && field.value) {
            return field.value;
        }
        return window.AGREA_CSRF || "";
    }

    function call(action, payload) {
        var body = new URLSearchParams();
        if (payload) {
            body.set("payload", JSON.stringify(payload));
        }
        body.set("csrf_token", csrfToken());
        return fetch("index.php?action=" + action, {
            method: "POST",
            credentials: "same-origin",
            headers: {
                "Content-Type": "application/x-www-form-urlencoded;charset=UTF-8",
                "X-Requested-With": "fetch"
            },
            body: body.toString()
        }).then(function (response) {
            return response.json();
        });
    }

    function options(action) {
        return fetch("index.php?action=" + action, {
            credentials: "same-origin",
            headers: { "X-Requested-With": "fetch" }
        }).then(function (response) {
            return response.json();
        });
    }

    function supported() {
        return !!(window.PublicKeyCredential && navigator.credentials && navigator.credentials.create && navigator.credentials.get);
    }

    function showMessage(target, text) {
        if (!target) {
            return;
        }
        target.textContent = text;
        target.hidden = false;
    }

    /* ---------------------------------------------------------- sign in */
    var loginButton = document.getElementById("passkey-login-btn");
    var loginError = document.getElementById("passkey-login-error");
    if (loginButton) {
        if (!supported()) {
            loginButton.hidden = true;
        } else {
            loginButton.addEventListener("click", function () {
                loginButton.disabled = true;
                if (loginError) {
                    loginError.hidden = true;
                }
                options("passkeyLoginOptions").then(function (data) {
                    if (data.error) {
                        throw new Error(data.error);
                    }
                    return navigator.credentials.get({
                        publicKey: {
                            challenge: b64urlToBytes(data.challenge),
                            rpId: data.rpId,
                            timeout: data.timeout || 60000,
                            userVerification: data.userVerification || "preferred",
                            allowCredentials: (data.allowCredentials || []).map(function (item) {
                                return { type: "public-key", id: b64urlToBytes(item.id) };
                            })
                        }
                    });
                }).then(function (credential) {
                    return call("passkeyLogin", {
                        id: credential.id,
                        rawId: bytesToB64url(credential.rawId),
                        clientDataJSON: bytesToB64url(credential.response.clientDataJSON),
                        authenticatorData: bytesToB64url(credential.response.authenticatorData),
                        signature: bytesToB64url(credential.response.signature),
                        userHandle: credential.response.userHandle ? bytesToB64url(credential.response.userHandle) : null
                    });
                }).then(function (result) {
                    if (result.ok) {
                        window.location.href = result.redirect || "index.php?action=home";
                    } else {
                        throw new Error(result.error || "The passkey was refused.");
                    }
                }).catch(function (error) {
                    loginButton.disabled = false;
                    showMessage(loginError, error && error.message ? error.message : "Passkey sign-in failed.");
                });
            });
        }
    }

    /* ---------------------------------------------------------- register */
    var addButton = document.getElementById("passkey-add-btn");
    var registerError = document.getElementById("passkey-register-error");
    if (addButton) {
        if (!supported()) {
            addButton.disabled = true;
            showMessage(registerError, "This browser does not support passkeys. Use Chrome, Edge or Safari on a device with Face ID / Windows Hello.");
        } else {
            addButton.addEventListener("click", function () {
                addButton.disabled = true;
                if (registerError) {
                    registerError.hidden = true;
                }
                options("passkeyRegisterOptions").then(function (data) {
                    if (data.error) {
                        throw new Error(data.error);
                    }
                    return navigator.credentials.create({
                        publicKey: {
                            challenge: b64urlToBytes(data.challenge),
                            rp: data.rp,
                            user: {
                                id: b64urlToBytes(data.user.id),
                                name: data.user.name,
                                displayName: data.user.displayName
                            },
                            pubKeyCredParams: data.pubKeyCredParams,
                            authenticatorSelection: data.authenticatorSelection,
                            timeout: data.timeout || 60000,
                            attestation: data.attestation || "none",
                            excludeCredentials: (data.excludeCredentials || []).map(function (item) {
                                return { type: "public-key", id: b64urlToBytes(item.id) };
                            })
                        }
                    });
                }).then(function (credential) {
                    return call("passkeyRegister", {
                        clientDataJSON: bytesToB64url(credential.response.clientDataJSON),
                        attestationObject: bytesToB64url(credential.response.attestationObject)
                    });
                }).then(function (result) {
                    if (result.ok) {
                        window.location.reload();
                    } else {
                        throw new Error(result.error || "The passkey could not be saved.");
                    }
                }).catch(function (error) {
                    addButton.disabled = false;
                    showMessage(registerError, error && error.message ? error.message : "The passkey could not be saved.");
                });
            });
        }
    }
})();
