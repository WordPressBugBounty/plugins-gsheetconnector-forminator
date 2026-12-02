jQuery(function ($) {
  "use strict";

  // Only runs on the "GDPR & Privacy Policy" tab.
  if (!$("#gsfrmn_privacy_save").length) {
    return;
  }

  var GDPR_CLASS = "gsfrmnp-frontend-gdpr-notice";
  var PREVIEW_HEIGHT = 360; // fixed frame height in px; content scrolls inside
  var $frameWrap = $("#gsfrmn-preview-frame-wrap");
  var $frame = $("#gsfrmn-preview-frame");

  // True once the previewed form page has loaded in the frame and is shown.
  var frameActive = false;
  var loadTimer = null;

  /** The document of the preview frame, or null when it cannot be read. */
  function readFrameDoc() {
    if (!$frame.length) {
      return null;
    }
    try {
      return $frame[0].contentDocument || null;
    } catch (e) {
      return null;
    }
  }

  /** The form inside the framed page; the GDPR notice sits right after it. */
  function findFormAnchor(doc) {
    var notice = doc.querySelector("." + GDPR_CLASS);
    if (notice && notice.previousElementSibling) {
      return notice.previousElementSibling;
    }
    return doc.querySelector("form.forminator-custom-form, .forminator-ui");
  }

  /**
   * Wires up one notice block (editor, live preview, enable toggle) so
   * Privacy Policy and GDPR behave identically.
   *
   * The live preview target is the notice element below the form inside the
   * "Form Preview" frame (identified by cssClass). It is looked up on every
   * edit, because the frame reloads whenever another form is picked, and is
   * created on the fly if the notice was disabled when the page loaded.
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
      var doc = frameActive ? readFrameDoc() : null;
      if (!doc) {
        return $();
      }
      var node = doc.querySelector("." + cssClass);
      if (!node) {
        var anchor = findFormAnchor(doc);
        if (!anchor) {
          return $();
        }
        node = doc.createElement("div");
        node.className = cssClass;
        anchor.parentNode.insertBefore(node, anchor.nextSibling);
      }
      return $(node);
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
      applyEnabled: applyEnabled,
      applyText: applyText,
      getContent: getContent,
    };
  }

  function syncSectionVisibility() {
    var brandingOn =
      $("#gsfrmn_branding_enable").length &&
      $("#gsfrmn_branding_enable").is(":checked");
    var gdprOn =
      $("#gsfrmn_gdpr_enable").length &&
      $("#gsfrmn_gdpr_enable").is(":checked");
    var privacyOn =
      $("#gsfrmn_privacy_enable").length &&
      $("#gsfrmn_privacy_enable").is(":checked");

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

  $("#gsfrmn_gdpr_enable").on("change", function () {
    syncSectionVisibility();
    if ($(this).is(":checked")) {
      refreshHiddenEditor("gsfrmngdprtext");
    }
  });

  $("#gsfrmn_privacy_enable").on("change", function () {
    syncSectionVisibility();
    if ($(this).is(":checked")) {
      refreshHiddenEditor("gsfrmnprivacytext");
    }
  });

  $("#gsfrmn_branding_enable").on("change", syncSectionVisibility);

  syncSectionVisibility();

  // The Privacy Policy notice is intentionally not live-previewed: on the
  // front end it only appears on the site's designated Privacy Policy page.

  var privacyBlock = initNoticeBlock("gsfrmn_privacy", "gsfrmnprivacytext");
  var gdprBlock = initNoticeBlock(
    "gsfrmn_gdpr",
    "gsfrmngdprtext",
    "gsfrmnp-frontend-gdpr-notice",
  );

  $("#gsfrmn_privacy_save").on("click", function () {
    var $btn = $(this);
    var $loader = $(".gsfrmn_privacy_loder");
    var $msg = $("#gsfrmn-privacy-popup");

    $loader.addClass("loading");
    $btn.prop("disabled", true);

    var data = {
      action: "gsfrmn_save_privacy_setting",
      nonce: $("#gsfrmn-privacy-setting-ajax-nonce").val(),
    };

    if ($("#gsfrmn_branding_enable").length) {
      data.gsfrmn_branding_enable = $("#gsfrmn_branding_enable").is(":checked")
        ? 1
        : 0;
      data.gsfrmn_branding_display =
        $('input[name="gsfrmn_branding_display"]:checked').val() || "visible";
      data.gsfrmn_branding_nofollow = $(
        'input[name="gsfrmn_branding_nofollow"]',
      ).is(":checked")
        ? 1
        : 0;
    }
    if (privacyBlock) {
      data.gsfrmn_privacy_enable = privacyBlock.enable.is(":checked") ? 1 : 0;
      data.gsfrmn_privacy_text = privacyBlock.getContent();
    }
    if (gdprBlock) {
      data.gsfrmn_gdpr_enable = gdprBlock.enable.is(":checked") ? 1 : 0;
      data.gsfrmn_gdpr_text = gdprBlock.getContent();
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

  /**
   * Form preview: the picked form is shown as its own page in a frame, with the
   * GDPR notice below it. While the page loads a spinner is shown; if it cannot
   * be shown (blocked frame, form missing) an error text replaces the spinner.
   */
  function clearLoadTimer() {
    clearTimeout(loadTimer);
    loadTimer = null;
  }

  function showFrameError() {
    clearLoadTimer();
    frameActive = false;
    $frame.removeAttr("src");
    $frameWrap
      .removeClass("is-loading")
      .addClass("has-error")
      .find("#gsfrmn-preview-error")
      .remove();
    $("<p/>", { id: "gsfrmn-preview-error" })
      .text($frameWrap.data("error-text") || "Unable to load form preview.")
      .appendTo($frameWrap);
  }

  function onFrameLoaded() {
    clearLoadTimer();

    var doc = readFrameDoc();
    var anchor = doc ? findFormAnchor(doc) : null;
    if (!anchor) {
      showFrameError();
      return;
    }

    frameActive = true;
    $frameWrap.removeClass("is-loading has-error");
    $frame.css("height", PREVIEW_HEIGHT + "px");

    // The notice is pinned to the bottom of the frame, so keep the bottom of
    // the form scrollable above it (also when the notice text changes).
    function reserveNoticeSpace() {
      var n = doc.querySelector("." + GDPR_CLASS);
      doc.body.style.setProperty(
        "padding-bottom",
        (n ? n.offsetHeight : 0) + "px",
        "important",
      );
    }
    var noticeEl = doc.querySelector("." + GDPR_CLASS);
    if (noticeEl && doc.defaultView.ResizeObserver) {
      new doc.defaultView.ResizeObserver(reserveNoticeSpace).observe(noticeEl);
    }
    reserveNoticeSpace();

    // Show the notice as it currently is in the editor (text + on/off).
    if (gdprBlock) {
      gdprBlock.applyEnabled();
    }
  }

  $frame.on("load", function () {
    // A cleared src also fires load; only react to a real page.
    if ($frame.attr("src")) {
      onFrameLoaded();
    }
  });

  $("#gsfrmn_preview_form").on("change", function () {
    var url = $(this).find("option:selected").data("url");

    clearLoadTimer();
    frameActive = false;

    if (!url) {
      $frame.removeAttr("src");
      return;
    }

    $frameWrap.removeClass("has-error").addClass("is-loading");
    $("#gsfrmn-preview-error").remove();
    $frame.css("height", PREVIEW_HEIGHT + "px");

    // If the page is blocked or never finishes loading, show an error instead
    // of leaving the loader spinning forever.
    loadTimer = setTimeout(function () {
      if (!frameActive) {
        showFrameError();
      }
    }, 15000);

    $frame.attr("src", url);
  });

  // Load the first form's preview on page load.
  if ($("#gsfrmn_preview_form").val()) {
    $("#gsfrmn_preview_form").trigger("change");
  }
});
