/* Espace de gestion — comportements du gabarit et du tableau de bord (démonstration). */
(function () {
  "use strict";

  var config = window.SITE_CONFIG || {};

  function toast(message, type) {
    var el = document.querySelector("#site-toast");
    if (!el) return;
    el.textContent = message;
    el.className = "site-toast is-visible is-" + (type || "info");
    window.clearTimeout(toast.timer);
    toast.timer = window.setTimeout(function () { el.classList.remove("is-visible"); }, 4200);
  }

  /* Menu latéral sur petits écrans */
  function setupShell() {
    var app = document.querySelector("[data-app]");
    var toggle = document.querySelector("[data-app-menu]");
    if (!app || !toggle) return;
    var sidebar = document.querySelector("#adm-sidebar");
    function setOpen(open) {
      app.classList.toggle("sidebar-open", open);
      toggle.setAttribute("aria-expanded", String(open));
      toggle.setAttribute("aria-label", open ? "Fermer la navigation" : "Ouvrir la navigation");
      if (open && sidebar) { var first = sidebar.querySelector("a"); if (first) first.focus(); }
    }
    toggle.addEventListener("click", function () { setOpen(!app.classList.contains("sidebar-open")); });
    var scrim = document.querySelector("[data-app-scrim]");
    if (scrim) scrim.addEventListener("click", function () { setOpen(false); });
    document.addEventListener("keydown", function (event) {
      if (event.key === "Escape" && app.classList.contains("sidebar-open")) { setOpen(false); toggle.focus(); }
    });
  }

  /* État affiché sur le site : sélection + publication (démonstration) */
  function setupState() {
    var card = document.querySelector("[data-state-card]");
    if (!card) return;
    var now = card.querySelector("[data-state-now]");
    function sync() {
      var checked = card.querySelector("input[name='site-state']:checked");
      if (!checked) return;
      card.dataset.state = checked.value;
      var label = card.querySelector("label[for='" + checked.id + "']");
      if (now && label) now.textContent = label.textContent;
    }
    card.addEventListener("change", sync);
    sync();
    var publish = card.querySelector("[data-state-publish]");
    if (publish) publish.addEventListener("click", function () {
      toast("Démonstration : l’état « " + (now ? now.textContent : "") + " » n’est pas publié sur le site. Un serveur est nécessaire.", "info");
    });
  }

  /* Filtres du tableau : compteur, état vide, réinitialisation */
  function setupTableFilters() {
    document.querySelectorAll("[data-result-count]").forEach(function (counter) {
      var selector = counter.getAttribute("data-result-count");
      var table = document.querySelector(selector);
      if (!table) return;
      var empty = table.querySelector("[data-filter-empty]");
      function refresh() {
        var items = Array.prototype.slice.call(table.querySelectorAll("[data-filter-item]"));
        var visible = items.filter(function (row) { return !row.hidden; }).length;
        counter.textContent = visible + (visible > 1 ? " éléments" : " élément");
        if (empty) empty.hidden = visible !== 0;
      }
      document.querySelectorAll("[data-filter-target='" + selector + "']").forEach(function (control) {
        control.addEventListener(control.matches("select") ? "change" : "input", function () { window.setTimeout(refresh, 0); });
      });
      document.querySelectorAll("[data-filter-reset='" + selector + "']").forEach(function (button) {
        button.addEventListener("click", function () {
          document.querySelectorAll("[data-filter-target='" + selector + "']").forEach(function (control) {
            control.value = "";
            control.dispatchEvent(new Event("change", { bubbles: true }));
          });
        });
      });
      refresh();
    });
  }

  /* Prochaines gardes : lues depuis config.js dès qu'elles sont renseignées */
  function setupDuty() {
    var list = document.querySelector("[data-duty-list]");
    var calendar = config.schedule && config.schedule.dutyCalendar;
    if (!list || !calendar || !calendar.length) return;
    list.textContent = "";
    calendar.slice(0, 4).forEach(function (entry) {
      var date = typeof entry === "string" ? entry : entry.date;
      var label = typeof entry === "string" ? "Garde" : (entry.label || "Garde");
      var li = document.createElement("li");
      var strong = document.createElement("strong");
      var parsed = /^\d{4}-\d{2}-\d{2}$/.test(date) ? new Date(date + "T12:00:00") : null;
      strong.textContent = parsed ? parsed.toLocaleDateString("fr-FR", { weekday: "long", day: "numeric", month: "long" }) : date;
      li.appendChild(strong);
      li.appendChild(document.createTextNode(label));
      list.appendChild(li);
    });
  }

  /* Horaires : une minute comprise entre 00 et 59, sans seconde ni valeur hors plage. */
  function setupHourValidation() {
    document.querySelectorAll('[data-hour-input], [name="garde_heure_debut"], [name="garde_heure_fin"]').forEach(function (input) {
      input.step = "60";
      input.min = "00:00";
      input.max = "23:59";

      function validateMinutes() {
        var value = input.value;

        if (value === "") {
          input.setCustomValidity("");
          return;
        }

        var match = /^(\d{2}):(\d{2})$/.exec(value);
        if (!match) {
          input.value = "";
          input.setCustomValidity("Utilisez une heure valide au format HH:MM, avec des minutes comprises entre 00 et 59.");
          input.reportValidity();
          return;
        }

        var hour = Number(match[1]);
        var minute = Number(match[2]);
        if (hour > 23 || minute > 59) {
          input.value = "";
          input.setCustomValidity("Minutes invalides : utilisez une valeur comprise entre 00 et 59.");
          input.reportValidity();
          return;
        }

        input.setCustomValidity("");
      }

      input.addEventListener("input", validateMinutes);
      input.addEventListener("change", validateMinutes);
      input.addEventListener("blur", validateMinutes);
      validateMinutes();

      var form = input.closest("form");
      if (form && !form.hasAttribute("data-hour-validation-bound")) {
        form.setAttribute("data-hour-validation-bound", "true");
        form.addEventListener("submit", function (event) {
          var invalid = false;
          form.querySelectorAll('[data-hour-input], [name="garde_heure_debut"], [name="garde_heure_fin"]').forEach(function (hourInput) {
            var match = /^(\d{2}):(\d{2})$/.exec(hourInput.value);
            if (hourInput.value && (!match || Number(match[1]) > 23 || Number(match[2]) > 59)) {
              hourInput.setCustomValidity("Utilisez des minutes comprises entre 00 et 59.");
              invalid = true;
            }
          });
          if (invalid) {
            event.preventDefault();
            form.reportValidity();
          }
        });
      }
    });
  }

  /* Préparation annuelle : aperçu frontend uniquement, aucune garde n'est enregistrée ici. */
  function setupAnnualDutyPreview() {
    var form = document.querySelector("[data-annual-duty-form]");
    if (!form) return;

    var periodStart = form.querySelector('[name="periode_debut"]');
    var periodEnd = form.querySelector('[name="periode_fin"]');
    var firstDuty = form.querySelector('[name="debut"]');
    var interval = form.querySelector('[name="intervalle_semaines"]');
    var count = form.querySelector("[data-duty-count]");
    var summary = form.querySelector("[data-duty-summary]");

    function refreshSummary() {
      periodStart.setCustomValidity("");
      periodEnd.setCustomValidity("");
      firstDuty.setCustomValidity("");
      interval.setCustomValidity("");

      if (!periodStart.value || !periodEnd.value || !firstDuty.value || !interval.value) {
        if (summary) summary.textContent = "Sélectionnez la période annuelle et la première garde pour préparer le cycle.";
        if (count) count.value = "0";
        return;
      }

      var start = new Date(periodStart.value + "T00:00:00");
      var end = new Date(periodEnd.value + "T00:00:00");
      var first = new Date(firstDuty.value + "T00:00:00");

      if (end < start) {
        periodEnd.setCustomValidity("La date de fin doit être postérieure ou égale à la date de début.");
        if (summary) summary.textContent = "La date de fin doit être postérieure ou égale à la date de début.";
        if (count) count.value = "0";
        return;
      }
      if (first < start || first > end) {
        firstDuty.setCustomValidity("La première garde doit être comprise dans la période annuelle.");
        if (summary) summary.textContent = "La première garde doit être comprise dans la période annuelle.";
        if (count) count.value = "0";
        return;
      }

      var weeks = Number(interval.value);
      if (!Number.isInteger(weeks) || weeks < 1 || weeks > 12) {
        interval.setCustomValidity("Choisissez un intervalle entre 1 et 12 semaines.");
        if (summary) summary.textContent = "Choisissez un intervalle valide.";
        return;
      }

      var msPerWeek = 7 * 24 * 60 * 60 * 1000;
      var dutyCount = Math.floor((end - first) / (msPerWeek * weeks)) + 1;
      dutyCount = Math.max(1, dutyCount);
      if (count) count.value = String(dutyCount);
      if (summary) summary.textContent = "Préparation du cycle : " + dutyCount + " garde" + (dutyCount > 1 ? "s" : "") + " couvrant la période sélectionnée.";
    }

    [periodStart, periodEnd, firstDuty, interval].forEach(function (input) {
      if (input) input.addEventListener("input", refreshSummary);
      if (input) input.addEventListener("change", refreshSummary);
    });

    form.addEventListener("submit", function (event) {
      refreshSummary();
      if (!form.checkValidity()) {
        event.preventDefault();
        form.reportValidity();
        return;
      }
      event.preventDefault();
      if (summary) toast(summary.textContent, "info");
    });

    refreshSummary();
  }

  /* Aperçus médias du formulaire de publication : aucun envoi ni stockage ajouté. */
  function setupPublicationMedia() {
    var form = document.querySelector("[data-publication-form]");
    if (!form) return;

    var preview = form.querySelector("[data-media-preview]");
    var typeLabel = form.querySelector("[data-media-type]");
    var image = form.querySelector("[data-media-image]");
    var video = form.querySelector("[data-media-video]");
    var remove = form.querySelector("[data-media-remove]");
    var imageUrl = null;
    var videoUrl = null;

    function clearPreview() {
      if (imageUrl) URL.revokeObjectURL(imageUrl);
      if (videoUrl) URL.revokeObjectURL(videoUrl);
      imageUrl = null;
      videoUrl = null;
      image.hidden = true;
      video.hidden = true;
      image.removeAttribute("src");
      video.pause();
      video.removeAttribute("src");
      video.load();
      preview.hidden = true;
      form.querySelectorAll("[data-media-input]").forEach(function (input) { input.value = ""; });
    }

    form.querySelectorAll("[data-media-input]").forEach(function (input) {
      input.addEventListener("change", function () {
        var file = input.files && input.files[0];
        if (!file) return;

        if (imageUrl) URL.revokeObjectURL(imageUrl);
        if (videoUrl) URL.revokeObjectURL(videoUrl);
        imageUrl = null;
        videoUrl = null;
        image.hidden = true;
        video.hidden = true;
        video.pause();
        video.removeAttribute("src");
        video.load();
        image.removeAttribute("src");

        if (input.dataset.mediaInput === "image") {
          form.querySelector('[data-media-input="video"]').value = "";
          imageUrl = URL.createObjectURL(file);
          image.src = imageUrl;
          image.hidden = false;
          typeLabel.textContent = "Image sélectionnée · " + file.name;
        } else {
          form.querySelector('[data-media-input="image"]').value = "";
          videoUrl = URL.createObjectURL(file);
          video.src = videoUrl;
          video.hidden = false;
          typeLabel.textContent = "Vidéo sélectionnée · " + file.name;
        }
        preview.hidden = false;
      });
    });

    if (remove) remove.addEventListener("click", clearPreview);
  }

  function setupProductMedia() {
    document.querySelectorAll("[data-product-media]").forEach(function (fieldset) {
      var preview = fieldset.querySelector("[data-product-media-preview]");
      var label = fieldset.querySelector("[data-product-media-label]");
      var image = fieldset.querySelector("[data-product-media-image]");
      var video = fieldset.querySelector("[data-product-media-video]");
      var imageUrl = null;
      var videoUrl = null;

      function clearPreview() {
        if (imageUrl) URL.revokeObjectURL(imageUrl);
        if (videoUrl) URL.revokeObjectURL(videoUrl);
        imageUrl = null;
        videoUrl = null;
        image.hidden = true;
        video.pause();
        video.removeAttribute("src");
        video.load();
        image.removeAttribute("src");
        preview.hidden = true;
        fieldset.querySelectorAll("[data-product-media-input]").forEach(function (input) { input.value = ""; });
      }

      fieldset.querySelectorAll("[data-product-media-input]").forEach(function (input) {
        input.addEventListener("change", function () {
          var file = input.files && input.files[0];
          if (!file) return;

          if (imageUrl) URL.revokeObjectURL(imageUrl);
          if (videoUrl) URL.revokeObjectURL(videoUrl);
          imageUrl = null;
          videoUrl = null;
          image.hidden = true;
          video.hidden = true;
          video.pause();
          video.removeAttribute("src");
          video.load();
          image.removeAttribute("src");

          var removeSavedMedia = fieldset.querySelector('[name="supprimer_media"]');
          if (removeSavedMedia) removeSavedMedia.checked = false;

          if (input.dataset.productMediaInput === "image") {
            fieldset.querySelector('[data-product-media-input="video"]').value = "";
            imageUrl = URL.createObjectURL(file);
            image.src = imageUrl;
            image.hidden = false;
            label.textContent = "Image sélectionnée · " + file.name;
          } else {
            fieldset.querySelector('[data-product-media-input="image"]').value = "";
            videoUrl = URL.createObjectURL(file);
            video.src = videoUrl;
            video.hidden = false;
            label.textContent = "Vidéo sélectionnée · " + file.name;
          }
          preview.hidden = false;
        });
      });

      var clearButton = fieldset.querySelector("[data-product-media-clear]");
      if (clearButton) clearButton.addEventListener("click", clearPreview);
    });
  }

  /* Les formats et leurs médias sont envoyés avec le formulaire, puis conservés sur le serveur. */
  function setupHoneyFormats() {
    var rowIndex = 0;

    function bindFormatRow(container, row) {
      var formatInput = row.querySelector("[data-honey-format]");
      var priceInput = row.querySelector("[data-honey-price]");
      var imageInput = row.querySelector("[data-honey-image-input]");
      var imagePreview = row.querySelector("[data-honey-image-preview]");
      var imageElement = row.querySelector("[data-honey-image]");
      var imageLabel = row.querySelector("[data-honey-image-label]");
      var removeImage = row.querySelector('[name$="[remove_image]"]');
      var imageUrl = null;

      function clearImagePreview() {
        if (imageUrl) URL.revokeObjectURL(imageUrl);
        imageUrl = null;
        imageInput.value = "";
        imageElement.removeAttribute("src");
        imageElement.hidden = true;
        imagePreview.hidden = true;
      }

      function syncLegacyFields() {
        var form = container.closest("form");
        var firstFormat = container.querySelector("[data-honey-format]");
        var firstPrice = container.querySelector("[data-honey-price]");
        var legacyFormat = form && form.querySelector("[data-honey-legacy-format]");
        var legacyPrice = form && form.querySelector("[data-honey-legacy-price]");
        if (legacyFormat) legacyFormat.value = firstFormat ? firstFormat.value : "";
        if (legacyPrice) legacyPrice.value = firstPrice ? firstPrice.value : "";
      }

      function syncRemoveButtons() {
        var rows = container.querySelectorAll("[data-honey-format-row]");
        rows.forEach(function (formatRow) {
          var removeButton = formatRow.querySelector("[data-honey-remove]");
          if (!removeButton) return;
          removeButton.disabled = rows.length === 1;
          if (rows.length === 1) {
            removeButton.title = "Un miel doit conserver au moins un format.";
          } else {
            removeButton.removeAttribute("title");
          }
        });
      }

      row.querySelector("[data-honey-remove]").addEventListener("click", function () {
        if (container.querySelectorAll("[data-honey-format-row]").length === 1) return;
        clearImagePreview();
        row.remove();
        syncLegacyFields();
        syncRemoveButtons();
      });

      imageInput.addEventListener("change", function () {
        var file = imageInput.files && imageInput.files[0];
        if (!file) return;
        if (imageUrl) URL.revokeObjectURL(imageUrl);
        imageUrl = URL.createObjectURL(file);
        imageElement.src = imageUrl;
        imageElement.hidden = false;
        imageLabel.textContent = "Image sélectionnée · " + file.name;
        imagePreview.hidden = false;
        if (removeImage) removeImage.checked = false;
      });

      row.querySelector("[data-honey-image-remove]").addEventListener("click", clearImagePreview);
      formatInput.addEventListener("input", syncLegacyFields);
      priceInput.addEventListener("input", syncLegacyFields);
      syncLegacyFields();
      syncRemoveButtons();
    }

    function createFormatRow(container, index) {
      var row = document.createElement("div");
      row.className = "admin-honey-format-row";
      var formatId = "honey-format-" + (++rowIndex);
      var priceId = "honey-price-" + rowIndex;
      var imageId = "honey-image-" + rowIndex;
      row.innerHTML = '<div class="form-group"><label for="' + formatId + '">Format du pot</label><input id="' + formatId + '" name="formats[' + index + '][format]" type="text" maxlength="160" required data-honey-format value=""></div>'
        + '<div class="form-group"><label for="' + priceId + '">Prix indicatif (FCFA)</label><input id="' + priceId + '" name="formats[' + index + '][prix_fcfa]" type="number" min="0" max="10000000" step="1" data-honey-price value=""></div>'
        + '<div class="admin-honey-format-image"><label class="admin-media-choice" for="' + imageId + '"><span>Image de ce format (facultative)</span><input id="' + imageId + '" name="formats[' + index + '][image]" type="file" accept="image/jpeg,image/png,image/webp,image/avif" data-honey-image-input></label><div class="admin-media-preview" data-honey-image-preview hidden><div class="admin-media-preview-head"><strong data-honey-image-label>Image sélectionnée</strong><button class="button button-small button-secondary" type="button" data-honey-image-remove>Retirer</button></div><img data-honey-image alt="Aperçu de l’image du format" hidden></div><label class="admin-checkbox admin-honey-remove-image"><input type="checkbox" name="formats[' + index + '][remove_image]" value="1"> Supprimer l’image enregistrée</label></div>'
        + '<button class="button button-small button-secondary" type="button" data-honey-remove aria-label="Supprimer ce format">Supprimer ce format</button>';
      row.setAttribute("data-honey-format-row", "");
      container.appendChild(row);
      bindFormatRow(container, row);
      return row;
    }

    document.querySelectorAll("[data-honey-formats]").forEach(function (container) {
      var form = container.closest("form");
      var category = form && form.querySelector('[name="categorie"]');
      var nextIndex = Number(container.dataset.nextIndex || 0);

      var addButton = container.parentElement.querySelector("[data-honey-add]");
      if (addButton) {
        addButton.addEventListener("click", function () {
          createFormatRow(container, nextIndex++);
          container.dataset.nextIndex = String(nextIndex);
        });
      }

      container.querySelectorAll("[data-honey-format-row]").forEach(function (row) { bindFormatRow(container, row); });

      function updateVisibility() {
        var isHoney = category ? category.value === "miel" : !!(form && form.querySelector('[name="format"]'));
        var wrapper = container.closest("[data-honey-builder]");
        if (wrapper) wrapper.hidden = !isHoney;
        var catalogueFields = form && form.querySelector("[data-product-catalogue-fields]");
        if (catalogueFields) {
          catalogueFields.hidden = isHoney;
          catalogueFields.querySelectorAll("input").forEach(function (input) { input.disabled = isHoney; });
        }
        var legacyFormat = form && form.querySelector("[data-honey-legacy-format]");
        var legacyPrice = form && form.querySelector("[data-honey-legacy-price]");
        if (legacyFormat) legacyFormat.disabled = !isHoney;
        if (legacyPrice) legacyPrice.disabled = !isHoney;
        if (isHoney && container.querySelectorAll("[data-honey-format-row]").length === 0) {
          createFormatRow(container, nextIndex++);
          container.dataset.nextIndex = String(nextIndex);
        }
        if (!isHoney && form) {
          if (legacyFormat) legacyFormat.value = "";
          if (legacyPrice) legacyPrice.value = "";
        }
      }

      if (category) category.addEventListener("change", updateVisibility);
      updateVisibility();
    });
  }

  function setupCatalogueFamilies() {
    function setFamilyPosition(select, position, family) {
      if (family === "consommables" && Number(position.value) <= 6) position.value = "7";
      if (family === "cosmetiques" && Number(position.value) > 6) position.value = "6";
    }

    document.querySelectorAll("[data-product-category]").forEach(function (category) {
      var form = category.closest("form");
      var position = form && form.querySelector("[data-product-position]");
      if (!position) return;

      function updateSelectedFamily() {
        var option = category.options[category.selectedIndex];
        var family = option && option.dataset.catalogueFamily;
        if (category.value === "miel") {
          position.value = "0";
        } else if (family) {
          setFamilyPosition(category, position, family);
        }
      }

      category.addEventListener("change", updateSelectedFamily);
      updateSelectedFamily();
    });

    document.querySelectorAll("[data-catalogue-family-select]").forEach(function (familySelect) {
      var form = familySelect.closest("form");
      var position = form && form.querySelector("[data-product-position]");
      if (!position) return;

      familySelect.addEventListener("change", function () {
        setFamilyPosition(familySelect, position, familySelect.value);
      });
    });
  }

  function init() { setupShell(); setupState(); setupTableFilters(); setupDuty(); setupHourValidation(); setupAnnualDutyPreview(); setupPublicationMedia(); setupProductMedia(); setupCatalogueFamilies(); setupHoneyFormats(); }
  if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", init); else init();
})();
