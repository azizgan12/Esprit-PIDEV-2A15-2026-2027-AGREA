/* AGREA — Trees Statistics page: record filter, column sort, farm map */
(function () {
    "use strict";

    var table = document.getElementById("ts-records");
    if (table) {
        var body = table.tBodies[0];
        var filter = document.getElementById("ts-filter");
        var counter = document.getElementById("ts-count");

        function applyFilter() {
            var q = (filter.value || "").toLowerCase().trim();
            var shown = 0;
            Array.prototype.forEach.call(body.rows, function (row) {
                var match = !q || row.textContent.toLowerCase().indexOf(q) !== -1;
                row.hidden = !match;
                if (match) shown++;
            });
            counter.textContent = q ? shown + " of " + body.rows.length + " shown" : "";
        }
        filter.addEventListener("input", applyFilter);

        Array.prototype.forEach.call(table.tHead.rows[0].cells, function (th, index) {
            th.tabIndex = 0;
            th.style.cursor = "pointer";
            function sort() {
                var asc = th.getAttribute("aria-sort") !== "ascending";
                Array.prototype.forEach.call(th.parentNode.cells, function (c) { c.removeAttribute("aria-sort"); });
                th.setAttribute("aria-sort", asc ? "ascending" : "descending");
                var numeric = th.getAttribute("data-sort") === "num";
                var rows = Array.prototype.slice.call(body.rows);
                rows.sort(function (a, b) {
                    var x = a.cells[index].textContent.trim(), y = b.cells[index].textContent.trim();
                    var r = numeric ? parseFloat(x.replace(/,/g, "")) - parseFloat(y.replace(/,/g, "")) : x.localeCompare(y);
                    return asc ? r : -r;
                });
                rows.forEach(function (r) { body.appendChild(r); });
            }
            th.addEventListener("click", sort);
            th.addEventListener("keydown", function (e) { if (e.key === "Enter" || e.key === " ") { e.preventDefault(); sort(); } });
        });
    }

    var mapEl = document.getElementById("ts-map");
    if (mapEl) {
        var points = [];
        try { points = JSON.parse(mapEl.getAttribute("data-points") || "[]"); } catch (e) { points = []; }
        var tries = 0;
        var timer = setInterval(function () {
            if (!window.L) { if (++tries > 100) clearInterval(timer); return; }
            clearInterval(timer);
            var street = L.tileLayer("https://tile.openstreetmap.org/{z}/{x}/{y}.png", { maxZoom: 19, attribution: "&copy; OpenStreetMap contributors" });
            var sat = L.tileLayer("https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}", { maxZoom: 19, attribution: "Tiles &copy; Esri" });
            var map = L.map(mapEl, { layers: [street], scrollWheelZoom: false });
            L.control.layers({ "Map": street, "Satellite": sat }).addTo(map);
            var bounds = [];
            points.forEach(function (p) {
                var popup = document.createElement("div");
                var name = document.createElement("strong"); name.textContent = p.name;
                popup.appendChild(name);
                popup.appendChild(document.createElement("br"));
                popup.appendChild(document.createTextNode(p.region + " · " + p.trees + " trees · " + p.types + " types"));
                L.marker([p.lat, p.lng]).addTo(map).bindPopup(popup);
                bounds.push([p.lat, p.lng]);
            });
            if (!bounds.length) map.setView([34.0, 9.5], 6); else if (bounds.length === 1) map.setView(bounds[0], 11); else map.fitBounds(bounds, { padding: [30, 30], maxZoom: 12 });
            setTimeout(function () { map.invalidateSize(); }, 200);
        }, 100);
    }
})();
