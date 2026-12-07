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
    form.addEventListener("submit", function (event) {
      if (!form.reportValidity()) event.preventDefault();
    });
  });
  document.querySelectorAll("form[data-confirm]").forEach(function (form) {
    form.addEventListener("submit", function (event) {
      if (!window.confirm(form.dataset.confirm || "Confirmer cette suppression ?")) event.preventDefault();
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
