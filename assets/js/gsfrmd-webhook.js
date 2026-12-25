/* ===== Webhooks tab (since 2.0.3) ===== */
/**
 * Toggle visibility of the add-feed form and buttons on click.
 *
 * @since 1.0.0
 */
/* Hide the close-feed button initially */
jQuery(document).ready(function () {
    jQuery("#close-webhook-feed").hide();
    jQuery(".gsfrmd-webhook-create").hide();
    /*  Show the add-feed form and toggle buttons*/
    jQuery(document).on("click", "#add-new-webhook", function () {
        /* Free version: one webhook feed only. Show the upgrade popup instead of the form. */
        if (String(jQuery(this).attr("data-limit-reached")) === "1") {
            jQuery(".gsc-webhook-list__limit-popup").removeClass("d-none");
            return;
        }
        jQuery(".gsfrmd-webhook-create").show();
        jQuery("#add-new-webhook").hide();
        jQuery("#close-webhook-feed").show();
    });

    jQuery(document).on("click", ".gsc-webhook-list__limit-close", function () {
        jQuery(".gsc-webhook-list__limit-popup").addClass("d-none");
    });

    jQuery(document).on("click", ".gsc-webhook-list__limit-popup", function (event) {
        /* Click on the dark overlay (outside the dialog) closes it. */
        if (event.target === this) {
            jQuery(this).addClass("d-none");
        }
    });

    jQuery(document).on("keydown", function (event) {
        if ("Escape" === event.key) {
            jQuery(".gsc-webhook-list__limit-popup").addClass("d-none");
        }
    });

    // Hide the add-feed form and toggle buttons
    jQuery(document).on("click", "#close-webhook-feed", function (event) {
        event.preventDefault(); // Prevent default link behavior
        jQuery("#add-new-webhook").show();
        jQuery("#close-webhook-feed").hide();
        jQuery(".gsfrmd-webhook-create").hide();
    });
});


 jQuery(document).on("click", ".gsc-formidable-webhook-btn", function (e) {
        e.preventDefault();
        var $name = jQuery(".webhookname");
        var $form = jQuery(".gsc_webhook_form_ids");
        var webhook_name = $name.val().trim();
        var form_id = $form.val();

        // Hide old messages
        jQuery(".webhook-success-message").hide().html("");
        jQuery(".webhook-error-message").hide().html("");

        // Show the error under each empty field.
        $name.siblings(".input-msg").toggleClass("d-none", webhook_name !== "");
        $form.siblings(".input-msg").toggleClass("d-none", form_id !== "");

        if (webhook_name !== "" && form_id !== "") {
            // Show loader
            jQuery(".gsfrmd-webhook-create-load").addClass("loading");

            jQuery.post(
                ajaxurl,
                {
                    action: "gsfrmd_free_save_webhook",
                    security: jQuery("#gsfrmd-webhook-nonce").val(),
                    webhook_name: webhook_name,
                    form_id: form_id,
                },
                function (response) {
                    // Hide loader
                    jQuery(".gsfrmd-webhook-create-load").removeClass("loading");

                    if (response.success) {
                        //  SUCCESS MESSAGE SHOW
                        jQuery(".webhook-success-message").text(response.data.message).fadeIn(200);

                        // Reset fields
                        jQuery(".webhookname").val("");
                        jQuery(".gsc_webhook_form_ids").val("");

                        // Optional reload
                        setTimeout(function () {
                            location.reload();
                        }, 1000);
                    } else {

                        jQuery(".webhook-error-message").html(response.data).fadeIn(200);

                        setTimeout(function () {
                            jQuery(".webhook-error-message").fadeOut(300);
                        }, 2000);
                    }
                },
                "json",
            );
        }
    });

 // Clear a field's error as soon as it has a value.
 jQuery(document).on("input change", ".webhookname, .gsc_webhook_form_ids", function () {
    if (jQuery(this).val().trim() !== "") {
        jQuery(this).siblings(".input-msg").addClass("d-none");
    }
 });


/* Webhook editor: field mapping rows, test data and save. */
jQuery(function ($) {
  /* Show the field mapping of the newly selected Formidable form. */
  $(document).on("change", "#gsc-webhook-form", function () {
    var data = ($(this).data("forms") || {})[$(this).val()];
    var $form = $(this).closest("form");
    var $rows = $form.find(".gsc-webhook-editor__mapping-rows");
    var template = document.getElementById("gsc-webhook-editor__row-template");

    if (!data || !template) {
      return;
    }

    /* The row template (used when the form changes) must offer the new form's fields. */
    var fieldSelect = template.content.querySelector(".gsc-webhook-editor__field-select");
    $(fieldSelect).children().not(":first").remove(); // Keep "Select a field".
    var container = fieldSelect;
    var openGroup = "";
    data.fields.forEach(function (field) {
      var group = field.group || "";
      /* Fields are listed under their group heading, as in Formidable forms' feed field map. */
      if (group !== openGroup) {
        container = fieldSelect;
        if (group) {
          container = document.createElement("optgroup");
          container.label = group;
          fieldSelect.appendChild(container);
        }
        openGroup = group;
      }
      container.appendChild(new Option(field.label, field.id));
    });

    $rows.empty();
    $.each(data.mapping, function (index, row) {
      var $row = $(template.innerHTML.trim().replace(/__index__/g, index));
      /* The select is only a read-only label; the hidden input carries the value that is saved. */
      $row.find(".gsc-webhook-editor__field-select").val(row.field_id);
      $row.find('input[name$="[field_id]"]').val(row.field_id);
      $row.find('input[name$="[key]"]').val(row.key);
      $rows.append($row);

      /* Separate keys sent for a repeater's inner fields (display only, not saved). */
      $.each(row.children || [], function (i, child) {
        var $child = $row.clone();
        $child.addClass("gsc-webhook-editor__mapping-row--child");
        $child.find('input[type="hidden"]').remove();
        $child.find('input[name$="[key]"]').removeAttr("name").val(child.key);
        $child.find(".gsc-webhook-editor__field-select").empty().append(
          $("<option>").text($row.find("option:selected").text() + " \u2192 " + child.label),
        );
        $rows.append($child);
      });
    });
    $rows.attr("data-next-index", data.mapping.length);

    $form
      .find(".gsc-webhook-editor__ajax-message")
      .removeClass("gsc-success gsc-error")
      .empty();
  });

  /* The editor is only sent through AJAX, never submitted by the browser. */
  $(document).on("submit", ".gsc-webhook-editor__card", function (e) {
    e.preventDefault();
  });

  /* The webhook can only be enabled while both its name and URL are filled in. */
  function syncWebhookEnableState($form) {
    var $toggle = $form.find('input[name="enabled"]');
    var $label = $toggle.closest(".gsc-webhook-editor__enable");
    var ready =
      $.trim($form.find('[name="feed_name"]').val()) !== "" &&
      $.trim($form.find('[name="webhook_url"]').val()) !== "";

    if (!ready) {
      $toggle.prop("checked", false);
    }

    $toggle.prop("disabled", !ready);
    $label.toggleClass("is-locked", !ready);
    $label.attr("title", ready ? "" : $label.data("locked-title") || "");
    syncWebhookTestButton($form);
  }

  /* Send Test Data only works while Enable Webhook is on. */
  function syncWebhookTestButton($form) {
    var isOn = $form.find('input[name="enabled"]').is(":checked");

    $form.find(".gsc-webhook-editor__test").prop("disabled", !isOn);
  }

  $(document).on("change", '.gsc-webhook-editor__card input[name="enabled"]', function () {
    syncWebhookTestButton($(this).closest("form"));
  });

  $(document).on(
    "input change",
    '.gsc-webhook-editor__card [name="feed_name"], .gsc-webhook-editor__card [name="webhook_url"]',
    function () {
      /* Clear a field's error as soon as it has a value. */
      if ($.trim($(this).val()) !== "") {
        $(this).siblings(".input-msg").addClass("d-none");
      }
      syncWebhookEnableState($(this).closest("form"));
    }
  );

  $(".gsc-webhook-editor__card").each(function () {
    syncWebhookEnableState($(this));
  });

  function sendWebhookForm($button, action) {

    var $form = $button.closest("form");
    var $message = $form.find(".gsc-webhook-editor__ajax-message");
    var $buttons = $form.find("button.gsc-webhook-editor__button");
    var originalLabel = $button.text();
    var data = $form.serializeArray();
    var $empty = $();

    /* Show the error under each empty field instead of sending the request. */
    $form.find('[name="feed_name"], [name="webhook_url"]').each(function () {
      var isEmpty = $.trim($(this).val()) === "";
      $(this).siblings(".input-msg").toggleClass("d-none", !isEmpty);
      if (isEmpty) {
        $empty = $empty.add(this);
      }
    });

    if ($empty.length) {
      clearTimeout($message.data("hideTimer"));
      $message.removeClass("gsc-success gsc-error").empty();
      /* Scroll up to the first empty field, leaving room for its label below the admin bar. */
      $empty[0].focus({ preventScroll: true });
      $("html, body")
        .stop()
        .animate({ scrollTop: Math.max(0, $empty.first().closest(".gsc-webhook-editor__field").offset().top - 80) }, 400);
      return;
    }

    jQuery(".gsfrmd-webhook-editor-load").addClass('loading');

    data.push({ name: "action", value: action });
    data.push({
      name: "security",
      value: $form.find('[name="gsc_webhook_nonce"]').val(),
    });

    function showMessage(isSuccess, response) {
      var message =
        response && response.data && response.data.message
          ? response.data.message
          : $form.data("error");

      $message.addClass(isSuccess ? "gsc-success" : "gsc-error").text(message);

      /* Success messages disappear after 3 seconds; errors stay until the next action. */
       jQuery(".gsfrmd-webhook-editor-load").removeClass('loading');
      if (isSuccess) {
        $message.data(
          "hideTimer",
          setTimeout(function () {
            $message.removeClass("gsc-success gsc-error").empty();
          }, 3000)
        );
      }
    }

    clearTimeout($message.data("hideTimer"));
    $message.removeClass("gsc-success gsc-error").empty();
    $buttons.prop("disabled", true);
    $button.text($button.data("busy-label"));

    $.ajax({
      url: ajaxurl,
      type: "POST",
      dataType: "json",
      data: data,
    })
      .done(function (response) {
        showMessage(!!(response && response.success), response);
      })
      .fail(function (xhr) {
        showMessage(false, xhr.responseJSON);
      })
      .always(function () {
        $buttons.prop("disabled", false);
        $button.text(originalLabel);
        syncWebhookTestButton($form);
      });
  }

  $(document).on("click", ".gs-edit-webhook", function () {
    sendWebhookForm($(this), "gsfrmd_free_update_webhook");
  });

  $(document).on("click", ".gsc-webhook-editor__test", function () {
    sendWebhookForm($(this), "gsfrmd_free_test_webhook");
  });
});

/* Webhook listing: full URL tooltip. Appended to <body> so the scrolling table wrapper cannot clip it. */
jQuery(function ($) {
  var $tip = null;

  function hideTip() {
    if ($tip) {
      $tip.remove();
      $tip = null;
    }
  }

  $(document)
    .on("mouseenter", ".gsc-webhook-list__url[data-full-url]", function () {
      var $cell = $(this);
      hideTip();
      $tip = $('<div class="gsc-webhook-list__tooltip" role="tooltip"></div>')
        .text($cell.attr("data-full-url"))
        .appendTo("body");

      var rect = this.getBoundingClientRect();
      var tipWidth = $tip.outerWidth();
      var tipHeight = $tip.outerHeight();
      var left = Math.max(8, Math.min(rect.left, $(window).width() - tipWidth - 8));
      // Anchor to the text, not the padded cell edge, so the gap stays small.
      var style = window.getComputedStyle(this);
      var textTop = rect.top + (parseFloat(style.paddingTop) || 0);
      var textBottom = rect.bottom - (parseFloat(style.paddingBottom) || 0);
      var top = textTop - tipHeight - 4;
      if (top < 8) {
        top = textBottom + 4; // not enough room above, show below
      }
      $tip.css({ left: left, top: top });
    })
    .on("mouseleave", ".gsc-webhook-list__url[data-full-url]", hideTip);

  $(window).on("scroll resize", hideTip);
  $(document).on("scroll", ".gsc-webhook-list__table-wrap", hideTip);
  $(".gsc-webhook-list__table-wrap").on("scroll", hideTip);
});

/* Webhook listing: enable/disable and delete. */
jQuery(function ($) {
  function showWebhookError($list, response) {
    var message =
      response && response.data && response.data.message
        ? response.data.message
        : $list.data("error");

    $list
      .find(".gsc-webhook-list__message")
      .addClass("notice notice-error")
      .text(message);
  }

  function setWebhookStatus($toggle, isEnabled) {
    $toggle.prop("checked", isEnabled);
  }

  $(document).on("change", ".gsc-webhook-list__toggle", function () {
    var $toggle = $(this);
    var $list = $toggle.closest(".gsc-webhook-list");
    var isEnabled = $toggle.is(":checked");

    $list
      .find(".gsc-webhook-list__message")
      .removeClass("notice notice-error")
      .empty();
    $toggle.prop("disabled", true);

    $.post(
      ajaxurl,
      {
        action: "gsfrmd_free_toggle_webhook",
        security: $list.data("nonce"),
        webhook_id: $toggle.data("webhook-id"),
        enabled: isEnabled ? 1 : 0,
      },
      null,
      "json",
    )
      .done(function (response) {
        if (response && response.success) {
          setWebhookStatus($toggle, isEnabled);
        } else {
          setWebhookStatus($toggle, !isEnabled);
          showWebhookError($list, response);
        }
      })
      .fail(function (xhr) {
        setWebhookStatus($toggle, !isEnabled);
        showWebhookError($list, xhr.responseJSON);
      })
      .always(function () {
        $toggle.prop("disabled", false);
      });
  });

  function closeDeletePopup($list) {
    $list.find(".gsc-webhook-list__popup").addClass("d-none");
    $list.find(".gsc-webhook-list__popup-confirm").prop("disabled", false);
  }

  /* Open the confirmation popup for the clicked webhook. */
  $(document).on("click", ".gsc-webhook-list__button--delete", function () {
    var $button = $(this);
    var $popup = $button
      .closest(".gsc-webhook-list")
      .find(".gsc-webhook-list__popup");

    $popup.data("webhook-id", $button.data("webhook-id")).removeClass("d-none");
    $popup.find(".gsc-webhook-list__popup-cancel").trigger("focus");
  });

  $(document).on("click", ".gsc-webhook-list__popup-cancel", function () {
    closeDeletePopup($(this).closest(".gsc-webhook-list"));
  });

  $(document).on("keydown", function (e) {
    if ("Escape" === e.key) {
      closeDeletePopup($(".gsc-webhook-list"));
    }
  });

  $(document).on("click", ".gsc-webhook-list__popup-confirm", function () {
    var $confirm = $(this);
    var $list = $confirm.closest(".gsc-webhook-list");
    var webhookId = $list.find(".gsc-webhook-list__popup").data("webhook-id");

    /* Show the loader only on the row of the webhook being deleted. */
    var $loader = $list
      .find(".gsc-webhook-list__button--delete")
      .filter(function () {
        return String($(this).data("webhook-id")) === String(webhookId);
      })
      .closest(".gsc-webhook-list__actions")
      .find(".gsfrmd-loading-webhook");

    /* Close the popup right away; the id is already captured above. */
    closeDeletePopup($list);
    $loader.addClass("loading");

    $.post(
      ajaxurl,
      {
        action: "gsfrmd_free_delete_webhook",
        security: $list.data("nonce"),
        webhook_id: webhookId,
      },
      null,
      "json",
    )
      .done(function (response) {
        if (response && response.success) {
          $loader.removeClass("loading");
          /* .webhook-success-message lives in the hidden create form, so use the list's own message area. */
          $list
            .find(".gsc-webhook-list__message")
            .removeClass("notice notice-error")
            .addClass("gsc-msg gsc-success fw-400 text-dark text-center")
            .text($list.data("deleted") || "Webhook Feed deleted successfully.");
          /* Give the user time to read the message before reloading. */
          setTimeout(function () {
            window.location.reload();
          }, 1500);
          return;
        }
        $loader.removeClass("loading");
        showWebhookError($list, response);
      })
      .fail(function (xhr) {
        $loader.removeClass("loading");
        showWebhookError($list, xhr.responseJSON);
      });
  });
});
