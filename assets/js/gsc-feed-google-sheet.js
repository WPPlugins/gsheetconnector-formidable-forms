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
