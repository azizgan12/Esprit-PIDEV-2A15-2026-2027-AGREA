/* ==========================================================================
   AGREA — Equipment map + "Near me" (Leaflet + OpenStreetMap)
   ========================================================================== */
(function () {
    "use strict";

    var mapEl = document.getElementById("eq-map");
    if (!mapEl || !window.L) {
        return;
    }

    var cards = Array.prototype.slice.call(document.querySelectorAll(".eq-card[data-eq-lat]")).filter(function (card) {
        return (card.getAttribute("data-eq-lat") || "") !== "" && (card.getAttribute("data-eq-lng") || "") !== "";
    });

    var map = L.map(mapEl, { scrollWheelZoom: false }).setView([34.0, 9.5], 6);
    L.tileLayer("https://tile.openstreetmap.org/{z}/{x}/{y}.png", {
        maxZoom: 19,
        attribution: "&copy; OpenStreetMap contributors"
    }).addTo(map);

    var markers = [];
    cards.forEach(function (card) {
        var lat = parseFloat(card.getAttribute("data-eq-lat"));
        var lng = parseFloat(card.getAttribute("data-eq-lng"));
        if (isNaN(lat) || isNaN(lng)) {
            return;
        }
        var link = card.querySelector(".eq-card-body h3 a");
        var title = link ? link.textContent : "Equipment";
        var marker = L.marker([lat, lng]).addTo(map);
        marker.bindPopup(
            "<strong>" + title.replace(/[<>&]/g, "") + "</strong><br>" +
            '<a href="' + (link ? link.getAttribute("href") : "#") + '">Open</a>'
        );
        markers.push(marker);
    });
    if (markers.length) {
        map.fitBounds(L.featureGroup(markers).getBounds().pad(0.25));
    }

    var button = document.getElementById("eq-near-btn");
    var note = document.getElementById("eq-near-note");
    if (!button) {
        return;
    }
    if (!navigator.geolocation) {
        button.disabled = true;
        if (note) {
            note.textContent = "Geolocation is not supported by this browser.";
        }
        return;
    }

    function distanceKm(a, b) {
        var radius = 6371;
        var dLat = (b.lat - a.lat) * Math.PI / 180;
        var dLng = (b.lng - a.lng) * Math.PI / 180;
        var s = Math.sin(dLat / 2) * Math.sin(dLat / 2)
            + Math.cos(a.lat * Math.PI / 180) * Math.cos(b.lat * Math.PI / 180)
            * Math.sin(dLng / 2) * Math.sin(dLng / 2);
        return radius * 2 * Math.atan2(Math.sqrt(s), Math.sqrt(1 - s));
    }

    button.addEventListener("click", function () {
        if (note) {
            note.textContent = "Locating…";
        }
        navigator.geolocation.getCurrentPosition(function (position) {
            var me = { lat: position.coords.latitude, lng: position.coords.longitude };

            var sorted = cards.map(function (card) {
                var lat = parseFloat(card.getAttribute("data-eq-lat"));
                var lng = parseFloat(card.getAttribute("data-eq-lng"));
                var d = (isNaN(lat) || isNaN(lng)) ? Infinity : distanceKm(me, { lat: lat, lng: lng });
                return { card: card, distance: d };
            }).sort(function (a, b) { return a.distance - b.distance; });

            var grid = document.querySelector(".eq-grid");
            if (grid) {
                sorted.forEach(function (entry) {
                    if (grid.contains(entry.card)) {
                        grid.appendChild(entry.card);
                    }
                });
            }

            sorted.forEach(function (entry) {
                if (!isFinite(entry.distance)) {
                    return;
                }
                var badge = entry.card.querySelector(".eq-distance");
                if (!badge) {
                    badge = document.createElement("span");
                    badge.className = "eq-distance";
                    var body = entry.card.querySelector(".eq-card-body");
                    if (body) {
                        body.appendChild(badge);
                    }
                }
                badge.textContent = entry.distance < 1
                    ? Math.round(entry.distance * 1000) + " m"
                    : entry.distance.toFixed(1) + " km";
                entry.card.classList.add("is-near");
            });

            L.circleMarker([me.lat, me.lng], {
                radius: 7, color: "#1F4531", fillColor: "#6FCF8C", fillOpacity: 0.9
            }).addTo(map).bindPopup("You are here");

            if (note) {
                note.textContent = sorted.length
                    ? "Sorted by distance from your position."
                    : "No equipment has map coordinates yet.";
            }
        }, function () {
            if (note) {
                note.textContent = "Location access denied — allow it in the browser to sort by distance.";
            }
        });
    });
})();
