<?php if (($farm["latitude"] ?? null) !== null && ($farm["longitude"] ?? null) !== null):
    $mapLat = htmlspecialchars((string)$farm["latitude"], ENT_QUOTES, "UTF-8");
    $mapLng = htmlspecialchars((string)$farm["longitude"], ENT_QUOTES, "UTF-8");
?>
    <div class="map-canvas map-readonly" id="farm-map-view" data-lat="<?= $mapLat ?>" data-lng="<?= $mapLng ?>" aria-label="Farm location map"></div>
    <p class="form-hint"><a href="https://www.openstreetmap.org/?mlat=<?= $mapLat ?>&amp;mlon=<?= $mapLng ?>#map=15/<?= $mapLat ?>/<?= $mapLng ?>" target="_blank" rel="noopener">Open larger map</a></p>
    <link rel="stylesheet" href="assets/vendor/leaflet/leaflet.css">
    <script src="assets/vendor/leaflet/leaflet.js" defer></script>
    <script src="assets/js/location-picker.js?v=<?= filemtime(__DIR__ . "/../../assets/js/location-picker.js") ?>" defer></script>
<?php endif; ?>
