/* Graphiques du tableau de bord (Chart.js, fichier local). Les données et les textes viennent de data-chart. */
(function () {
    'use strict';
    if (!window.Chart) { return; }

    var css = getComputedStyle(document.documentElement);
    var rtl = document.documentElement.dir === 'rtl';
    var INK = css.getPropertyValue('--ink').trim();
    var MUTED = css.getPropertyValue('--muted').trim();
    var GRID = css.getPropertyValue('--line').trim();
    var WHITE = css.getPropertyValue('--white').trim();

    Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
    Chart.defaults.font.size = 13;
    Chart.defaults.color = MUTED;
    Chart.defaults.maintainAspectRatio = false;
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) { Chart.defaults.animation = false; }

    function cut(text) { return text.length > 16 ? text.slice(0, 15) + '…' : text; }

    /* Écrit la valeur au bout de chaque barre (à gauche de la barre en arabe). */
    var barValues = {
        id: 'barValues',
        afterDatasetsDraw: function (chart) {
            var ctx = chart.ctx;
            ctx.save();
            ctx.fillStyle = INK;
            ctx.font = '600 13px ' + Chart.defaults.font.family;
            ctx.textAlign = rtl ? 'right' : 'left';
            ctx.textBaseline = 'middle';
            chart.getDatasetMeta(0).data.forEach(function (bar, i) {
                ctx.fillText(String(chart.data.datasets[0].data[i]), bar.x + (rtl ? -8 : 8), bar.y);
            });
            ctx.restore();
        }
    };

    function tooltip(data) {
        return {
            rtl: rtl, textDirection: rtl ? 'rtl' : 'ltr', displayColors: false, padding: 10, cornerRadius: 8,
            callbacks: {
                title: function (items) { return items.length ? data.labels[items[0].dataIndex] : ''; },
                label: function (item) { return data.head[1] + (rtl ? ': ' : ' : ') + data.values[item.dataIndex]; }
            }
        };
    }

    function line(data) {
        return {
            type: 'line',
            data: {
                labels: data.axe,
                datasets: [{
                    data: data.values, borderColor: data.colors[0], backgroundColor: data.colors[0] + '1a', fill: true, borderWidth: 2,
                    pointRadius: 4, pointHoverRadius: 6, pointBackgroundColor: data.colors[0], pointBorderColor: WHITE, pointBorderWidth: 2
                }]
            },
            options: {
                interaction: { mode: 'index', intersect: false },
                layout: { padding: rtl ? { left: 22 } : { right: 12 } },   /* place pour le nom du dernier mois */
                plugins: { legend: { display: false }, tooltip: tooltip(data) },
                scales: {
                    x: { reverse: rtl, grid: { display: false }, border: { color: GRID }, ticks: { maxRotation: 0 } },
                    y: { position: rtl ? 'right' : 'left', beginAtZero: true, suggestedMax: 4, ticks: { precision: 0, maxTicksLimit: 6 }, grid: { color: GRID }, border: { display: false } }
                }
            }
        };
    }

    function doughnut(data) {
        return {
            type: 'doughnut',
            data: {
                labels: data.labels.map(function (label, i) { return label + ' (' + data.values[i] + ')'; }),
                datasets: [{ data: data.values, backgroundColor: data.colors, borderColor: WHITE, borderWidth: 2 }]
            },
            options: {
                cutout: '62%',
                plugins: {
                    legend: {
                        position: 'bottom', rtl: rtl, textDirection: rtl ? 'rtl' : 'ltr', onClick: null,
                        labels: { color: INK, usePointStyle: true, pointStyle: 'circle', boxHeight: 8, padding: 14 }
                    },
                    tooltip: tooltip(data)
                }
            }
        };
    }

    function bar(data) {
        return {
            type: 'bar',
            data: {
                labels: data.labels.map(cut),
                datasets: [{ data: data.values, backgroundColor: data.colors.length > 1 ? data.colors : data.colors[0], maxBarThickness: 24, borderRadius: 4, borderSkipped: 'start' }]
            },
            options: {
                indexAxis: 'y',
                layout: { padding: rtl ? { left: 34 } : { right: 34 } },
                plugins: { legend: { display: false }, tooltip: tooltip(data) },
                scales: {
                    x: { reverse: rtl, display: false, beginAtZero: true },
                    y: { position: rtl ? 'right' : 'left', grid: { display: false }, border: { color: GRID }, ticks: { color: INK } }
                }
            },
            plugins: [barValues]
        };
    }

    var types = { line: line, doughnut: doughnut, bar: bar };
    var charts = [];
    document.querySelectorAll('canvas[data-chart]').forEach(function (canvas) {
        var data = JSON.parse(canvas.getAttribute('data-chart'));
        charts.push(new Chart(canvas, types[data.type](data)));
    });

    /* Redessine les graphiques quand la police arabe est chargée. */
    if (document.fonts && document.fonts.ready) {
        document.fonts.ready.then(function () { charts.forEach(function (chart) { chart.update('none'); }); });
    }
}());
