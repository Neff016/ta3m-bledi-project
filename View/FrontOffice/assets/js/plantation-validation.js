(function () {
  "use strict";
  document.querySelectorAll("form[data-validated-form]").forEach(function (form) {
    var cultureSelect = form.querySelector("[data-culture-select]");
    var cultureOther = form.querySelector("[data-culture-other]");
    if (cultureSelect && cultureOther) {
      var validateOtherCulture = function () {
        var otherSelected = cultureSelect.value === "__autre__";
        cultureOther.required = otherSelected;
        cultureOther.setCustomValidity(
          !otherSelected && cultureOther.value.trim() !== ""
            ? "Choisissez « Autre » pour saisir une culture personnalisée."
            : ""
        );
      };
      cultureSelect.addEventListener("change", validateOtherCulture);
      cultureOther.addEventListener("input", validateOtherCulture);
      validateOtherCulture();
    }
    var waterOptions = form.querySelectorAll("[data-water-option]");
    var waterAmount = form.querySelector("[data-water-amount]");
    var waterQuantity = form.querySelector("[data-water-quantity]");
    if (waterOptions.length && waterAmount && waterQuantity) {
      var updateWaterQuantity = function () {
        var selectedWater = form.querySelector("[data-water-option]:checked");
        var showQuantity = selectedWater && selectedWater.value === "oui";
        waterQuantity.hidden = !showQuantity;
        waterAmount.disabled = !showQuantity;
        if (!showQuantity) waterAmount.value = "";
      };
      waterOptions.forEach(function (option) {
        option.addEventListener("change", updateWaterQuantity);
      });
      updateWaterQuantity();
    }
    var photoInput = form.querySelector("[data-photo-input]");
    var photoPreview = form.querySelector("[data-photo-preview]");
    var photoName = form.querySelector("[data-photo-name]");
    var photoError = form.querySelector("[data-photo-error]");
    if (photoInput && photoPreview) {
      var previewUrl = "";
      photoInput.addEventListener("change", function () {
        var file = photoInput.files && photoInput.files[0];
        photoInput.setCustomValidity("");
        photoError.hidden = true;
        photoPreview.hidden = true;
        if (previewUrl) URL.revokeObjectURL(previewUrl);
        previewUrl = "";
        if (!file) return;

        var extension = file.name.split(".").pop().toLowerCase();
        var allowedTypes = ["image/jpeg", "image/png", "image/webp"];
        var allowedExtensions = ["jpg", "jpeg", "png", "webp"];
        var message = "";
        if (file.size > 5 * 1024 * 1024) {
          message = "La photo ne peut pas dépasser 5 Mo.";
        } else if (!allowedExtensions.includes(extension) || (file.type && !allowedTypes.includes(file.type))) {
          message = "Choisissez une image JPG, PNG ou WebP.";
        }
        if (message) {
          photoInput.setCustomValidity(message);
          photoError.textContent = message;
          photoError.hidden = false;
          return;
        }

        previewUrl = URL.createObjectURL(file);
        photoPreview.querySelector("img").src = previewUrl;
        photoName.textContent = file.name;
        photoPreview.hidden = false;
      });
    }
    form.addEventListener("submit", function (event) {
      if (!form.reportValidity()) event.preventDefault();
    });
  });
  document.querySelectorAll("form[data-confirm]").forEach(function (form) {
    form.addEventListener("submit", function (event) {
      if (!window.confirm(form.dataset.confirm || "Confirmer cette suppression ?")) event.preventDefault();
    });
    document.querySelectorAll("form[data-followup-report-form]").forEach(function (form) {
      form.addEventListener("submit", function () {
        var button = form.querySelector("button[type='submit']");
        var progress = form.querySelector("[data-followup-report-progress]");
        if (button) {
          button.disabled = true;
          button.textContent = "Génération en cours…";
        }
        if (progress) progress.hidden = false;
      });
    });
  });
  document.querySelectorAll('input[name="surface"]').forEach(function (input) {
    input.min = "0.01";
    input.max = "9999999999.99";
    input.step = "0.01";
  });
  ["latitude", "longitude"].forEach(function (name) {
    document.querySelectorAll('input[name="' + name + '"]').forEach(function (input) {
      input.step = "0.0000001";
    });
  });
  document.querySelectorAll("[data-date-min-target]").forEach(function (select) {
    var target = document.querySelector(select.dataset.dateMinTarget);
    if (!target) return;
    var updateMinDate = function () {
      var option = select.options[select.selectedIndex];
      target.min = option ? (option.dataset.dateMin || "") : "";
    };
    select.addEventListener("change", updateMinDate);
    updateMinDate();
  });
  document.querySelectorAll('input[name="dateCreation"]').forEach(function (input) {
    var today = new Date();
    input.max = today.getFullYear() + "-" + String(today.getMonth() + 1).padStart(2, "0") + "-" + String(today.getDate()).padStart(2, "0");
  });
  document.querySelectorAll('input[name="latitude"]').forEach(function (input) {
    input.min = "-90";
    input.max = "90";
  });
  document.querySelectorAll('input[name="longitude"]').forEach(function (input) {
    input.min = "-180";
    input.max = "180";
  });
})();
