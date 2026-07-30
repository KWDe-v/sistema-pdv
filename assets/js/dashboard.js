/**
 * PDV — dashboard: desenha o gráfico de barras (JS puro, sem bibliotecas)
 * e atualiza métricas periodicamente.
 */
(function () {
  'use strict';

  const chart = document.getElementById('sales-chart');
  if (!chart) return;

  function drawChart(labels, values) {
    const max = Math.max.apply(null, values.concat([1]));
    chart.innerHTML = labels.map(function (label, i) {
      const h = Math.round((values[i] / max) * 100);
      return (
        '<div class="bar-col">' +
          '<span class="bar-value">' + (values[i] > 0 ? PDV.money(values[i]) : '') + '</span>' +
          '<div class="bar" style="height:' + Math.max(2, h) + '%" title="' + PDV.money(values[i]) + '"></div>' +
          '<span class="bar-label">' + label + '</span>' +
        '</div>'
      );
    }).join('');
  }

  const initial = window.PDV_CHART || { labels: [], values: [] };
  drawChart(initial.labels, initial.values);

  // Atualização periódica opcional (a cada 60s).
  setInterval(async function () {
    try {
      const res = await PDV.get('ajax/dashboard');
      if (res.ok && res.chart) drawChart(res.chart.labels, res.chart.values);
    } catch (e) {}
  }, 60000);
})();
