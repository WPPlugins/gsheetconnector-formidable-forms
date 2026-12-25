/**
 * Sheet Sync Feeds list (Form Feeds tab) - add/close feed form toggle and the
 * per-feed Active/Inactive status toggle.
 * @since 2.1
 */
jQuery(document).ready(function ($) {
  $("#close-feed").hide();

  $(document).on("click", "#add-new-feed", function () {
    $(".add-feed-form").show();
    $("#add-new-feed").hide();
    $("#close-feed").show();
  });

  $(document).on("click", "#close-feed", function (event) {
    event.preventDefault();
    $("#add-new-feed").show();
    $("#close-feed").hide();
    $(".add-feed-form").hide();
  });

  /* ---- Feed status toggle (Active / Inactive) ---- */
  $(document).on("change", ".feed-status-toggle", function () {
    var $t = $(this),
      $row = $t.closest("tr"),
      $txt = $row.find(".status-text"),
      $loader = $row.find(".feed-status-loading"),
      feedId = $t.data("feed-id"),
      nonce = $t.data("nonce"),
      activeText = $t.data("active-text"),
      inactiveText = $t.data("inactive-text"),
      status = $t.is(":checked") ? 1 : 0;

    // An unconnected feed cannot be enabled: explain and link to its settings.
    if (status === 1 && $t.attr("data-sheet-connected") !== "1") {
      $t.prop("checked", false);
      $("#gsfrmd-connect-feed-link").attr("href", $t.attr("data-feed-url"));
      $("#gsfrmd-feed-not-connected-popup").removeClass("d-none");
      return;
    }

    $row.toggleClass("row-disabled", status === 0);
    $txt.text(status ? activeText : inactiveText);

    // Disable the toggle and show a loading spinner while the request is in flight.
    $t.prop("disabled", true);
    $loader.addClass("loading");

    $.post(
      ajaxurl,
      {
        action: "gscfrmd_toggle_feed_status",
        feed_id: feedId,
        status: status,
        security: nonce,
      },
      function (res) {
        $t.prop("disabled", false);
        $loader.removeClass("loading");
        if (!res || !res.success) {
          $t.prop("checked", status === 0);
          $row.toggleClass("row-disabled", status === 1);
          $txt.text(status ? inactiveText : activeText);

          var errMsg =
            res && res.data
              ? typeof res.data === "string"
                ? res.data
                : res.data.message
              : "Something went wrong. Please try again.";
          //   showFeedToggleMessage(errMsg, true);
        } else {
          //   showFeedToggleMessage(res.data && res.data.message, false);
        }
      },
    ).fail(function () {
      $t.prop("disabled", false);
      $loader.removeClass("loading");
      $t.prop("checked", status === 0);
      $row.toggleClass("row-disabled", status === 1);
      $txt.text(status ? inactiveText : activeText);
      showFeedToggleMessage("Something went wrong. Please try again.", true);
    });
  });

  /* ---- "Feed not connected" popup: Close button, overlay click, Escape ---- */
  $(document).on("click", ".gsfrmd-feed-not-connected-close", function () {
    $("#gsfrmd-feed-not-connected-popup").addClass("d-none");
  });
  $(document).on("click", "#gsfrmd-feed-not-connected-popup", function (event) {
    if (event.target === this) {
      $(this).addClass("d-none");
    }
  });
  $(document).on("keydown", function (event) {
    if (event.key === "Escape") {
      $("#gsfrmd-feed-not-connected-popup").addClass("d-none");
    }
  });

  /**
   * Reuse the page-level .feed-error-message / .feed-success-message banners
   * (already used by the Add Form Feed form) so a failed/successful status
   * toggle is never silent.
   *
   * @param {string}  message
   * @param {boolean} isError
   */
  function showFeedToggleMessage(message, isError) {
    if (!message) {
      return;
    }
    var $error = $(".feed-error-message");
    var $success = $(".feed-success-message");
    $error.hide();
    $success.hide();
    var $target = isError ? $error : $success;
    $target.html(message).show();
    setTimeout(function () {
      $target.fadeOut();
    }, 3000);
  }
});

/* Import feed popup (AJAX upload). */
jQuery(function ($) {
  var $popup = $("#gsfrmd-import-popup");
  var $form = $("#gsfrmd-import-form");
  var $fileName = $("#gsfrmd-import-file-name");
  var defaultFileText = $fileName.text();
  var $submit = $("#gsfrmd-import-submit");
  var $popupMsg = $("#gsfrmd-import-msg");
  var messageTimer;
  var popupMsgTimer;

  if (!$popup.length) {
    return;
  }

  function clearPopupMessage() {
    window.clearTimeout(popupMsgTimer);
    $popupMsg.addClass("d-none").removeClass("gsc-error gsc-success").empty();
  }

  // Show the result inside the import popup itself.
  function showPopupMessage(text, isSuccess) {
    window.clearTimeout(popupMsgTimer);
    popupMsgTimer = window.setTimeout(clearPopupMessage, 2000);
    $popupMsg
      .removeClass("d-none gsc-error gsc-success")
      .addClass(isSuccess ? "gsc-success" : "gsc-error")
      .text(text);
  }

  function getResponseMessage(response) {
    return response && response.data && response.data.message
      ? response.data.message
      : response && response.data
        ? response.data
        : "The feed could not be imported. Please try again.";
  }

  function closeImportPopup() {
    $popup.addClass("d-none");
    clearPopupMessage();
    $form[0].reset();
    $fileName.text(defaultFileText);
  }

  $("#gsfrmd-open-import").on("click", function () {
    $popup.removeClass("d-none");
  });

  $(document).on("click", ".gsfrmd-import-close", closeImportPopup);

  $popup.on("click", function (event) {
    if (event.target === this) {
      closeImportPopup();
    }
  });

  $(document).on("keydown", function (event) {
    if (event.key === "Escape") {
      closeImportPopup();
    }
  });

  $form.on("change", "select, input[type=file]", clearPopupMessage);

  $("#gsfrmd_import_file").on("change", function () {
    var file = this.files && this.files[0];
    $fileName.text(file ? file.name : defaultFileText);
  });

  $form.on("submit", function (event) {
    event.preventDefault();
    if (!$form[0].checkValidity()) {
      $form[0].reportValidity();
      return;
    }

    var formData = new FormData($form[0]);
    clearPopupMessage();
    $submit.prop("disabled", true);

    $.ajax({
      url: ajaxurl,
      type: "POST",
      data: formData,
      dataType: "json",
      processData: false,
      contentType: false,
    })
      .done(function (response) {
        if (response && response.success) {
          showPopupMessage(getResponseMessage(response), true);
          window.setTimeout(function () {
            window.location.reload();
          }, 2000);
        } else {
          // Keep the popup open so the user can fix the file/form and retry.
          showPopupMessage(getResponseMessage(response), false);
        }
      })
      .fail(function (xhr) {
        showPopupMessage(getResponseMessage(xhr.responseJSON), false);
      })
      .always(function () {
        $submit.prop("disabled", false);
      });
  });

  // Auto-hide a result message rendered by the server after a non-AJAX import.
  $(".feed-error-message, .feed-success-message")
    .filter(function () {
      return $.trim($(this).text()) !== "";
    })
    .each(function () {
      var $message = $(this);
      messageTimer = window.setTimeout(function () {
        $message.fadeOut(300);
      }, 6000);
    });
});
