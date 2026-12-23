/* Contrôles JavaScript partagés pour les formulaires Parcelles et Consommations. */
(function () {
  "use strict";

  var cultures = ["cereales", "legumes", "fruits", "autre"];
  var irrigations = ["goutte-a-goutte", "aspersion", "gravitaire", "autre"];

  function trim(value) {
    return String(value || "").trim();
  }

  function textLengthValid(value, min, max) {
    return trim(value).length >= min && trim(value).length <= max;
  }

  function decimalValid(value, max) {
    if (!/^\d+(?:\.\d{1,2})?$/.test(trim(value))) {
      return false;
    }
    var number = Number(value);
    return Number.isFinite(number) && number > 0 && number <= max;
  }

  function dateValid(value) {
    if (!/^\d{4}-\d{2}-\d{2}$/.test(trim(value))) {
      return false;
    }
    var date = new Date(trim(value) + "T00:00:00");
    if (Number.isNaN(date.getTime())) {
      return false;
    }
    var today = new Date();
    today.setHours(0, 0, 0, 0);
    return date <= today;
  }

  function fieldContainer(field) {
    var container = field.closest(".field, .bo-field");
    return container || field.parentElement;
  }

  function clearFieldError(field) {
    var container = fieldContainer(field);
    var existing = container.querySelector(".js-form-error");
    if (existing) {
      existing.remove();
    }
    field.removeAttribute("aria-invalid");
  }

  function setFieldError(field, message) {
    clearFieldError(field);
    var container = fieldContainer(field);
    var error = document.createElement("span");
    error.className = "js-form-error";
    error.textContent = message;
    field.setAttribute("aria-invalid", "true");
    container.appendChild(error);
  }

  function validateParcelleForm(form) {
    var valid = true;
    var nom = form.elements.namedItem("nom");
    var culture = form.elements.namedItem("culture");
    var superficie = form.elements.namedItem("superficie_ha");
    var localisation = form.elements.namedItem("localisation");
    var irrigation = form.elements.namedItem("mode_irrigation");
    var waterBudget = form.elements.namedItem("budget_eau_m3_ha_mois");

    if (nom && !textLengthValid(nom.value, 2, 100)) {
      setFieldError(nom, "Le nom doit contenir entre 2 et 100 caractères.");
      valid = false;
    }
    if (culture && !cultures.includes(culture.value)) {
      setFieldError(culture, "Sélectionnez une culture valide.");
      valid = false;
    }
    if (superficie && !decimalValid(superficie.value, 1000000)) {
      setFieldError(superficie, "La superficie doit être positive, avec 2 décimales maximum.");
      valid = false;
    }
    if (localisation && !textLengthValid(localisation.value, 2, 180)) {
      setFieldError(localisation, "La localisation doit contenir entre 2 et 180 caractères.");
      valid = false;
    }
    if (irrigation && !irrigations.includes(irrigation.value)) {
      setFieldError(irrigation, "Sélectionnez un mode d’irrigation valide.");
      valid = false;
    }
    if (waterBudget && trim(waterBudget.value) !== "" && !decimalValid(waterBudget.value, 9999999999.99)) {
      setFieldError(waterBudget, "La référence doit être positive, avec 2 décimales maximum.");
      valid = false;
    }
    return valid;
  }

  function updateWaterBudgetPreview(form) {
    var preview = form.querySelector("[data-water-budget-preview]");
    var superficie = form.elements.namedItem("superficie_ha");
    var waterBudget = form.elements.namedItem("budget_eau_m3_ha_mois");
    if (!preview || !superficie || !waterBudget) {
      return;
    }

    var area = Number(superficie.value);
    var budgetPerHectare = Number(waterBudget.value);
    if (!Number.isFinite(area) || area <= 0 || !Number.isFinite(budgetPerHectare) || budgetPerHectare <= 0) {
      preview.textContent = "Renseignez l’objectif et la superficie pour estimer le budget mensuel de la parcelle.";
      return;
    }

    var totalBudget = area * budgetPerHectare;
    preview.textContent = "Objectif mensuel calculé : "
      + new Intl.NumberFormat("fr-FR", { maximumFractionDigits: 2 }).format(totalBudget)
      + " m³ pour cette parcelle.";
  }

  function updateParcelPreview(form) {
    var grid = form.closest(".workspace-grid, .bo-grid");
    var preview = grid && grid.querySelector("[data-parcel-preview]");
    if (!preview) {
      return;
    }

    var name = form.elements.namedItem("nom");
    var culture = form.elements.namedItem("culture");
    var area = form.elements.namedItem("superficie_ha");
    var location = form.elements.namedItem("localisation");
    var irrigation = form.elements.namedItem("mode_irrigation");
    var waterBudget = form.elements.namedItem("budget_eau_m3_ha_mois");
    var areaValue = Number(area.value);
    var budgetPerHectare = Number(waterBudget.value);
    var formatNumber = new Intl.NumberFormat("fr-FR", { maximumFractionDigits: 2 });

    preview.querySelector("[data-preview-name]").textContent = trim(name.value) || "À renseigner";
    preview.querySelector("[data-preview-culture]").textContent = culture.value
      ? culture.options[culture.selectedIndex].text
      : "À choisir";
    preview.querySelector("[data-preview-area]").textContent = Number.isFinite(areaValue) && areaValue > 0
      ? formatNumber.format(areaValue) + " ha"
      : "À mesurer";
    preview.querySelector("[data-preview-irrigation]").textContent = irrigation.value
      ? irrigation.options[irrigation.selectedIndex].text
      : "À choisir";
    preview.querySelector("[data-preview-location]").textContent = trim(location.value) || "À préciser";
    preview.querySelector("[data-preview-water]").textContent =
      Number.isFinite(areaValue) && areaValue > 0
      && Number.isFinite(budgetPerHectare) && budgetPerHectare > 0
        ? formatNumber.format(areaValue * budgetPerHectare) + " m³/mois"
        : "À estimer";

    var completedFields = [
      trim(name.value).length >= 2,
      Boolean(culture.value),
      Number.isFinite(areaValue) && areaValue > 0,
      trim(location.value).length >= 2,
      Boolean(irrigation.value)
    ].filter(Boolean).length;
    preview.querySelector("[data-preview-completion]").textContent = completedFields + " / 5";
    preview.querySelector("[data-preview-progress]").value = completedFields;

    var tip = preview.querySelector("[data-preview-tip]");
    if (!Number.isFinite(areaValue) || areaValue <= 0) {
      tip.textContent = "Tracez les limites sur la carte pour calculer automatiquement la superficie.";
    } else if (!Number.isFinite(budgetPerHectare) || budgetPerHectare <= 0) {
      tip.textContent = "Ajoutez votre objectif local en m³/ha pour estimer le budget mensuel.";
    } else {
      tip.textContent = "Budget indicatif calculé selon la superficie et votre objectif local.";
    }
  }

  function validateConsommationForm(form) {
    var valid = true;
    var parcelle = form.elements.namedItem("parcelle");
    var date = form.elements.namedItem("date_consommation");
    var volume = form.elements.namedItem("volume_m3");
    var remarque = form.elements.namedItem("remarque");

    if (parcelle && !trim(parcelle.value)) {
      setFieldError(parcelle, "Saisissez ou choisissez une parcelle.");
      valid = false;
    }
    if (date && !dateValid(date.value)) {
      setFieldError(date, "Saisissez une date valide qui ne se situe pas dans le futur.");
      valid = false;
    }
    if (volume && !decimalValid(volume.value, 1000000000)) {
      setFieldError(volume, "Le volume doit être positif, avec 2 décimales maximum.");
      valid = false;
    }
    if (remarque && trim(remarque.value).length > 500) {
      setFieldError(remarque, "La remarque ne doit pas dépasser 500 caractères.");
      valid = false;
    }
    return valid;
  }

  function updateWaterPaceCard(form) {
    var grid = form.closest(".workspace-grid, .bo-grid");
    var card = grid && grid.querySelector("[data-water-pace-card]");
    var parcelField = form.elements.namedItem("parcelle");
    if (!card || !parcelField) {
      return;
    }

    var datalist = document.getElementById(parcelField.getAttribute("list"));
    var value = trim(parcelField.value).toLocaleLowerCase("fr-FR");
    var exactOption = null;
    var nameMatches = [];
    if (datalist && value) {
      datalist.querySelectorAll("option").forEach(function (option) {
        if (option.value.toLocaleLowerCase("fr-FR") === value) {
          exactOption = option;
        }
        if ((option.dataset.parcelName || "").toLocaleLowerCase("fr-FR") === value) {
          nameMatches.push(option);
        }
      });
    }
    var selectedOption = exactOption || (nameMatches.length === 1 ? nameMatches[0] : null);
    var status = card.querySelector("[data-pace-status]");
    var bar = card.querySelector("[data-pace-bar]");
    var budgetOutput = card.querySelector("[data-pace-budget]");
    var usedOutput = card.querySelector("[data-pace-used]");
    var projectionOutput = card.querySelector("[data-pace-projection]");
    var dailyOutput = card.querySelector("[data-pace-daily]");
    var advice = card.querySelector("[data-pace-advice]");
    var format = new Intl.NumberFormat("fr-FR", { maximumFractionDigits: 1 });

    function setStatus(label, tone) {
      status.textContent = label;
      status.className = "water-pace-status water-pace-status--" + tone;
    }

    function resetForecast() {
      budgetOutput.textContent = "—";
      usedOutput.textContent = "—";
      projectionOutput.textContent = "—";
      dailyOutput.textContent = "—";
      bar.style.width = "0%";
    }

    if (!selectedOption) {
      resetForecast();
      setStatus("Choisissez une parcelle", "neutral");
      advice.textContent = "Choisissez une parcelle pour voir sa tendance hydrique.";
      return;
    }

    var used = Number(selectedOption.dataset.monthVolume);
    usedOutput.textContent = format.format(used) + " m³";
    var budgetValue = selectedOption.dataset.monthlyBudget;
    if (budgetValue === "") {
      resetForecast();
      usedOutput.textContent = format.format(used) + " m³";
      setStatus("Objectif requis", "neutral");
      advice.textContent = "Cette parcelle n’a pas d’objectif mensuel. Ajoutez-en un dans ses paramètres pour activer la projection.";
      return;
    }

    var budget = Number(budgetValue);
    var day = Number(selectedOption.dataset.periodDay);
    var daysInMonth = Number(selectedOption.dataset.periodDays);
    var projection = used / day * daysInMonth;
    var daysRemaining = daysInMonth - day;
    var remaining = Math.max(0, budget - used);
    var dailyAllowance = daysRemaining > 0 ? remaining / daysRemaining : 0;
    var usagePercent = used / budget * 100;

    budgetOutput.textContent = format.format(budget) + " m³";
    projectionOutput.textContent = format.format(projection) + " m³";
    dailyOutput.textContent = daysRemaining > 0
      ? format.format(dailyAllowance) + " m³"
      : "Fin du mois";
    bar.style.width = Math.min(100, usagePercent) + "%";

    if (used > budget) {
      setStatus("Objectif dépassé", "alert");
      advice.textContent = "L’objectif est dépassé de " + format.format(used - budget)
        + " m³. Vérifiez les relevés et tenez compte des besoins réels de la culture.";
    } else if (daysRemaining === 0) {
      setStatus("Bilan du mois", "good");
      advice.textContent = "Fin du mois : " + format.format(used) + " m³ enregistrés sur "
        + format.format(budget) + " m³ d’objectif.";
    } else if (day < 4) {
      setStatus("Tendance à confirmer", "neutral");
      advice.textContent = "Peu de jours sont renseignés : cette projection est provisoire. Continuez à noter chaque irrigation.";
    } else if (projection > budget * 1.1) {
      setStatus("Rythme élevé", "alert");
      advice.textContent = "Au rythme actuel, la projection dépasse l’objectif. Pour rester dans la cible indicative, la moyenne restante est de "
        + format.format(dailyAllowance) + " m³/jour.";
    } else if (projection > budget) {
      setStatus("À surveiller", "watch");
      advice.textContent = "La projection dépasse légèrement l’objectif. La marge moyenne restante est de "
        + format.format(dailyAllowance) + " m³/jour.";
    } else {
      setStatus("Dans la cible", "good");
      advice.textContent = "Au rythme actuel, la projection reste dans l’objectif. La marge moyenne restante est de "
        + format.format(dailyAllowance) + " m³/jour.";
    }
  }

  document.querySelectorAll("form").forEach(function (form) {
    var fields = form.querySelectorAll("input, select, textarea");
    fields.forEach(function (field) {
      field.addEventListener("input", function () {
        clearFieldError(field);
        if (field.name === "superficie_ha" || field.name === "budget_eau_m3_ha_mois") {
          updateWaterBudgetPreview(form);
        }
        updateParcelPreview(form);
        updateWaterPaceCard(form);
      });
      field.addEventListener("change", function () {
        clearFieldError(field);
        if (field.name === "superficie_ha" || field.name === "budget_eau_m3_ha_mois") {
          updateWaterBudgetPreview(form);
        }
        updateParcelPreview(form);
        updateWaterPaceCard(form);
      });
    });
    updateWaterBudgetPreview(form);
    updateParcelPreview(form);
    updateWaterPaceCard(form);

    form.addEventListener("reset", function () {
      fields.forEach(clearFieldError);
      window.setTimeout(function () {
        updateWaterBudgetPreview(form);
        updateParcelPreview(form);
        updateWaterPaceCard(form);
      }, 0);
    });

    form.addEventListener("submit", function (event) {
      var valid;
      if (form.elements.namedItem("nom")) {
        valid = validateParcelleForm(form);
      } else if (form.elements.namedItem("parcelle")) {
        valid = validateConsommationForm(form);
      } else {
        valid = true;
      }

      if (!valid) {
        event.preventDefault();
        var firstInvalid = form.querySelector("[aria-invalid='true']");
        if (firstInvalid) {
          firstInvalid.focus();
        }
      }
    });
  });
})();
