/* AGREA — map location picker (Leaflet + OpenStreetMap, no API key needed) */
(function () {
    "use strict";

    var DEFAULT_CENTER = [34.0, 9.5];   /* Tunisia */
    var DEFAULT_ZOOM = 6;

    /* "36.8065, 10.1815" | "36.8065 10.1815" | "36.8065;10.1815" | a Google Maps link with @lat,lng */
    function parseCoordinates(text) {
        text = String(text || "").trim();
        if (!text) return null;
        var m = text.match(/(-?\d{1,3}(?:\.\d+)?)\s*[,;\s]\s*(-?\d{1,3}(?:\.\d+)?)/);
        if (!m) return false;
        var lat = parseFloat(m[1]), lng = parseFloat(m[2]);
        if (isNaN(lat) || isNaN(lng) || lat < -90 || lat > 90 || lng < -180 || lng > 180) return false;
        return { lat: lat, lng: lng };
    }
    window.AGREA_parseCoordinates = parseCoordinates;

    function fmt(n) { return (Math.round(n * 1e7) / 1e7).toString(); }

    function baseLayers() {
        var street = L.tileLayer("https://tile.openstreetmap.org/{z}/{x}/{y}.png", {
            maxZoom: 19, attribution: "&copy; OpenStreetMap contributors"
        });
        var satellite = L.tileLayer("https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}", {
            maxZoom: 19, attribution: "Tiles &copy; Esri"
        });
        return { "Map": street, "Satellite": satellite };
    }

    function whenLeaflet(fn) {
        if (window.L) return fn();
        var tries = 0;
        var timer = setInterval(function () {
            if (window.L) { clearInterval(timer); fn(); }
            else if (++tries > 100) clearInterval(timer);
        }, 100);
    }

    /* ---------- Read-only map on the farm page ---------- */
    function initViewer(el) {
        var lat = parseFloat(el.getAttribute("data-lat")), lng = parseFloat(el.getAttribute("data-lng"));
        if (isNaN(lat) || isNaN(lng)) return;
        var layers = baseLayers();
        var map = L.map(el, { layers: [layers.Map], scrollWheelZoom: false }).setView([lat, lng], 14);
        L.control.layers(layers).addTo(map);
        L.marker([lat, lng]).addTo(map);
    }

    /* ---------- Picker in the farm forms ---------- */
    function initPicker(root) {
        var form = root.closest("form");
        var mapEl = root.querySelector(".map-canvas");
        var locationInput = root.querySelector("#location");
        var coordsInput = root.querySelector("[data-coordinates]");
        var latInput = root.querySelector('input[name="latitude"]');
        var lngInput = root.querySelector('input[name="longitude"]');
        var searchInput = root.querySelector("[data-map-search]");
        var searchBtn = root.querySelector("[data-map-search-btn]");
        var locateBtn = root.querySelector("[data-map-locate]");

        var messageBox = root.querySelector("[data-map-message]");

        function say(text) {
            messageBox.textContent = text;
            messageBox.hidden = !text;
        }

        var layers = baseLayers();
        var map = L.map(mapEl, { layers: [layers.Map] });
        L.control.layers(layers).addTo(map);
        var marker = null;
        /* The address text is auto-filled until the user edits it by hand */
        var autoText = !locationInput.value.trim();
        locationInput.addEventListener("input", function (e) { if (e.isTrusted) autoText = false; });

        function notify(field) {
            field.dispatchEvent(new Event("input", { bubbles: true }));
        }

        function setPoint(lat, lng, opts) {
            opts = opts || {};
            say("");
            latInput.value = fmt(lat);
            lngInput.value = fmt(lng);
            coordsInput.value = fmt(lat) + ", " + fmt(lng);
            notify(coordsInput);
            if (!marker) {
                marker = L.marker([lat, lng], { draggable: true }).addTo(map);
                marker.on("dragend", function () {
                    var p = marker.getLatLng();
                    setPoint(p.lat, p.lng, { reverse: true });
                });
            } else {
                marker.setLatLng([lat, lng]);
            }
            if (opts.fly) map.flyTo([lat, lng], Math.max(map.getZoom(), opts.zoom || 14));
            if (opts.reverse) reverseGeocode(lat, lng);
        }

        function clearPoint() {
            latInput.value = ""; lngInput.value = "";
            if (marker) { map.removeLayer(marker); marker = null; }
        }

        function reverseGeocode(lat, lng) {
            var fallback = fmt(lat) + ", " + fmt(lng);
            if (locationInput.value.trim() && !autoText) return;
            locationInput.value = fallback;           /* instant fallback, replaced if the lookup works */
            autoText = true;
            notify(locationInput);
            fetch("https://nominatim.openstreetmap.org/reverse?format=jsonv2&zoom=14&lat=" + lat + "&lon=" + lng, {
                headers: { "Accept": "application/json" }
            }).then(function (r) { return r.json(); }).then(function (data) {
                if (!autoText || !data || !data.display_name) return;
                locationInput.value = data.display_name.slice(0, 255);
                notify(locationInput);
            }).catch(function () { /* keep the coordinates as the location text */ });
        }

        map.on("click", function (e) { setPoint(e.latlng.lat, e.latlng.lng, { reverse: true }); });

        /* Typing coordinates */
        function commitCoordinates() {
            var parsed = parseCoordinates(coordsInput.value);
            if (parsed === null) { clearPoint(); return; }
            if (parsed === false) return;             /* the form validator shows the red message */
            setPoint(parsed.lat, parsed.lng, { fly: true, reverse: true });
        }
        coordsInput.addEventListener("change", commitCoordinates);
        coordsInput.addEventListener("keydown", function (e) {
            if (e.key === "Enter") { e.preventDefault(); commitCoordinates(); }
        });

        /* Searching a place name */
        function runSearch() {
            var q = searchInput.value.trim();
            if (!q) { say("Type a place to search for."); return; }
            say("");
            searchBtn.disabled = true;
            fetch("https://nominatim.openstreetmap.org/search?format=jsonv2&limit=1&q=" + encodeURIComponent(q), {
                headers: { "Accept": "application/json" }
            }).then(function (r) { return r.json(); }).then(function (results) {
                if (!results.length) { say("No place found. Try another search or click the map."); return; }
                var hit = results[0];
                if (!locationInput.value.trim() || autoText) {
                    locationInput.value = String(hit.display_name || q).slice(0, 255);
                    autoText = true;
                    notify(locationInput);
                }
                setPoint(parseFloat(hit.lat), parseFloat(hit.lon), { fly: true, zoom: 13 });
            }).catch(function () {
                say("The place search is unavailable right now. Click the map or type coordinates instead.");
            }).then(function () { searchBtn.disabled = false; });
        }
        searchBtn.addEventListener("click", runSearch);
        searchInput.addEventListener("keydown", function (e) {
            if (e.key === "Enter") { e.preventDefault(); runSearch(); }
        });

        /* Use the device position */
        locateBtn.addEventListener("click", function () {
            if (!navigator.geolocation) { say("Your browser cannot share its position."); return; }
            locateBtn.disabled = true;
            navigator.geolocation.getCurrentPosition(function (pos) {
                setPoint(pos.coords.latitude, pos.coords.longitude, { fly: true, zoom: 15, reverse: true });
                locateBtn.disabled = false;
            }, function () {
                say("Could not get your position. Allow location access, or click the map.");
                locateBtn.disabled = false;
            }, { enableHighAccuracy: true, timeout: 10000 });
        });

        /* Initial state */
        var start = parseCoordinates(coordsInput.value);
        if (start) {
            map.setView([start.lat, start.lng], 14);
            setPoint(start.lat, start.lng);
        } else {
            map.setView(DEFAULT_CENTER, DEFAULT_ZOOM);
        }
        setTimeout(function () { map.invalidateSize(); }, 200);

        /* Keep hidden fields in sync even if the user submits right after typing */
        if (form) form.addEventListener("submit", function () {
            var parsed = parseCoordinates(coordsInput.value);
            if (parsed) { latInput.value = fmt(parsed.lat); lngInput.value = fmt(parsed.lng); }
            else if (parsed === null) { latInput.value = ""; lngInput.value = ""; }
        }, true);
    }

    function boot() {
        whenLeaflet(function () {
            document.querySelectorAll("[data-location-picker]").forEach(function (el) {
                if (!el.dataset.ready) { el.dataset.ready = "1"; initPicker(el); }
            });
            document.querySelectorAll("#farm-map-view").forEach(function (el) {
                if (!el.dataset.ready) { el.dataset.ready = "1"; initViewer(el); }
            });
        });
    }
    if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", boot);
    else boot();
})();
