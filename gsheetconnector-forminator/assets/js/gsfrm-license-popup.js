/*
 * License gating. The popup is only rendered while the license is inactive, so
 * its presence decides the blocking. Capture phase runs before other handlers.
 */
(function () {
  "use strict";

  var LICENSE_POPUP = "gsfrmnp-license-popup";
  var popup = document.getElementById(LICENSE_POPUP);
  var popupMessage = popup && popup.querySelector(".gsc-msg");

  // Remove the activation result message after a short while.
  if (popupMessage) {
    window.setTimeout(function () {
      if (popupMessage.parentNode) {
        popupMessage.parentNode.removeChild(popupMessage);
      }
    }, 2000);
  }

  document.addEventListener(
    "click",
    function (event) {
      var target = event.target;
      if (!target || !target.closest) {
        return;
      }

      if (target.closest(".gsfrmnp-license-locked")) {
        var popupEl = document.getElementById(LICENSE_POPUP);
        if (!popupEl) {
          // No popup on this screen: let the link load; the server opens it there.
          return;
        }
        event.preventDefault();
        event.stopImmediatePropagation();

        if (popupEl) {
          // Tell the server which tab to open once the license is activated.
          var link = target.closest("a");
          var redirectField = popupEl.querySelector(
            ".gsfrmnp-popup-redirect-tab",
          );
          if (link && link.search && redirectField) {
            var params = new URLSearchParams(link.search);
            redirectField.value = params.get("tab") || "";

            // Keep the Settings sub-tab (e.g. Role Settings) so the user lands on it.
            var subField = popupEl.querySelector(
              ".gsfrmnp-popup-redirect-sub-tab",
            );
            if (subField) {
              subField.value = params.get("sub_tab") || "";
            }

            // options.php returns to this URL after saving, so it lands on the clicked tab.
            popupEl
              .querySelectorAll('input[name="_wp_http_referer"]')
              .forEach(function (referer) {
                referer.value = link.pathname + link.search;
              });
          }
          popupEl.classList.remove("d-none");
        }
        return;
      }

      if (target.closest(".gsfrmnp-license-popup-close")) {
        target.closest(".gsfrmnp-popup-overlay").classList.add("d-none");
        return;
      }

      var view = target.closest(".gsfrmnp-popup-license-view");
      if (view) {
        event.preventDefault();
        var input = view.parentNode.querySelector(
          ".gsfrmnp-popup-license-input",
        );
        input.type = input.type === "password" ? "text" : "password";
        view.classList.toggle("show", input.type === "text");
      }
    },
    true,
  );

  // Returns an error key ("required" | "format" | "length") or "" when the key is valid.
  function licenseError(value) {
    value = value.trim();
    if (!value) {
      return "required";
    }
    if (!/^[A-Za-z0-9]+$/.test(value)) {
      return "format";
    }
    return value.length === 32 ? "" : "length";
  }

  function showError(form, key) {
    var box = form.querySelector(".gsfrmnp-popup-error");
    var input = form.querySelector(".gsfrmnp-popup-license-input");
    if (!box) {
      return;
    }
    box.textContent = key ? box.getAttribute("data-" + key) || "" : "";
    box.classList.toggle("d-none", !key);
    if (input) {
      input.classList.toggle("gsfrmnp-invalid", !!key);
    }
  }

  // Activate stays disabled until a full, valid 32-character key is typed.
  document.addEventListener("input", function (event) {
    var input = event.target;
    if (
      !input.classList ||
      !input.classList.contains("gsfrmnp-popup-license-input")
    ) {
      return;
    }
    if (input.value.length > 32) {
      input.value = input.value.slice(0, 32);
    }
    var error = licenseError(input.value);
    var button =
      input.form && input.form.querySelector(".gsfrmnp-popup-license-activate");
    if (button) {
      button.disabled = "" !== error;
    }
    // Only complain about a bad character while typing; length is checked on blur/submit.
    if (input.form) {
      showError(input.form, "format" === error ? error : "");
    }
  });

  // Length / empty validation once the user leaves the field.
  document.addEventListener(
    "blur",
    function (event) {
      var input = event.target;
      if (
        !input.classList ||
        !input.classList.contains("gsfrmnp-popup-license-input") ||
        !input.form ||
        !input.value
      ) {
        return;
      }
      showError(input.form, licenseError(input.value));
    },
    true,
  );

  // Never submit an invalid key (covers Enter key and re-enabled buttons).
  document.addEventListener("submit", function (event) {
    var form = event.target;
    var input =
      form &&
      form.querySelector &&
      form.querySelector(".gsfrmnp-popup-license-input");
    if (!input) {
      return;
    }
    var error = licenseError(input.value);
    if (error) {
      event.preventDefault();
      showError(form, error);
      input.focus();
    }
  });

  // Reset the popup's validation state whenever it is closed.
  document.addEventListener("click", function (event) {
    if (
      event.target.closest &&
      event.target.closest(".gsfrmnp-license-popup-close")
    ) {
      var form = event.target.closest("form");
      if (form) {
        showError(form, "");
      }
    }
  });
})();
