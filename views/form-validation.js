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
    return valid;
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

  document.querySelectorAll("form").forEach(function (form) {
    var fields = form.querySelectorAll("input, select, textarea");
    fields.forEach(function (field) {
      field.addEventListener("input", function () {
        clearFieldError(field);
      });
      field.addEventListener("change", function () {
        clearFieldError(field);
      });
    });

    form.addEventListener("reset", function () {
      fields.forEach(clearFieldError);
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
