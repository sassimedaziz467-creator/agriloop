/* Carte de localisation et de mesure des parcelles avec Leaflet et OpenStreetMap. */
(function () {
  "use strict";

  var toggle = document.querySelector("[data-map-toggle]");
  var panel = document.querySelector("[data-map-panel]");
  var mapElement = document.querySelector("[data-parcel-map]");
  if (!toggle || !panel || !mapElement) {
    return;
  }

  var form = toggle.closest("form");
  var locationField = form.elements.namedItem("localisation");
  var areaField = form.elements.namedItem("superficie_ha");
  var boundaryField = form.elements.namedItem("limites_geojson");
  var grid = panel.parentElement;
  var placeholder = grid.querySelector("[data-map-placeholder]");
  var status = panel.querySelector("[data-map-status]");
  var undoButton = panel.querySelector("[data-map-undo]");
  var points = [];
  var drawingLayer = null;
  var map = null;

  function setStatus(message) {
    status.textContent = message;
  }

  function setPanelOpen(open) {
    panel.hidden = !open;
    toggle.setAttribute("aria-expanded", String(open));
    if (placeholder) {
      placeholder.hidden = open;
    }
    grid.classList.toggle("workspace-grid--map-open", open);
    grid.classList.toggle("bo-grid--map-open", open);
  }

  function calculateAreaHectares(ring) {
    var accumulator = 0;
    for (var index = 0; index < ring.length; index += 1) {
      var current = ring[index];
      var next = ring[(index + 1) % ring.length];
      var currentLatitude = current[0] * Math.PI / 180;
      var nextLatitude = next[0] * Math.PI / 180;
      accumulator += (next[1] - current[1]) * Math.PI / 180
        * (2 + Math.sin(currentLatitude) + Math.sin(nextLatitude));
    }
    return Math.abs(accumulator) * 6378137 * 6378137 / 2 / 10000;
  }

  function refreshDrawing() {
    if (drawingLayer) {
      map.removeLayer(drawingLayer);
      drawingLayer = null;
    }

    points.forEach(function (point, index) {
      L.circleMarker(point, {
        radius: 5,
        color: "#fff",
        weight: 2,
        fillColor: "#cf4938",
        fillOpacity: 1
      }).addTo(map).bindTooltip(String(index + 1), { direction: "top", offset: [0, -5] });
    });

    if (points.length >= 3) {
      drawingLayer = L.polygon(points, {
        color: "#cf4938",
        weight: 2,
        fillColor: "#e9b949",
        fillOpacity: 0.28
      }).addTo(map);

      var areaHectares = calculateAreaHectares(points);
      var roundedArea = Math.round(areaHectares * 100) / 100;
      if (Number.isFinite(roundedArea) && roundedArea > 0 && roundedArea <= 1000000) {
        var closedRing = points.map(function (point) {
          return [point[1], point[0]];
        });
        closedRing.push(closedRing[0]);
        boundaryField.value = JSON.stringify({
          type: "Polygon",
          coordinates: [closedRing]
        });
        areaField.value = roundedArea.toFixed(2);
        areaField.readOnly = true;
        areaField.dispatchEvent(new Event("input", { bubbles: true }));
        setStatus("Superficie estimée : "
          + new Intl.NumberFormat("fr-FR", { maximumFractionDigits: 2 }).format(roundedArea)
          + " ha. Continuez à cliquer pour ajuster le contour.");
      } else {
        boundaryField.value = "";
        areaField.readOnly = false;
        setStatus("Contour trop petit ou trop grand pour calculer une superficie valide.");
      }
    } else if (points.length === 2) {
      drawingLayer = L.polyline(points, { color: "#cf4938", weight: 3 }).addTo(map);
      boundaryField.value = "";
      areaField.readOnly = false;
      setStatus("Ajoutez au moins un point pour fermer le contour.");
    } else if (points.length === 1) {
      boundaryField.value = "";
      areaField.readOnly = false;
      setStatus("Point ajouté. Cliquez pour placer les autres sommets de la parcelle.");
    } else {
      boundaryField.value = "";
      areaField.readOnly = false;
      setStatus("Cliquez sur la carte pour ajouter les sommets de la parcelle.");
    }

    undoButton.disabled = points.length === 0;
  }

  function initializeMap() {
    if (map) {
      map.invalidateSize();
      return;
    }
    if (typeof window.L === "undefined") {
      setStatus("La carte n’a pas pu être chargée. Vérifiez votre connexion Internet puis rechargez la page.");
      return;
    }

    map = L.map(mapElement).setView([34, 9.5], 6);
    L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
      maxZoom: 19,
      attribution: "&copy; OpenStreetMap contributors"
    }).addTo(map);

    map.on("click", function (event) {
      points.push([event.latlng.lat, event.latlng.lng]);
      refreshDrawing();
    });

    var savedBoundary = boundaryField.value;
    if (savedBoundary !== "") {
      try {
        var geometry = JSON.parse(savedBoundary);
        var ring = geometry.coordinates[0];
        points = ring.slice(0, -1).map(function (coordinate) {
          return [Number(coordinate[1]), Number(coordinate[0])];
        });
        refreshDrawing();
        if (drawingLayer) {
          map.fitBounds(drawingLayer.getBounds(), { padding: [24, 24] });
        }
      } catch (error) {
        points = [];
        boundaryField.value = "";
        setStatus("Le contour enregistré n’a pas pu être chargé. Vous pouvez le redessiner.");
      }
    }
  }

  toggle.addEventListener("click", function () {
    var open = panel.hidden;
    setPanelOpen(open);
    if (open) {
      initializeMap();
      window.setTimeout(function () {
        if (map) {
          map.invalidateSize();
        }
      }, 100);
    }
  });

  panel.querySelector("[data-map-close]").addEventListener("click", function () {
    setPanelOpen(false);
    toggle.focus();
  });

  panel.querySelector("[data-map-search]").addEventListener("click", async function (event) {
    var query = locationField.value.trim();
    if (query.length < 2) {
      setStatus("Saisissez d’abord une adresse ou une localité dans le champ Localisation.");
      locationField.focus();
      return;
    }
    if (!map) {
      initializeMap();
    }
    if (!map) {
      return;
    }

    var button = event.currentTarget;
    button.disabled = true;
    setStatus("Recherche du lieu en cours…");
    try {
      var url = "https://nominatim.openstreetmap.org/search?format=jsonv2&limit=1&q="
        + encodeURIComponent(query);
      var response = await fetch(url, { headers: { Accept: "application/json" } });
      if (!response.ok) {
        throw new Error("La recherche de lieu a échoué.");
      }
      var results = await response.json();
      if (!Array.isArray(results) || results.length === 0) {
        setStatus("Aucun lieu trouvé. Essayez avec un nom de ville ou une adresse plus précise.");
        return;
      }

      var latitude = Number(results[0].lat);
      var longitude = Number(results[0].lon);
      if (!Number.isFinite(latitude) || !Number.isFinite(longitude)) {
        throw new Error("Les coordonnées retournées sont invalides.");
      }
      map.setView([latitude, longitude], 17);
      setStatus("Lieu trouvé : " + results[0].display_name
        + ". Cliquez sur la carte pour tracer les limites de la parcelle.");
    } catch (error) {
      setStatus(error instanceof Error
        ? error.message + " Vérifiez votre connexion et réessayez."
        : "La recherche de lieu a échoué. Vérifiez votre connexion et réessayez.");
    } finally {
      button.disabled = false;
    }
  });

  undoButton.addEventListener("click", function () {
    points.pop();
    refreshDrawing();
  });

  panel.querySelector("[data-map-clear]").addEventListener("click", function () {
    points = [];
    refreshDrawing();
  });
})();
