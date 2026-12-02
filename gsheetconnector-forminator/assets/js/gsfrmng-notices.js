document.addEventListener("DOMContentLoaded", function () {
  document
    .querySelectorAll(".gsfrmng-activate-banner, .gsfrmng-review-banner")
    .forEach(function (box) {
    box.querySelectorAll("[data-do]").forEach(function (btn) {
      btn.addEventListener("click", function () {
        var data = new FormData();
        data.append("action", "gsfrmng_global_notice_action");
        data.append("nonce", gsfrmngGlobal.nonce);
        data.append("do", btn.getAttribute("data-do"));
        data.append("notice", btn.getAttribute("data-notice") || "auth");

        fetch(gsfrmngGlobal.ajax_url, {
          method: "POST",
          body: data,
          credentials: "same-origin",
        })
          .then(function (response) {
            return response.json();
          })
          .then(function (response) {
            if (!response || !response.success) {
              throw new Error("Unable to update the notice.");
            }
            box.style.display = "none";
          })
          .catch(function (error) {
            console.error("Global notice action failed:", error);
          });
      });
    });
    });
});
