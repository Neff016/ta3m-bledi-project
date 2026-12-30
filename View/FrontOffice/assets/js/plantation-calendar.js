(function () {
  "use strict";

  document.querySelectorAll(".agriculture-calendar").forEach(function (calendar) {
    var days = calendar.querySelectorAll("[data-calendar-day]");
    var events = calendar.querySelectorAll("[data-calendar-event]");
    var title = calendar.querySelector("[data-calendar-selected-title]");
    var empty = calendar.querySelector("[data-calendar-no-events]");

    function selectDate(date, selectedButton) {
      days.forEach(function (button) {
        var selected = button === selectedButton;
        button.classList.toggle("is-selected", selected);
        button.setAttribute("aria-pressed", selected ? "true" : "false");
      });
      var shown = 0;
      events.forEach(function (event) {
        var visible = event.dataset.eventDate === date;
        event.hidden = !visible;
        if (visible) shown++;
      });
      if (title) {
        var isToday = date === title.dataset.calendarToday;
        title.textContent = isToday ? title.dataset.calendarIsTodayLabel : "Activités du " + date;
      }
      if (empty) {
        empty.textContent = date === (title ? title.dataset.calendarToday : "")
          ? empty.dataset.calendarEmptyToday
          : empty.dataset.calendarEmptyDate;
      }
      if (empty) empty.hidden = shown > 0;
      var plannedDateInput = calendar.querySelector('[data-calendar-start-date]');
      var selectedDateInput = calendar.querySelector('input[name="calendar_date"]');
      if (plannedDateInput) plannedDateInput.value = date;
      if (selectedDateInput) selectedDateInput.value = date;
      if (typeof updatePlanningSummary === "function") updatePlanningSummary();
    }

    days.forEach(function (button) {
      button.addEventListener("click", function () {
        selectDate(button.dataset.calendarDay, button);
      });
    });

    var createPanel = calendar.querySelector("[data-calendar-create-panel]");
    if (createPanel) {
      calendar.querySelectorAll("[data-calendar-open-create]").forEach(function (openCreateLink) {
        openCreateLink.addEventListener("click", function () {
        createPanel.open = true;
        window.setTimeout(function () {
          var firstField = createPanel.querySelector('input[name="planned_date"]');
          if (firstField) firstField.focus({ preventScroll: true });
        }, 0);
        });
      });
    }

    var planningForm = calendar.querySelector("[data-calendar-planning-form]");
    var repeatChoices = calendar.querySelectorAll('input[name="repeat_frequency"]');
    var repeatFields = calendar.querySelector("[data-calendar-repeat-fields]");
    var weekdayFields = calendar.querySelector("[data-calendar-weekday-fields]");
    var repeatUntil = calendar.querySelector("[data-calendar-repeat-until]");
    var repeatStart = calendar.querySelector("[data-calendar-start-date]");
    var repeatDays = calendar.querySelectorAll('input[name="repeat_days[]"]');
    var activityChoices = calendar.querySelectorAll('input[name="activity_type"]');
    var frequencyPreview = calendar.querySelector("[data-calendar-frequency-preview]");
    var planSummary = calendar.querySelector("[data-calendar-plan-summary]");
    var noteInput = calendar.querySelector("[data-calendar-note-input]");
    var noteHelp = calendar.querySelector("[data-calendar-note-help]");
    var formError = calendar.querySelector("[data-calendar-form-error]");
    var weekdays = {"1":"lundi","2":"mardi","3":"mercredi","4":"jeudi","5":"vendredi","6":"samedi","7":"dimanche"};

    function updatePlanningSummary() {
      if (!planningForm || !repeatFields || !repeatUntil) return;
      var type = calendar.querySelector('input[name="activity_type"]:checked');
      var frequency = calendar.querySelector('input[name="repeat_frequency"]:checked');
      var selectedFrequency = frequency ? frequency.value : "once";
      var selectedDayValues = Array.prototype.map.call(calendar.querySelectorAll('input[name="repeat_days[]"]:checked'), function (input) { return input.value; });
      var selectedDays = selectedDayValues.map(function (value) { return weekdays[value]; });
      var date = repeatStart ? repeatStart.value : "";
      var time = planningForm.elements.planned_time.value || "08:00";
      var activityName = type && type.value === "observation" ? "un suivi de croissance" : "un arrosage";
      var perWeekCount = selectedFrequency === "daily" ? 7 : (selectedFrequency === "weekly" ? selectedDays.length : 1);
      repeatFields.hidden = selectedFrequency === "once";
      if (weekdayFields) weekdayFields.hidden = selectedFrequency !== "weekly";
      repeatUntil.required = selectedFrequency !== "once";
      if (repeatStart && repeatUntil) {
        repeatUntil.min = repeatStart.value;
        if (repeatUntil.value < repeatStart.value) repeatUntil.value = repeatStart.value;
      }
      var periodCount = selectedFrequency === "once" ? 1 : 0;
      if (selectedFrequency !== "once" && date && repeatUntil && repeatUntil.value && repeatUntil.value >= date) {
        var currentDay = new Date(date + "T12:00:00Z");
        var lastDay = new Date(repeatUntil.value + "T12:00:00Z");
        while (currentDay <= lastDay) {
          if (selectedFrequency === "daily" || selectedDayValues.indexOf(String(currentDay.getUTCDay() === 0 ? 7 : currentDay.getUTCDay())) !== -1) periodCount++;
          currentDay.setUTCDate(currentDay.getUTCDate() + 1);
        }
      }
      if (frequencyPreview) frequencyPreview.textContent = selectedFrequency === "once"
        ? "1 activité prévue."
        : periodCount + (periodCount === 1 ? " activité prévue sur la période" : " activités prévues sur la période") + " (" + perWeekCount + " par semaine).";
      var frequencyText = selectedFrequency === "once" ? "une seule fois" : (selectedFrequency === "daily" ? "tous les jours" : (selectedDays.length ? "chaque " + selectedDays.join(" et ") : "les jours choisis"));
      var dateText = date ? new Date(date + "T12:00:00").toLocaleDateString("fr-FR", {day:"numeric",month:"long",year:"numeric"}) : "la date choisie";
      var ending = selectedFrequency === "once" ? "" : ", jusqu’au " + (repeatUntil.value ? new Date(repeatUntil.value + "T12:00:00").toLocaleDateString("fr-FR", {day:"numeric",month:"long",year:"numeric"}) : "la date de fin choisie");
      if (planSummary) planSummary.textContent = "Vous avez choisi de programmer " + activityName + " " + frequencyText + (selectedFrequency === "once" ? " le " : " à partir du ") + dateText + " à " + time + ending + ".";
      if (noteInput && noteHelp) {
        noteInput.placeholder = type && type.value === "observation" ? "Ex. Observer les nouvelles feuilles et noter leur couleur." : "Ex. Arroser doucement autour des racines.";
        noteHelp.textContent = type && type.value === "observation" ? "Indiquez ce qu’il faudra observer ou mesurer." : "Indiquez une quantité d’eau ou une consigne utile.";
      }
    }

    if (planningForm) {
      repeatChoices.forEach(function (choice) { choice.addEventListener("change", updatePlanningSummary); });
      repeatDays.forEach(function (day) { day.addEventListener("change", updatePlanningSummary); });
      activityChoices.forEach(function (choice) { choice.addEventListener("change", updatePlanningSummary); });
      if (repeatStart) repeatStart.addEventListener("change", updatePlanningSummary);
      if (repeatUntil) repeatUntil.addEventListener("change", updatePlanningSummary);
      planningForm.elements.planned_time.addEventListener("input", updatePlanningSummary);

      planningForm.addEventListener("submit", function (event) {
        var errors = {};
        var selectedType = planningForm.querySelector('input[name="activity_type"]:checked');
        var frequency = planningForm.querySelector('input[name="repeat_frequency"]:checked');
        var selectedDays = planningForm.querySelectorAll('input[name="repeat_days[]"]:checked');
        if (!selectedType) errors.activity_type = "Choisissez l’activité à programmer.";
        if (!repeatStart.value) errors.planned_date = "Choisissez une date.";
        if (!planningForm.elements.planned_time.value) errors.planned_time = "Choisissez l’heure souhaitée.";
        if (frequency && frequency.value === "weekly" && !selectedDays.length) errors.repeat_days = "Sélectionnez au moins un jour.";
        if (frequency && frequency.value !== "once" && (!repeatUntil.value || repeatUntil.value < repeatStart.value)) errors.repeat_until = "Choisissez une date de fin égale ou postérieure à la date de début.";
        if (planningForm.elements.note.value.length > 500) errors.note = "La note doit contenir 500 caractères au maximum.";
        calendar.querySelectorAll("[data-error-for]").forEach(function (fieldError) { fieldError.textContent = errors[fieldError.dataset.errorFor] || ""; });
        var hasErrors = Object.keys(errors).length > 0;
        if (formError) { formError.hidden = !hasErrors; formError.textContent = hasErrors ? "Vérifiez les champs signalés avant de confirmer." : ""; }
        if (hasErrors) event.preventDefault();
      });

      var cancelButton = planningForm.querySelector("[data-calendar-cancel]");
      if (cancelButton && createPanel) cancelButton.addEventListener("click", function () { planningForm.reset(); createPanel.open = false; updatePlanningSummary(); });
      updatePlanningSummary();
    }
  });

  document.querySelectorAll(".calendar-full-tabs").forEach(function (tabs) {
    tabs.querySelectorAll("[data-calendar-section-tab]").forEach(function (tab) {
      tab.addEventListener("click", function () {
        var pageCalendar = tabs.closest(".plantation-calendar");
        var createPanel = pageCalendar ? pageCalendar.querySelector("[data-calendar-create-panel]") : null;
        if (createPanel && tab.getAttribute("href") === "#calendar-planification") {
          createPanel.open = true;
        }
        tabs.querySelectorAll("[data-calendar-section-tab]").forEach(function (item) {
          item.classList.toggle("is-active", item === tab);
          if (item === tab) item.setAttribute("aria-current", "location");
          else item.removeAttribute("aria-current");
        });
      });
    });
  });
})();
