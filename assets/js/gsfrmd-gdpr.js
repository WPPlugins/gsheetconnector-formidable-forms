jQuery(function ($) {
  "use strict";

  // Only runs on the "GDPR & Privacy Policy" tab.
  if (!$("#gsfrmd_privacy_save").length) {
    return;
  }

  /**
   * Wires up one notice block (editor, live preview, enable toggle) so
   * Privacy Policy and GDPR behave identically.
   *
   * The live preview target is the notice markup rendered inside the
   * "Form Preview" embed (identified by cssClass). The embed's HTML is swapped
   * wholesale when the previewed form changes, so the node is looked up fresh
   * on every edit (and created on the fly if the notice isn't saved yet).
   */
  function initNoticeBlock(prefix, editorId, cssClass) {
    var $editorTextarea = $("#" + editorId);
    var $enable = $("#" + prefix + "_enable");
    if (!$editorTextarea.length) {
      return null;
    }

    function getPreviewNode() {
      if (!cssClass) {
        return $();
      }
      var $wrap = $("#gsfrmd_form_preview");
      var $node = $wrap.find("." + cssClass);
      if (!$node.length && $wrap.length) {
        $node = $('<div class="' + cssClass + '"></div>').appendTo($wrap);
      }
      return $node;
    }

    // The Visual tab is TinyMCE; the Code tab edits the textarea directly.
    // Read from whichever is currently active.
    function getContent() {
      if (typeof tinymce !== "undefined") {
        var ed = tinymce.get(editorId);
        if (ed && !ed.isHidden()) {
          return ed.getContent();
        }
      }
      return $editorTextarea.val();
    }

    function applyText() {
      getPreviewNode().html(getContent());
    }

    function applyEnabled() {
      var isOn = !$enable.length || $enable.is(":checked");
      getPreviewNode().toggle(isOn);
    }

    // applyAll() runs on setup and after every preview reload. Only
    // visibility is synced automatically: re-reading the editor right after a
    // TinyMCE (re)initialisation often returns stale/empty content and would
    // overwrite the correct server-rendered text. Text stays in sync through
    // the real input/change listeners below.
    function applyAll() {
      applyEnabled();
    }

    $editorTextarea.on("input", applyText);
    $(document).on("tinymce-editor-init", function (e, editor) {
      if (editor.id === editorId) {
        editor.on("input change keyup SetContent Undo Redo", applyText);
      }
    });

    $enable.on("change", applyEnabled);

    applyAll();

    return {
      editorId: editorId,
      enable: $enable,
      applyAll: applyAll,
      getContent: getContent,
    };
  }

  // Keep the notices fully visible below the form preview instead of inside
  // any scrollable form container.
  function moveNoticesOutOfPreviewScroll() {
    var $wrap = $("#gsfrmd_form_preview");
    if (!$wrap.length) {
      return;
    }
    $wrap
      .find(".gsfrmd-frontend-gdpr-notice, .gsfrmd-frontend-privacy-notice")
      .appendTo($wrap);
  }

  function syncSectionVisibility() {
    var brandingOn =
      $("#gsfrmd_branding_enable").length &&
      $("#gsfrmd_branding_enable").is(":checked");
    var gdprOn =
      $("#gsfrmd_gdpr_enable").length && $("#gsfrmd_gdpr_enable").is(":checked");
    var privacyOn =
      $("#gsfrmd_privacy_enable").length &&
      $("#gsfrmd_privacy_enable").is(":checked");

    $(".gsc-branding-section").toggleClass("d-none", !brandingOn);
    $(".gdpr-section").toggleClass("d-none", !gdprOn);
    $(".gdpr-privacy-section").toggleClass("d-none", !privacyOn);
  }

  // A TinyMCE editor that initialises while its container is display:none
  // never renders its iframe correctly (getContent() keeps returning an empty
  // string), so Save would silently store empty text. Re-creating the editor
  // once its section becomes visible is the standard WordPress fix.
  function refreshHiddenEditor(editorId) {
    if (typeof tinymce === "undefined" || !editorId) {
      return;
    }
    var editor = tinymce.get(editorId);
    if (!editor || !editor.initialized) {
      return;
    }
    tinymce.execCommand("mceRemoveEditor", false, editorId);
    tinymce.execCommand("mceAddEditor", false, editorId);
  }

  $("#gsfrmd_gdpr_enable").on("change", function () {
    syncSectionVisibility();
    if ($(this).is(":checked")) {
      refreshHiddenEditor("gsfrmdgdprtext");
    }
  });

  $("#gsfrmd_privacy_enable").on("change", function () {
    syncSectionVisibility();
    if ($(this).is(":checked")) {
      refreshHiddenEditor("gsfrmdprivacytext");
    }
  });

  $("#gsfrmd_branding_enable").on("change", syncSectionVisibility);

  syncSectionVisibility();

  // The Privacy Policy notice is intentionally not live-previewed: on the
  // front end it only appears on the site's designated Privacy Policy page.
  moveNoticesOutOfPreviewScroll();

  var privacyBlock = initNoticeBlock("gsfrmd_privacy", "gsfrmdprivacytext");
  var gdprBlock = initNoticeBlock(
    "gsfrmd_gdpr",
    "gsfrmdgdprtext",
    "gsfrmd-frontend-gdpr-notice",
  );

  $("#gsfrmd_privacy_save").on("click", function () {
    var $btn = $(this);
    var $loader = $(".gsfrmd_privacy_loder");
    var $msg = $("#gsfrmd-privacy-popup");

    $loader.addClass("loading");
    $btn.prop("disabled", true);

    var data = {
      action: "gsfrmd_save_privacy_setting",
      nonce: $("#gsfrmd-privacy-setting-ajax-nonce").val(),
    };

    if ($("#gsfrmd_branding_enable").length) {
      data.gsfrmd_branding_enable = $("#gsfrmd_branding_enable").is(":checked")
        ? 1
        : 0;
      data.gsfrmd_branding_display =
        $('input[name="gsfrmd_branding_display"]:checked').val() || "visible";
      data.gsfrmd_branding_nofollow = $(
        'input[name="gsfrmd_branding_nofollow"]',
      ).is(":checked")
        ? 1
        : 0;
    }
    if (privacyBlock) {
      data.gsfrmd_privacy_enable = privacyBlock.enable.is(":checked") ? 1 : 0;
      data.gsfrmd_privacy_text = privacyBlock.getContent();
    }
    if (gdprBlock) {
      data.gsfrmd_gdpr_enable = gdprBlock.enable.is(":checked") ? 1 : 0;
      data.gsfrmd_gdpr_text = gdprBlock.getContent();
    }

    $.ajax({
      url: ajaxurl,
      type: "POST",
      dataType: "json",
      data: data,
      success: function (response) {
        if (response && response.success) {
          $msg.removeClass("d-none gsc-error").addClass("gsc-success");
        } else {
          $msg.removeClass("d-none gsc-success").addClass("gsc-error");
        }
      },
      error: function () {
        $msg.removeClass("d-none gsc-success").addClass("gsc-error");
      },
      complete: function () {
        $loader.removeClass("loading");
        $btn.prop("disabled", false);

        // Hide the message, then reload so the saved state is rendered.
        setTimeout(function () {
          $msg.addClass("d-none");
          location.reload();
        }, 2500);
      },
    });
  });

  var previewXhr = null;

  $("#gsfrmd_preview_form").on("change", function () {
    var formId = $(this).val();
    var $preview = $("#gsfrmd_form_preview");

    if (previewXhr) {
      previewXhr.abort();
      previewXhr = null;
    }

    if (!formId) {
      $preview.html("");
      return;
    }

    $preview.addClass("loading").html("");

    previewXhr = $.ajax({
      url: ajaxurl,
      type: "POST",
      dataType: "json",
      data: {
        action: "gsfrmd_preview_form",
        form_id: formId,
        nonce: $("#gsfrmd-privacy-setting-ajax-nonce").val(),
      },
      success: function (response) {
        if (
          response &&
          response.success &&
          response.data &&
          response.data.html
        ) {
          $preview.html(response.data.html);
        } else {
          var msg =
            response && response.data && response.data.message
              ? response.data.message
              : "Unable to load form preview.";
          $preview.text(msg);
        }

        moveNoticesOutOfPreviewScroll();

        if (privacyBlock) {
          privacyBlock.applyAll();
        }
        if (gdprBlock) {
          gdprBlock.applyAll();
        }
      },
      error: function (xhr, status) {
        if (status === "abort") {
          return; // ignore our own aborts
        }
        $preview.text("Unable to load form preview.");
      },
      complete: function () {
        $preview.removeClass("loading");
        previewXhr = null;
      },
    });
  });
});
