(function () {
  "use strict";

  var lineChart = null;
  var pieChart = null;
  var chartI18n = {};
  var lastLineData = { labels: [], values: [] };

  function byId(id) {
    return document.getElementById(id);
  }

  if (typeof Chart !== "undefined") {
    Chart.register({
      id: "gsfrmDoughnutCenterText",
      afterDraw: function (chart) {
        if ("doughnut" !== chart.config.type) {
          return;
        }

        var area = chart.chartArea;
        var centerX = (area.left + area.right) / 2;
        var centerY = (area.top + area.bottom) / 2;
        var ctx = chart.ctx;

        ctx.save();
        ctx.textAlign = "center";
        ctx.textBaseline = "middle";
        ctx.font = "700 26px sans-serif";
        ctx.fillStyle = "#111827";
        ctx.fillText(
          (Number(chart.options.gsfrmTotal) || 0).toLocaleString(),
          centerX,
          centerY - 10,
        );
        ctx.font = "400 12px sans-serif";
        ctx.fillStyle = "#6b7280";
        ctx.fillText(chartI18n.total || "Total", centerX, centerY + 14);
        ctx.restore();
      },
    });
  }

  document.addEventListener("DOMContentLoaded", function () {
    initCharts();
    initDashboardFilter();
  });

  function hideInitialChartLoaders() {
    ["gsfrm-line-chart-loading", "gsfrm-pie-chart-loading"].forEach(
      function (id) {
        var loader = byId(id);
        if (loader) {
          loader.classList.add("is-hidden");
        }
      },
    );
  }

  function initCharts() {
    var dataEl = byId("gsfrm-status-chart-data");
    if (!dataEl || typeof Chart === "undefined") {
      hideInitialChartLoaders();
      return;
    }

    var data;
    try {
      data = JSON.parse(dataEl.textContent);
    } catch (e) {
      hideInitialChartLoaders();
      return;
    }

    chartI18n = data.i18n || {};
    renderCharts(data);
    hideInitialChartLoaders();
  }

  function renderCharts(data) {
    lastLineData = { labels: data.labels || [], values: data.values || [] };
    drawLineChart();
    drawStatusChart(data.pie, Number(data.total) || 0);
  }

  var pieColors = [
    "#10b981",
    "#f59e0b",
    "#6d28d9",
    "#ef4444",
    "#3b82f6",
    "#ec4899",
    "#14b8a6",
    "#8b5cf6",
    "#84cc16",
    "#f97316",
  ];

  // Pie: entries per form name.
  function drawStatusChart(pie, total) {
    var pieCanvas = byId("gsfrm-entries-status-chart");
    if (!pieCanvas) {
      return;
    }

    var labels = (pie && pie.labels) || [];
    var values = (pie && pie.values) || [];
    var hasEntries = labels.length > 0;
    var colors;
    if (hasEntries) {
      colors = labels.map(function (_, i) {
        return pieColors[i % pieColors.length];
      });
      labels = labels.map(function (l, i) {
        return l + " (" + values[i] + ")";
      });
    } else {
      labels = [chartI18n.noEntries || "No entries"];
      values = [1];
      colors = ["#ffffff"];
    }

    if (pieChart) {
      pieChart.destroy();
    }

    pieChart = new Chart(pieCanvas.getContext("2d"), {
      type: "doughnut",
      data: {
        labels: labels,
        datasets: [{ data: values, backgroundColor: colors, borderWidth: 0 }],
      },
      options: {
        responsive: true,
        gsfrmTotal: hasEntries ? total : 0,
        plugins: {
          legend: { position: "bottom", onClick: null },
          tooltip: { enabled: hasEntries },
        },
      },
    });
  }

  function drawLineChart() {
    var lineCanvas = byId("gsfrm-entries-line-chart");
    if (!lineCanvas) {
      return;
    }

    if (lineChart) {
      lineChart.destroy();
    }

    lineChart = new Chart(lineCanvas.getContext("2d"), {
      type: "line",
      data: {
        labels: lastLineData.labels,
        datasets: [
          {
            label: chartI18n.entries || "Entries",
            data: lastLineData.values,
            borderColor: "#6d28d9",
            backgroundColor: "rgba(109, 40, 217, 0.12)",
            fill: true,
            tension: 0.35,
            pointRadius: 2,
            borderWidth: 2,
          },
        ],
      },
      options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: {
          x: {
            offset: true,
            ticks: {
              autoSkip: false,
              maxRotation: 90,
              minRotation: 45,
              font: { size: 10 },
            },
          },
          y: { beginAtZero: true, suggestedMax: 5, ticks: { precision: 0 } },
        },
      },
    });
  }

  /**
   * The Form filter re-fetches the stat counts + chart data and refreshes the
   * cards and chart in place.
   */
  function initDashboardFilter() {
    var filterForm = byId("gsfrm-entries-filter-form");
    var nonceField = byId("gsfrm-dashboard-stats-nonce");
    var formLoader = byId("gsfrm-entries-loader");

    if (!filterForm || !nonceField) {
      return;
    }

    var statEls = {
      total: byId("gsfrm-stat-total"),
      submitted: byId("gsfrm-stat-submitted"),
      new_today: byId("gsfrm-stat-new-today"),
    };
    var summaryEls = {
      submitted: byId("gsfrm-summary-submitted"),
      new_today: byId("gsfrm-summary-new-today"),
    };

    function refresh() {
      if (formLoader) {
        formLoader.classList.remove("d-none");
      }

      var formData = new FormData();
      formData.append("action", "gsfrmd_dashboard_stats_query");
      formData.append("security", nonceField.value);
      formData.append("form_id", parseInt(filterForm.value, 10) || 0);

      fetch(window.ajaxurl || "admin-ajax.php", {
        method: "POST",
        body: formData,
        credentials: "same-origin",
      })
        .then(function (res) {
          return res.json();
        })
        .then(function (json) {
          if (!json || !json.success) {
            return;
          }

          var data = json.data;
          Object.keys(statEls).forEach(function (key) {
            if (statEls[key]) {
              statEls[key].textContent = Number(data[key]).toLocaleString();
            }
          });
          Object.keys(summaryEls).forEach(function (key) {
            if (summaryEls[key]) {
              summaryEls[key].textContent = Number(data[key]).toLocaleString();
            }
          });

          renderCharts(data);
        })
        .catch(function () {})
        .then(function () {
          if (formLoader) {
            formLoader.classList.add("d-none");
          }
        });
    }

    filterForm.addEventListener("change", refresh);
  }
})();
