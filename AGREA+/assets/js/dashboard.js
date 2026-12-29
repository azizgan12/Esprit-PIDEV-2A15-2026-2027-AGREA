(function () {
    "use strict";

    var weatherCard = document.getElementById("home-weather");
    if (weatherCard) {
        loadWeather(weatherCard);
    }

    var mapElement = document.getElementById("home-farm-map");
    if (mapElement) {
        renderFarmMap(mapElement);
    }

    function loadWeather(card) {
        var latitude = Number(card.dataset.lat);
        var longitude = Number(card.dataset.lon);
        var locale = card.dataset.locale || "en";
        var labels = {
            en: {
                loading: "Checking the local forecast…",
                unavailable: "Forecast temporarily unavailable.",
                humidity: "Humidity",
                wind: "Wind",
                rain: "Rain chance",
                units: "km/h"
            },
            fr: {
                loading: "Mise à jour de la météo…",
                unavailable: "Prévisions temporairement indisponibles.",
                humidity: "Humidité",
                wind: "Vent",
                rain: "Risque de pluie",
                units: "km/h"
            },
            ar: {
                loading: "جاري تحديث حالة الطقس…",
                unavailable: "التوقعات غير متاحة مؤقتاً.",
                humidity: "الرطوبة",
                wind: "الرياح",
                rain: "احتمال المطر",
                units: "كم/س"
            }
        };
        var text = labels[locale] || labels.en;
        var description = card.querySelector("[data-weather-description]");
        var temperature = card.querySelector("[data-weather-temperature]");
        var icon = card.querySelector("[data-weather-icon]");
        var details = card.querySelector("[data-weather-details]");
        var location = card.querySelector("[data-weather-location]");

        if (!Number.isFinite(latitude) || !Number.isFinite(longitude)) {
            description.textContent = text.unavailable;
            return;
        }

        var params = new URLSearchParams({
            latitude: String(latitude),
            longitude: String(longitude),
            current: "temperature_2m,relative_humidity_2m,wind_speed_10m,weather_code",
            daily: "precipitation_probability_max,temperature_2m_min,temperature_2m_max",
            timezone: "auto",
            forecast_days: "1"
        });

        fetch("https://api.open-meteo.com/v1/forecast?" + params.toString(), {
            headers: { Accept: "application/json" },
            cache: "no-store"
        })
            .then(function (response) {
                if (!response.ok) {
                    throw new Error("Weather request failed.");
                }
                return response.json();
            })
            .then(function (data) {
                if (!data.current) {
                    throw new Error("Weather response is incomplete.");
                }

                var code = Number(data.current.weather_code);
                var forecast = describeWeather(code, locale);
                var rain = data.daily && data.daily.precipitation_probability_max
                    ? data.daily.precipitation_probability_max[0]
                    : null;
                temperature.textContent = Math.round(Number(data.current.temperature_2m)) + "°";
                description.textContent = forecast.description;
                icon.textContent = forecast.icon;
                location.textContent = card.dataset.location || "Tunisia";
                details.textContent = text.humidity + " " + Math.round(Number(data.current.relative_humidity_2m))
                    + "% · " + text.wind + " " + Math.round(Number(data.current.wind_speed_10m))
                    + " " + text.units + (rain === null ? "" : " · " + text.rain + " " + Math.round(Number(rain)) + "%");
                details.hidden = false;
            })
            .catch(function () {
                description.textContent = text.unavailable;
                if (location) {
                    location.textContent = card.dataset.location || "Tunisia";
                }
            });
    }

    function describeWeather(code, locale) {
        var descriptions = {
            en: { clear: "Clear skies", mostly: "Mostly clear", partly: "Partly cloudy", cloudy: "Overcast", fog: "Foggy", drizzle: "Light drizzle", rain: "Rain nearby", showers: "Rain showers", snow: "Snow", storm: "Thunderstorms" },
            fr: { clear: "Ciel dégagé", mostly: "Plutôt dégagé", partly: "Partiellement nuageux", cloudy: "Couvert", fog: "Brouillard", drizzle: "Bruine légère", rain: "Pluie", showers: "Averses", snow: "Neige", storm: "Orages" },
            ar: { clear: "سماء صافية", mostly: "صحو غالباً", partly: "غائم جزئياً", cloudy: "غائم", fog: "ضباب", drizzle: "رذاذ خفيف", rain: "مطر", showers: "زخات مطر", snow: "ثلج", storm: "عواصف رعدية" }
        };
        var words = descriptions[locale] || descriptions.en;
        if (code === 0) return { description: words.clear, icon: "☀" };
        if (code === 1) return { description: words.mostly, icon: "◒" };
        if (code === 2) return { description: words.partly, icon: "◒" };
        if (code === 3) return { description: words.cloudy, icon: "☁" };
        if (code === 45 || code === 48) return { description: words.fog, icon: "≋" };
        if ([51, 53, 55, 56, 57].indexOf(code) !== -1) return { description: words.drizzle, icon: "☂" };
        if ([61, 63, 65, 66, 67].indexOf(code) !== -1) return { description: words.rain, icon: "☂" };
        if ([80, 81, 82].indexOf(code) !== -1) return { description: words.showers, icon: "☂" };
        if ([71, 73, 75, 77, 85, 86].indexOf(code) !== -1) return { description: words.snow, icon: "❄" };
        if ([95, 96, 99].indexOf(code) !== -1) return { description: words.storm, icon: "ϟ" };
        return { description: words.partly, icon: "◒" };
    }

    function renderFarmMap(element) {
        if (!window.L) {
            element.textContent = "The farm map could not be loaded.";
            return;
        }

        var farms;
        try {
            farms = JSON.parse(element.dataset.farms || "[]");
        } catch (error) {
            element.textContent = "The farm map data could not be read.";
            return;
        }

        var map = L.map(element, { scrollWheelZoom: false, zoomControl: true }).setView([34.0, 9.5], 6);
        L.tileLayer("https://tile.openstreetmap.org/{z}/{x}/{y}.png", {
            maxZoom: 19,
            attribution: "&copy; OpenStreetMap contributors"
        }).addTo(map);

        var markers = [];
        farms.forEach(function (farm) {
            var latitude = Number(farm.latitude);
            var longitude = Number(farm.longitude);
            if (!Number.isFinite(latitude) || !Number.isFinite(longitude)
                || Math.abs(latitude) > 90 || Math.abs(longitude) > 180) {
                return;
            }

            var marker = L.marker([latitude, longitude], {
                icon: L.divIcon({
                    className: "home-map-pin-wrap",
                    html: '<span class="home-map-pin"></span>',
                    iconSize: [24, 24],
                    iconAnchor: [12, 12]
                })
            }).addTo(map);
            var popup = document.createElement("div");
            popup.className = "home-map-popup";
            var name = document.createElement("strong");
            name.textContent = farm.name || "Farm";
            var place = document.createElement("span");
            place.textContent = farm.location || "Tunisia";
            var link = document.createElement("a");
            link.href = "index.php?action=farm&id=" + encodeURIComponent(String(Number(farm.id)));
            link.textContent = "Open farm";
            popup.appendChild(name);
            popup.appendChild(place);
            popup.appendChild(link);
            marker.bindPopup(popup);
            markers.push(marker);
        });

        if (markers.length > 1) {
            map.fitBounds(L.featureGroup(markers).getBounds().pad(0.2));
        } else if (markers.length === 1) {
            map.setView(markers[0].getLatLng(), 11);
        }
    }
})();
