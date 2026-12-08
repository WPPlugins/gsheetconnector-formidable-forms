jQuery(document).ready(function ($) {
  function copySystemInfo(btn) {
    if (!btn) return;

    var systemInfoContainer = document.querySelector(".gscff-info-container");
    if (!systemInfoContainer) return;

    var elements = systemInfoContainer.querySelectorAll(
      ".info-button, .info-content td",
    );

    var textToCopy = "";

    elements.forEach(function (el) {
      if (el.classList.contains("info-button")) {
        var clone = el.cloneNode(true);
        var icon = clone.querySelector(".dashicons");
        if (icon) icon.remove();
        var heading = clone.innerText.replace(/\s+/g, " ").trim();
        if (heading) {
          textToCopy += "\n\n### " + heading + " ###\n";
        }
        return;
      }
      if (!el.innerText) return;

      var label = el.previousElementSibling;
      if (label && label.innerText) {
        textToCopy +=
          label.innerText.trim() + ": " + el.innerText.trim() + "\n";
      }
    });

    textToCopy = textToCopy.trim();

    if (!textToCopy) {
      console.error("Nothing to copy");
      return;
    }
    var msgDiv = btn.parentNode.querySelector(".gsc-copy-msg");

    if (!msgDiv) {
      msgDiv = document.createElement("div");
      msgDiv.className = "gsc-copy-msg";
      msgDiv.style.display = "none";

      btn.parentNode.appendChild(msgDiv);
    }
    function showCopied() {
      msgDiv.innerHTML = "Copied successfully";
      msgDiv.style.display = "block";

      setTimeout(function () {
        msgDiv.style.display = "none";
      }, 1000);
    }
    if (navigator.clipboard && window.isSecureContext) {
      navigator.clipboard
        .writeText(textToCopy)
        .then(showCopied)
        .catch(function (err) {
          console.error("Clipboard error:", err);
        });
    } else {
      var textarea = document.createElement("textarea");
      textarea.value = textToCopy;

      textarea.style.position = "fixed";
      textarea.style.left = "-9999px";

      document.body.appendChild(textarea);
      textarea.focus();
      textarea.select();
      try {
        document.execCommand("copy");
        showCopied();
      } catch (e) {
        console.error("Copy failed", e);
      }

      document.body.removeChild(textarea);
    }
  }
  $(document).on("click", "#copy-system-info-pro", function () {
    copySystemInfo(this);
  });
  const allContainers = [
    "#info-container",
    "#wordpress-info-container",
    "#active-info-container",
    "#netplug-info-container",
    "#acplug-info-container",
    "#inplug-info-container",
    "#server-info-container",
    "#database-info-container",
    "#wrcons-info-container",
    "#ftps-info-container",
  ];
  allContainers.forEach((id) => $(id).hide());
  $("#info-container").show();
  function toggleSection(target) {
    allContainers.forEach((id) => {
      if (id !== target) {
        $(id).slideUp();
      }
    });
    $(target).slideToggle();
  }

  $("#gsfrmd-show-info-button").on("click", function () {
    toggleSection("#info-container");
  });

  $("#gsfrmd-show-wordpress-info-button").on("click", function () {
    toggleSection("#wordpress-info-container");
  });

  $("#gsfrmd-show-active-info-button").on("click", function () {
    toggleSection("#active-info-container");
  });

  $("#show-netplug-info-button").on("click", function () {
    toggleSection("#netplug-info-container");
  });

  $("#gsfrmd-show-acplug-info-button").on("click", function () {
    toggleSection("#acplug-info-container");
  });

  $("#show-inplug-info-button").on("click", function () {
    toggleSection("#inplug-info-container");
  });

  $("#gsfrmd-show-server-info-button").on("click", function () {
    toggleSection("#server-info-container");
  });

  $("#gsfrmd-show-database-info-button").on("click", function () {
    toggleSection("#database-info-container");
  });

  $("#gsfrmd-show-wrcons-info-button").on("click", function () {
    toggleSection("#wrcons-info-container");
  });

  $("#gsfrmd-show-ftps-info-button").on("click", function () {
    toggleSection("#ftps-info-container");
  });
});

jQuery(document).ready(function ($) {
  $("#gscfrmdform-copy-logs-info").on("click", function (e) {
    e.preventDefault();

    var rows = $("table tbody tr");
    var copyText = "";

    if (!rows.length) {
      alert("No error logs found.");
      return;
    }

    rows.each(function () {
      var cols = $(this).find("td");

      if (cols.length >= 4) {
        copyText += $(cols[0]).text().trim() + "\n";
        copyText += $(cols[1]).text().trim() + "\n";
        copyText += $(cols[2]).text().trim() + "\n";
        copyText += $(cols[3]).text().trim() + "\n";
        copyText += "----------------------------------------\n\n";
      }
    });

    // Temporary textarea copy
    var tempTextarea = $("<textarea>");
    $("body").append(tempTextarea);
    tempTextarea.val(copyText).select();
    document.execCommand("copy");
    tempTextarea.remove();

    // Show success message
    var $msg = $(".gsc-copy-msg");

    $msg.text("Copied successfully").removeClass("d-none");

    setTimeout(function () {
      $msg.addClass("d-none");
    }, 3000);
  });
});
jQuery(document).ready(function ($) {
  $("#gscfrmdform-csv-info").on("click", function (e) {
    e.preventDefault();

    var rows = $("table.widefat tr");
    var csvContent = "";

    if (rows.length === 0) {
      alert("No error logs found.");
      return;
    }

    rows.each(function () {
      var cols = $(this).find("th, td");
      var rowData = [];

      cols.each(function () {
        var text = $(this).text().trim();
        text = text.replace(/"/g, '""');

        rowData.push('"' + text + '"');
      });

      csvContent += rowData.join(",") + "\n";
    });
    var blob = new Blob([csvContent], { type: "text/csv;charset=utf-8;" });

    var link = document.createElement("a");
    var url = URL.createObjectURL(blob);

    link.setAttribute("href", url);
    link.setAttribute("download", "debug-log.csv");
    link.style.visibility = "hidden";

    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
  });
});
