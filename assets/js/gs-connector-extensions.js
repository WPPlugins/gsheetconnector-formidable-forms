jQuery(document).ready(function ($) {
  jQuery(".gsheetconnector-addons-list").each(function () {
    if (jQuery(this).html().trim().length === 0) {
      jQuery(this).addClass("blank_div");
      jQuery(this).prev("div").hide();
    }
  });

  var $activePopup = $("#gsfrm-confirm-active-popup");
  var $deactivatePopup = $("#gsfrm-confirm-dective-popup");
  var gsfrmExtNonce = $("#gsfrm_extensions_nonce").val() || "";
  var gsfrmDeactivateSlug = "";
  var $gsfrmDeactivateBtn = $();
  function gsfrmShowMessage(message) {
    $activePopup.find(".popup-actions-active-msg").text(message || "");
    $activePopup.removeClass("d-none");
  }

  function gsfrmClosePopup($popup) {
    $popup.addClass("d-none");
  }

  $("#gsfrm-popup-active").on("click", function () {
    gsfrmClosePopup($activePopup);
  });

  $(".gsfrm-popup-overlay").on("click", function (e) {
    if (e.target === this) {
      gsfrmClosePopup($(this));
    }
  });

  // ---- Install ----
  $(document).on("click", ".install-plugin-btn", function () {
    var button = $(this);
    var loader = button.closest(".button-bar").find(".loading-sign-install");

    button.prop("disabled", true);
    loader.addClass("loading");

    $.ajax({
      url: ajaxurl,
      type: "POST",
      data: {
        action: "formidable_form_install_plugin",
        security: gsfrmExtNonce,
        plugin_slug: button.data("plugin"),
        download_url: button.data("download"),
      },
      success: function (response) {
        loader.removeClass("loading");
        if (response && response.success) {
          button.hide();
          button.closest(".button-bar").find(".activate-plugin-btn").show();
        } else {
          button.prop("disabled", false);
          gsfrmShowMessage(
            (response && response.data && response.data.message) ||
              "Installation failed. Please try again.",
          );
        }
      },
      error: function () {
        loader.removeClass("loading");
        button.prop("disabled", false);
        gsfrmShowMessage("Error installing the plugin.");
      },
    });
  });

  // ---- Activate ----
  $(document).on("click", ".activate-plugin-btn", function () {
    var button = $(this);
    var loader = button.siblings(".loading-sign-active");

    button.prop("disabled", true);
    loader.addClass("loading");

    $.ajax({
      url: ajaxurl,
      type: "POST",
      data: {
        action: "formidable_form_activate_plugin",
        security: gsfrmExtNonce,
        plugin_slug: button.data("plugin"),
      },
      success: function (response) {
        if (response && response.success) {
          location.reload();
        } else {
          loader.removeClass("loading");
          button.prop("disabled", false);
          gsfrmShowMessage(
            (response && response.data && response.data.message) ||
              "Activation failed. Please try again.",
          );
        }
      },
      error: function () {
        loader.removeClass("loading");
        button.prop("disabled", false);
        gsfrmShowMessage("Error activating the plugin.");
      },
    });
  });

  // ---- Deactivate (confirm popup) ----
  $(document).on("click", ".deactivate-plugin", function (e) {
    e.preventDefault();
    gsfrmDeactivateSlug = $(this).data("plugin");
    $gsfrmDeactivateBtn = $(this);
    if (!gsfrmDeactivateSlug) {
      gsfrmShowMessage("Plugin slug not found.");
      return;
    }
    $deactivatePopup.removeClass("d-none");
  });

  $("#gsfrm-dective-popup-cancel").on("click", function () {
    gsfrmClosePopup($deactivatePopup);
  });

  $("#gsfrm-deactive-popup-confirm").on("click", function () {
    if (!gsfrmDeactivateSlug) {
      return;
    }

    var confirmBtn = $(this);
    // Only the card whose Deactivate button was clicked, not every card.
    var loader = $gsfrmDeactivateBtn
      .closest(".gsc-ext-actions")
      .find(".loading-sign-deactive");

    $deactivatePopup.addClass("d-none");
    loader.addClass("loading");

    $.ajax({
      url: ajaxurl,
      type: "POST",
      dataType: "json",
      data: {
        action: "formidable_form_deactivate_plugin",
        security: gsfrmExtNonce,
        plugin_slug: gsfrmDeactivateSlug,
      },
      success: function (response) {
        loader.removeClass("loading");
        confirmBtn.prop("disabled", false);
        gsfrmClosePopup($deactivatePopup);

        if (response && response.success) {
          location.reload();
        } else {
          gsfrmShowMessage(
            (response && response.data) || "Failed to deactivate plugin.",
          );
        }
      },
      error: function () {
        loader.removeClass("loading");
        confirmBtn.prop("disabled", false);
        gsfrmClosePopup($deactivatePopup);
        gsfrmShowMessage("AJAX request failed. Please try again.");
      },
    });
  });
  document.querySelectorAll(".market-tab").forEach((tab) => {
    tab.addEventListener("click", function () {
      let filter = this.dataset.filter;

      document
        .querySelectorAll(".market-tab")
        .forEach((t) => t.classList.remove("active"));

      this.classList.add("active");

      document.querySelectorAll(".gsc-market-item").forEach((card) => {
        if (filter === "all") {
          card.style.display = "block";
        } else {
          card.style.display = card.classList.contains(filter)
            ? "block"
            : "none";
        }
      });
    });
  });
});
jQuery(document).ready(function ($) {
  $(".gsfrm-pro-counter").each(function () {
    let $this = $(this);
    let countTo = parseFloat($this.attr("data-count"));

    $({ countNum: 0 }).animate(
      {
        countNum: countTo,
      },
      {
        duration: 2500,
        easing: "swing",

        step: function () {
          if (countTo % 1 !== 0) {
            $this.text(this.countNum.toFixed(1));
          } else {
            $this.text(Math.floor(this.countNum));
          }
        },

        complete: function () {
          if (countTo % 1 !== 0) {
            $this.text(countTo.toFixed(1));
          } else {
            $this.text(countTo);
          }
        },
      },
    );
  });
});
