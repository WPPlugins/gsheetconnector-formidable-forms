jQuery(document).ready(function () {
  /**
   * verify the auth manual api code
   * @since 1.0
   */
  jQuery(document).on("click", "#save-gscfrmdform-manual", function (event) {
    event.preventDefault();
    jQuery("#error_spread").html("");
    var clientId = jQuery("#gscfrmdform-client-id").val();
    var secretId = jQuery("#gscfrmdform-secret-id").val();

    if (clientId != "" && secretId != "") {
      jQuery(".loading-sign-gscfrmdform").addClass("loading");
      var data = {
        action: "save_client_id_sec_id_gapi_gscfrmdform",
        client_id: jQuery("#gscfrmdform-client-id").val(),
        secret_id: jQuery("#gscfrmdform-secret-id").val(),
        gs_frmgsc_client_token: jQuery("#gscfrmdform-client-token").val(),
        security: jQuery("#gs-ajax-nonce").val(),
      };
      jQuery.post(ajaxurl, data, function (response) {
        if (!response.success) {
          jQuery(".loading-sign-gscfrmdform").removeClass("loading");
          jQuery("#gscfrmdform-validation-message").empty();
          jQuery(
            "<span class='error-message'>Access code Can't be blank.</span>",
          ).appendTo("#gscfrmdform-validation-message");
        } else {
          jQuery(".loading-sign").removeClass("loading");
          jQuery("#gscfrmdform-validation-message").empty();
          jQuery(
            "<span class='frmgsc-valid-message'>Your Google Access Code is Authorized and Saved.</span> ",
          ).appendTo("#gscfrmdform-validation-message");

          setTimeout(function () {
            window.location.href = jQuery("#redirect_auth_gscfrmdform").val();
          }, 1000);
        }
      });
    } else {
      jQuery("#error_spread").html(
        "Please Enter Client ID and Client Secret Value.",
      );
    }
  });

  /**
   * verify the api code
   * @since 1.0
   */
  jQuery(document).on("click", "#save-frmdform-gs-code", function (event) {
    event.preventDefault();
    jQuery(".loading-sign-gscfrmdform").addClass("loading");
    jQuery("#save-frmdform-gs-code")
      .prop("disabled", true)
      .addClass("common-disable");
    var data = {
      action: "verify_frmdforms_gs_integation",
      code: jQuery("#formidable-setting-google-access-code").val(),
      security: jQuery("#gs-ajax-nonce").val(),
    };
    jQuery.post(ajaxurl, data, function (response) {
      if (!response.success) {
        jQuery(".loading-sign-gscfrmdform").removeClass("loading");
        jQuery("#save-frmdform-gs-code")
          .prop("disabled", false)
          .removeClass("common-disable");
        jQuery("#gscfrmdform-validation-message").empty();
        // response.data carries the server's actual reason (e.g. an expired
        // sign-in session) when present; fall back to a generic message.
        var errorText =
          response.data && typeof response.data === "string"
            ? response.data
            : "Access code Can't be blank.";
        jQuery(
          "<div class='error-message gsc-msg gsc-error fw-400 text-dark text-center mt-10 pt-10 pb-10 manual-margin'></div>",
        )
          .text(errorText)
          .appendTo("#gscfrmdform-validation-message");

        // This return trip carries ?code= in the URL, which only ever renders
        // the masked-token + Save view (no visible "Sign in with Google" link
        // to act on the message above) - so send the admin back to the plain
        // settings URL to restart the flow, same as the success path does.
        var redirectAuthUrl = jQuery("#redirect_auth_gscfrmdform").val();
        if (redirectAuthUrl) {
          setTimeout(function () {
            window.location.href = redirectAuthUrl;
          }, 2500);
        }
      } else {
        jQuery(".loading-sign-gscfrmdform").removeClass("loading");
        jQuery("#gscfrmdform-validation-message").empty();
        jQuery(
          "<div class='frmgsc-valid-message gsc-msg gsc-success fw-400 text-dark text-center mt-10 pt-10 pb-10 manual-margin'>Your Google Access Code is Authorized and Saved.</div> ",
        ).appendTo("#gscfrmdform-validation-message");

        setTimeout(function () {
          window.location.href = jQuery("#redirect_auth_gscfrmdform").val();
        }, 1000);
      }
    });
  });
  jQuery(document).ready(function ($) {
    /* Check if URL has "code" parameter */
    const code = new URLSearchParams(window.location.search).get("code");

    if (!code) return;

    /*possible targets */
    const selectors = ["#formidable-setting-google-access-code"];

    let target = null;

    /* find which ID exists  */
    for (let sel of selectors) {
      if (document.querySelector(sel)) {
        target = sel;
        break;
      }
    }

    if (target) {
      window.location.hash = target.replace("#", "");

      document.querySelector(target).scrollIntoView({
        behavior: "smooth",
        block: "start",
      });
    }
  });

  /**
   * deactivate the api code
   * @since 1.0
   */
  // Open the styled confirmation popup instead of a native confirm().
  jQuery(document).on("click", "#wp-deactivate-log", function (event) {
    event.preventDefault();
    jQuery("#gscfrmdform-deactivate-popup").removeClass("d-none");
  });

  jQuery(document).on("click", "#gscfrmdform-deactivate-cancel", function () {
    jQuery("#gscfrmdform-deactivate-popup").addClass("d-none");
  });

  jQuery(document).on("click", "#gscfrmdform-deactivate-confirm", function () {
    jQuery("#gscfrmdform-deactivate-popup").addClass("d-none");
    jQuery(".loading-sign-gscfrmdform-deactive").addClass("loading");

    var data = {
      action: "deactivate_wp_integation",
      security: jQuery("#gs-ajax-nonce").val(),
    };
    jQuery.post(ajaxurl, data, function (response) {
      if (response == -1) {
        return false; // Invalid nonce
      }

      if (!response.success) {
        jQuery(".loading-sign-gscfrmdform-deactive").removeClass("loading");
        jQuery("#deactivate-message").empty();
      } else {
        jQuery(".loading-sign-gscfrmdform-deactive").removeClass("loading");
        jQuery("#deactivate-message").empty();
        jQuery(
          "<div class='frmgsc-valid-messagegsc-msg gsc-success fw-400 text-dark text-center mt-10 pt-10 pb-10 manual-margin'>Your account is removed. Reauthenticate again to integrate Formidable Forms with Google Sheet.</div>",
        ).appendTo("#deactivate-message");
        setTimeout(function () {
          location.reload();
        }, 1000);
      }
    });
  });

  /**
   * Integration method selector: Manual / Service are PRO-only. Selecting one
   * opens the matching PRO popup and snaps the dropdown back to "Existing".
   */
  jQuery(document).on("change", "#gscfrmdform_dro_option", function () {
    var value = jQuery(this).val();
    if (value === "1") {
      jQuery("#gscfrmdform-manual-popup-pro").removeClass("d-none");
    } else if (value === "2") {
      jQuery("#gscfrmdform-service-popup-pro").removeClass("d-none");
    }
  });

  jQuery(document).on("click", ".gscfrmdform-popup-close-pro", function () {
    jQuery("#gscfrmdform-manual-popup-pro").addClass("d-none");
    jQuery("#gscfrmdform_dro_option").val("0");
  });

  jQuery(document).on(
    "click",
    ".gscfrmdform-popup-service-close-pro",
    function () {
      jQuery("#gscfrmdform-service-popup-pro").addClass("d-none");
      jQuery("#gscfrmdform_dro_option").val("0");
    },
  );

  jQuery(document).on(
    "click",
    "#gscfrmdform-manual-popup-pro, #gscfrmdform-service-popup-pro",
    function (e) {
      if (jQuery(e.target).is(this)) {
        jQuery(this).addClass("d-none");
        jQuery("#gscfrmdform_dro_option").val("0");
      }
    },
  );

  /**
   * Dismiss the "upgrade to Pro" header notice bar (persisted a week via cookie).
   */
  jQuery(document).on("click", "#gsfrm-pro-dismiss-notice", function () {
    jQuery("#gsfrm-pro-notice-bar").slideUp(200);
    jQuery.post(ajaxurl, {
      action: "gscfrmd_dismiss_pro_notice",
      nonce: jQuery("#gsfrm-notice-nonce").val(),
    });
  });

  // Dismiss the "Authenticate with Google" banner for this page view.
  jQuery(document).on("click", ".gsc-activate-close", function () {
    jQuery(this).closest(".notification-gsc-notice-slider").slideUp(200);
  });

  /**
   * Notification slider (mirrors the Forminator connector): rotate slides with
   * the prev/next arrows, and let each slide be snoozed (15 days) or dismissed.
   */
  (function () {
    var $slider = jQuery(".notification-gsc-notice-slider");
    if (!$slider.length) {
      return;
    }

    var $track = $slider.find(".notification-gsc-slider-track");

    function slides() {
      return $track.find(".notification-gsc-slide");
    }

    function showSlide(i) {
      var $s = slides();
      if (!$s.length) {
        $slider.slideUp(200);
        return;
      }
      if (i < 0) {
        i = $s.length - 1;
      }
      if (i >= $s.length) {
        i = 0;
      }
      $s.removeClass("active").eq(i).addClass("active");
      $slider.data("idx", i);
      $slider.find(".notification-gsc-slider-arrows").toggle($s.length > 1);
    }

    showSlide(0);

    jQuery(document).on(
      "click",
      ".notification-gsc-slider-btn.next",
      function () {
        showSlide((parseInt($slider.data("idx"), 10) || 0) + 1);
      },
    );
    jQuery(document).on(
      "click",
      ".notification-gsc-slider-btn.prev",
      function () {
        showSlide((parseInt($slider.data("idx"), 10) || 0) - 1);
      },
    );

    function removeCurrent($btn) {
      var $slide = $btn.closest(".notification-gsc-slide");
      var idx = slides().index($slide);
      $slide.remove();
      showSlide(idx);
    }

    jQuery(document).on("click", ".gsfrm-notice-dismiss", function () {
      var $btn = jQuery(this);
      jQuery.post(ajaxurl, {
        action: "gscfrmd_dismiss_notice",
        key: $btn.data("key"),
        security: jQuery("#gsfrm-notice-slider-nonce").val(),
      });
      removeCurrent($btn);
    });

    jQuery(document).on("click", ".gsfrm-notice-later", function () {
      var $btn = jQuery(this);
      jQuery.post(ajaxurl, {
        action: "gscfrmd_snooze_notice",
        key: $btn.data("key"),
        security: jQuery("#gsfrm-notice-slider-nonce").val(),
      });
      removeCurrent($btn);
    });
  })();

  /**
     * reset form
     @since 1.0
     */
  jQuery(document).on("click", "#save-gscfrmdform-reset", function (event) {
    jQuery("#gscfrmdform-client-id").val("");
    jQuery("#gscfrmdform-secret-id").val("");
    jQuery("#gscfrmdform-client-token").val("");
    jQuery("#gscfrmdform-client-id").removeAttr("disabled");
    jQuery("#gscfrmdform-secret-id").removeAttr("disabled");
    jQuery("#save-gscfrmdform-manual").removeAttr("disabled");
  });

  /* drop down event for Google API */

  /* drop down event for Google API */

  function html_decode(input) {
    var doc = new DOMParser().parseFromString(input, "text/html");
    return doc.documentElement.textContent;
  }

  /**
   * Clear debug for system status tab
   */
  jQuery(document).on("click", ".clear-content-logs-frm", function () {
    jQuery(".clear-loading-sign-logs-frm").addClass("loading");
    var data = {
      action: "gscfrmdform_clear_debug_logs",
      security: jQuery("#gs-ajax-nonce").val(),
    };
    jQuery.post(ajaxurl, data, function (response) {
      if (response == -1) {
        return false; // Invalid nonce
      }

      if (response.success) {
        jQuery(".clear-loading-sign-logs-frm").removeClass("loading");
        jQuery(".clear-content-logs-msg-frm").html("Logs are cleared.");
        setTimeout(function () {
          location.reload();
        }, 1000);
      }
    });
  });

  /**
   * Display Error logs
   */
  jQuery(document).ready(function ($) {
    // Hide .frm-system-Error-logs initially
    $(".frm-system-Error-logs").hide();

    // Add a variable to track the state
    var isOpen = false;

    // Function to toggle visibility and button text
    function toggleLogs() {
      $(".frm-system-Error-logs").toggle();
      // Change button text based on visibility
      $(".fmdgsc-logs").text(isOpen ? "View" : "Close");
      isOpen = !isOpen; // Toggle the state
    }

    // Toggle visibility and button text when clicking .fmdgsc-logs button
    $(".fmdgsc-logs").on("click", function () {
      toggleLogs();
    });

    // Toggle visibility and button text when clicking .frm-system-Error-logs element
    $(".frm-system-Error-logs").on("click", function () {
      toggleLogs();
    });
  });

  /**
   * Clear debug
   */
  jQuery(document).on("click", ".debug-clear-kk", function () {
    jQuery(".clear-loading-sign-gscfrmdform").addClass("loading");
    var data = {
      action: "gscfrmd_forms_clear_logs",
      security: jQuery("#gs-ajax-nonce").val(),
    };
    jQuery.post(ajaxurl, data, function (response) {
      if (response == -1) {
        return false; // Invalid nonce
      }
      var clear_msg = response.data;
      if (response.success) {
        jQuery(".clear-loading-sign-gscfrmdform").removeClass("loading");
        jQuery("#gscfrmdform-validation-message").empty();
        jQuery(
          "<span class='gs-valid-message'>" + clear_msg + "</span>",
        ).appendTo("#gscfrmdform-validation-message");
        setTimeout(function () {
          location.reload();
        }, 1000);
      }
    });
  });

  // Hide the "Please fill out this field" message as soon as the field is filled.
  jQuery(document).on("input", ".feedName", function () {
    jQuery(".feed-form-msg").hide();
    if (jQuery.trim(jQuery(this).val()) !== "") {
      jQuery(this).next(".input-msg").addClass("d-none");
    }
  });
  jQuery(document).on("change", ".formidableForms", function () {
    if (jQuery(this).val()) {
      jQuery(this).next(".input-msg").addClass("d-none");
    }
  });

  jQuery(document).on("click", ".formidable-gs-sub-btn", function () {
    var $feedName = jQuery(".feedName");
    var $formSelect = jQuery(".formidableForms");
    var feed_name = jQuery.trim($feedName.val());
    var formidableForms = $formSelect.val();
    var isValid = true;

    if (feed_name === "") {
      $feedName.next(".input-msg").removeClass("d-none");
      isValid = false;
    } else {
      $feedName.next(".input-msg").addClass("d-none");
    }

    if (!formidableForms) {
      $formSelect.next(".input-msg").removeClass("d-none");
      isValid = false;
    } else {
      $formSelect.next(".input-msg").addClass("d-none");
    }

    if (isValid) {
      // Show loading indicator
      jQuery(".fld-fetch-load").addClass("loading");

      var data = {
        action: "save_formidable_feed",
        security: jQuery("#gs-ajax-nonce").val(),
        feed_name: feed_name,
        formidableForms: formidableForms,
      };

      jQuery.post(
        ajaxurl,
        data,
        function (response) {
          jQuery(".fld-fetch-load").removeClass("loading");

          if (!response || !response.success) {
            // Duplicate name / validation errors come back via wp_send_json_error.
            var errMsg =
              response && response.data
                ? response.data
                : "Something went wrong. Please try again.";
            jQuery(".feed-error-message").html(errMsg).show();
            jQuery(".feed-success-message").hide();
            jQuery(".feed-form-msg").html(errMsg).show();

            setTimeout(function () {
              jQuery(".feed-error-message, .feed-form-msg").fadeOut();
            }, 2000);
            return;
          }

          jQuery(".feed-form-msg").hide();

          jQuery(".feed-success-message").html(
            response.data || "Feed has been successfully created.",
          );
          jQuery(".feed-error-message").hide();
          jQuery(".feed-success-message").show();

          // Clear input fields
          jQuery(".feedName").val("");
          jQuery(".formidableForms").val("");

          setTimeout(function () {
            location.reload();
          }, 1000);
        },
        "json",
      );
    }
  });
  jQuery(document).ready(function ($) {
    var deleteFeedId = null;
    var $popup = $("#gsfrm-confirm-delete-popup");
    var $popupText = $("#gsfrm-delete-popup-text");
    var defaultDeleteMessage =
      "Are you sure you want to delete this feed? This action cannot be undone.";

    function setDeletePopupMessage(message) {
      var text = message && $.trim(message) ? message : defaultDeleteMessage;
      $popupText.text(text);
    }

    // Open the popup.
    $(document).on("click", ".delete-feed", function (e) {
      e.preventDefault();
      deleteFeedId = $(this).data("feed-id");
      setDeletePopupMessage($(this).data("delete-message"));
      $popup.removeClass("d-none");
    });

    // Cancel.
    $(document).on("click", "#gsfrm-delete-popup-cancel", function () {
      deleteFeedId = null;
      setDeletePopupMessage(defaultDeleteMessage);
      $popup.addClass("d-none");
    });

    // Confirm.
    $(document).on("click", "#gsfrm-delete-popup-confirm", function () {
      if (!deleteFeedId) {
        return;
      }

      var feedId = deleteFeedId;
      $("#gsfrm-delete-popup-confirm").prop("disabled", true);
      setDeletePopupMessage(defaultDeleteMessage);
      $popup.addClass("d-none");
      jQuery(".loading-sign-delete-feed-elegs" + feedId).addClass("loading");

      $.post(
        ajaxurl,
        {
          action: "delete_feed",
          feed_id: feedId,
          security: jQuery("#gs-ajax-nonce").val(),
        },
        function (response) {
          jQuery(".loading-sign-delete-feed-elegs" + feedId).removeClass(
            "loading",
          );
          $popup.addClass("d-none");
          $("#gsfrm-delete-popup-confirm").prop("disabled", false);
          deleteFeedId = null;

          if (response === "success") {
            $("#feed-" + feedId).fadeOut(200, function () {
              $(this).remove();
            });
            setTimeout(function () {
              location.reload();
            }, 400);
          } else {
            console.log("Error deleting feed");
          }
        },
      );
    });
  });
});

/**
 * Edit Feed -> Manual Google Sheets Configuration: require Sheet Name / Sheet ID /
 * Tab Name / Tab ID before saving. Shows the field's ".input-msg" when empty and
 * hides it again once the field is filled.
 *
 * @since 1.1.8
 */
jQuery(function ($) {
  var manualFields = [
    "#edit-sheet-name",
    "#edit-sheet-id",
    "#edit-tab-name",
    "#edit-tab-id",
  ];

  $(document).on("input", manualFields.join(","), function () {
    if ($.trim($(this).val()) !== "") {
      $(this).next(".input-msg").addClass("d-none");
    }
  });

  $(document).on("submit", "#edit-feed-form", function (e) {
    var isValid = true;

    manualFields.forEach(function (sel) {
      var $field = $(sel);
      if (!$field.length) {
        return;
      }
      if ($.trim($field.val()) === "") {
        $field.next(".input-msg").removeClass("d-none");
        isValid = false;
      } else {
        $field.next(".input-msg").addClass("d-none");
      }
    });

    if (!isValid) {
      e.preventDefault();
      if ($("#edit-sheet-name").length) {
        $("html, body").animate(
          { scrollTop: $("#edit-sheet-name").offset().top - 120 },
          300,
        );
      }
    }
  });
});

/**
 * Footer assistant widget toggle (docs / plugins / support menu).
 *
 * @since 1.1.8
 */
jQuery(document).ready(function ($) {
  var btn = $("#gsfrmd-free-assistantBtn");
  var menu = $("#gsfrmd-free-assistantMenu");

  if (btn.length && menu.length) {
    btn.on("click", function (e) {
      e.stopPropagation();
      menu.toggleClass("active");
    });

    $(document).on("click", function (e) {
      if (
        !btn.is(e.target) &&
        btn.has(e.target).length === 0 &&
        !menu.is(e.target) &&
        menu.has(e.target).length === 0
      ) {
        menu.removeClass("active");
      }
    });
  }
});

/**
 * Settings -> General Settings: "Delete Plugin Data on Uninstall" toggle.
 *
 * Save button is disabled until the toggle changes, then persists the value
 * via AJAX and reloads on success.
 *
 * @since 1.1.8
 */
jQuery(document).ready(function ($) {
  var $save = $(".uninstall-settings-save");
  if (!$save.length) {
    return;
  }

  function disableButton() {
    $save.prop("disabled", true).addClass("common-disable");
  }

  function enableButton() {
    $save.prop("disabled", false).removeClass("common-disable");
  }

  disableButton();

  $(document).on("change", "#gs_frm_unistall_settings", function () {
    if ($(this).is(":checked")) {
      $("#gscfrmdform-uninstall-free").removeClass("d-none");
    }
    enableButton();
  });

  $(document).on("click", ".uninstall-cancel, .gsc-pro-close", function () {
    $("#gscfrmdform-uninstall-free").addClass("d-none");
    $("#gs_frm_unistall_settings").prop("checked", false);
    disableButton();
  });

  $(document).on("click", ".uninstall-confirm", function (e) {
    e.preventDefault();
    $("#gscfrmdform-uninstall-free").addClass("d-none");
  });

  $(document).on("click", ".uninstall-settings-save", function () {
    var $button = $(this);
    var $box = $("#gscfrmdform-uninstall-msg");
    var $loader = $(".loading-uninstall");

    $loader.addClass("loading");
    $button.prop("disabled", true);

    var data = {
      action: "gsfrm_save_uninstall_settings_ajax",
      uninstall_setting: $("#gs_frm_unistall_settings").is(":checked")
        ? "Yes"
        : "No",
      security: $("#frm-gs-ajax-nonce").val(),
    };

    $.post(ajaxurl, data, function (response) {
      $loader.removeClass("loading");
      $box.removeClass("d-none");

      setTimeout(function () {
        $box.addClass("d-none");
        if (response && response.success) {
          location.reload();
        } else {
          enableButton();
        }
      }, 2000);
    });
  });
});
document.addEventListener("DOMContentLoaded", function () {
  document.querySelectorAll(".gsc-slider-wrapper").forEach(function (wrapper) {
    const slider = wrapper.querySelector(".gsc-slider");
    const slides = wrapper.querySelectorAll(".gsc-slide");
    const prevBtn = wrapper.querySelector(".gsc-nav.prev");
    const nextBtn = wrapper.querySelector(".gsc-nav.next");
    let current = 0;
    function updateSlider() {
      slider.style.transform = "translateX(" + -current * 100 + "%)";
    }
    nextBtn?.addEventListener("click", function () {
      current = (current + 1) % slides.length;
      updateSlider();
    });
    prevBtn?.addEventListener("click", function () {
      current = (current - 1 + slides.length) % slides.length;
      updateSlider();
    });
    /*  attach function */
    wrapper.goToSlide = function (index) {
      current = index;
      updateSlider();
    };
  });

  /*  AUTO MOVE TO STEP 4   */
  setTimeout(function () {
    const errorBox = document.querySelector(".formidable-permission-error");
    const target = document.querySelector(
      ".formidable-connection-guide-slider",
    );
    if (!errorBox) {
      return;
    }
    if (!target) {
      return;
    }
    if (target.goToSlide) {
      target.goToSlide(3);
      target.scrollIntoView({
        behavior: "smooth",
        block: "center",
      });
      console.log("Auto moved to Step 4");
    } else {
      console.log("goToSlide not available");
    }
  }, 800);
});
document.addEventListener("DOMContentLoaded", function () {
  var el = document.querySelector(".gsfrmd-selected-method");

  if (el && el.dataset.value && el.dataset.value.trim() !== "") {
    var badgeText = el.dataset.value.trim();

    document
      .querySelectorAll(".nav-tab-wrapper .nav-tab")
      .forEach(function (tab) {
        var href = tab.getAttribute("href") || "";

        if (href.indexOf("tab=integration") !== -1) {
          tab.style.position = "relative";

          if (tab.querySelector(".gsfrmd-selected-badge")) return;
          var badge = document.createElement("div");

          if (badgeText == "Auth Required") {
            badge.className = "gsfrmd-auth-required-selected-badge";
            badge.textContent = badgeText;
          } else {
            badge.className = "gsfrmd-selected-badge";
            badge.textContent = badgeText;
          }
          tab.appendChild(badge);
        }
      });
  }
});
jQuery(function ($) {
  $(document).on("click", "#formidableformtable", function (e) {
    var $hitRow = null;

    $(this)
      .find("tr:has(.status-col[data-pro-redirect])")
      .each(function () {
        var r = this.getBoundingClientRect();

        if (
          e.clientX >= r.left &&
          e.clientX <= r.right &&
          e.clientY >= r.top &&
          e.clientY <= r.bottom
        ) {
          $hitRow = $(this);
          return false; // stop the loop
        }
      });

    if (!$hitRow) return;

    e.preventDefault();
    e.stopPropagation();

    $hitRow.addClass("gsc-pro-locked");
    $("#gscfrmdform-popup-pro").removeClass("d-none");
  }); // Close popup

  $(document).on(
    "click",
    ".gscfrmdform-popup-close-pro, .gscfrmd-popup-overlay-pro",
    function (e) {
      if (e.target === this) {
        $("#gscfrmdform-popup-pro").addClass("d-none");
        $(".gsc-pro-locked").removeClass("gsc-pro-locked");
      }
    },
  );
});
