<?php
// Map-based location field: text address + clickable map + coordinates. Expects $farm (array|null).
$pickerLocation = (string)($farm["location"] ?? "");
$pickerLat = isset($farm["latitude"]) && $farm["latitude"] !== "" && $farm["latitude"] !== null ? (string)$farm["latitude"] : "";
$pickerLng = isset($farm["longitude"]) && $farm["longitude"] !== "" && $farm["longitude"] !== null ? (string)$farm["longitude"] : "";
$pickerCoords = ($pickerLat !== "" && $pickerLng !== "") ? $pickerLat . ", " . $pickerLng : "";
$pickerRequired = $pickerRequired ?? true;
$pickerWhat = $pickerWhat ?? "farm";
?>
<div class="location-picker" data-location-picker>
    <label for="location">Location<?= $pickerRequired ? " *" : "" ?></label>
    <input id="location" name="location" placeholder="Search a place or click on the map" value="<?= htmlspecialchars($pickerLocation, ENT_QUOTES, "UTF-8") ?>" data-rules="<?= $pickerRequired ? "required|maxlen:255" : "maxlen:255" ?>">

    <div class="map-toolbar">
        <input id="map_search" type="search" placeholder="Search address, city or place…" aria-label="Search the map" data-map-search>
        <button type="button" class="map-btn" data-map-search-btn>Search</button>
        <button type="button" class="map-btn" data-map-locate>📍 My location</button>
    </div>

    <span class="map-message" role="alert" data-map-message hidden></span>
    <div class="map-canvas" id="farm-map" role="application" aria-label="Map: click to place the <?= htmlspecialchars($pickerWhat, ENT_QUOTES, "UTF-8") ?>"></div>
    <p class="form-hint">Click the map or drag the pin to set the <?= htmlspecialchars($pickerWhat, ENT_QUOTES, "UTF-8") ?>’s exact position.</p>

    <label for="farm_coordinates">Coordinates (latitude, longitude)</label>
    <input id="farm_coordinates" type="text" inputmode="decimal" autocomplete="off" placeholder="e.g. 36.8065, 10.1815" value="<?= htmlspecialchars($pickerCoords, ENT_QUOTES, "UTF-8") ?>" data-coordinates data-rules="required|coords">
    <input type="hidden" name="latitude" value="<?= htmlspecialchars($pickerLat, ENT_QUOTES, "UTF-8") ?>">
    <input type="hidden" name="longitude" value="<?= htmlspecialchars($pickerLng, ENT_QUOTES, "UTF-8") ?>">
</div>
<link rel="stylesheet" href="assets/vendor/leaflet/leaflet.css">
<script src="assets/vendor/leaflet/leaflet.js" defer></script>
<script src="assets/js/location-picker.js?v=<?= filemtime(__DIR__ . "/../../assets/js/location-picker.js") ?>" defer></script>
