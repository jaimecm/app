document.addEventListener('DOMContentLoaded', function () {
  const API = 'api/api_kpis.php';

  const COLORS = {
    cyan:        '#22D3EE',
    cyanSoft:    '#67E8F9',
    fuchsia:     '#F472B6',
    fuchsiaSoft: '#FDA4AF',
    lime:        '#A3E635',
    limeSoft:    '#D9F99D',
    purple:      '#A78BFA',
    purpleSoft:  '#DDD6FE',
    orange:      '#FB923C',
    orangeSoft:  '#FDBA74',
    slate:       '#94A3B8'
  };

  function formatNumber(value, decimals = 0) {
    return new Intl.NumberFormat('es-PE', {
      minimumFractionDigits: decimals,
      maximumFractionDigits: decimals
    }).format(Number(value || 0));
  }

  function formatCompact(value) {
    const num = Number(value || 0);
    const abs = Math.abs(num);
    if (abs >= 1000000) return `${(num / 1000000).toFixed(1)}M`;
    if (abs >= 1000)    return `${(num / 1000).toFixed(1)}K`;
    return formatNumber(num, 0);
  }

  function fetchJSON(metric) {
    return fetch(`${API}?metric=${metric}`).then(r => {
      if (!r.ok) throw new Error(`Error consultando ${metric}`);
      return r.json();
    });
  }

  function baseChartOptions() {
    return {
      chart: {
        backgroundColor: 'transparent',
        spacingTop: 10,
        spacingRight: 12,
        spacingLeft: 10,
        style: { fontFamily: 'Segoe UI, Tahoma, sans-serif' }
      },
      title:    { text: null },
      credits:  { enabled: false },
      exporting:{ enabled: false },
      legend: {
        itemStyle:      { color: '#cbd5e1', fontWeight: '700' },
        itemHoverStyle: { color: '#ffffff' }
      },
      xAxis: {
        lineColor:  'rgba(148,163,184,0.22)',
        tickColor:  'rgba(148,163,184,0.18)',
        labels:     { style: { color: '#94a3b8', fontSize: '11px' } }
      },
      yAxis: {
        gridLineColor: 'rgba(148,163,184,0.12)',
        labels: { style: { color: '#94a3b8' } },
        title:  { style: { color: '#cbd5e1', fontWeight: '700' } }
      },
      tooltip: {
        backgroundColor: '#0f172a',
        borderColor:     '#334155',
        style:           { color: '#ffffff' }
      },
      plotOptions: {
        series: {
          animation: { duration: 500 },
          dataLabels: {
            style: {
              textOutline: 'none',
              fontSize:    '11px',
              fontWeight:  '800',
              color:       '#e5eefc'
            }
          }
        }
      }
    };
  }

  Promise.all([
    fetchJSON('dashboard_meta'),
    fetchJSON('total_ingresos'),
    fetchJSON('clientes_activos'),
    fetchJSON('nuevos_clientes'),
    fetchJSON('tasa_abandono'),
    fetchJSON('tendencia_ingresos'),
    fetchJSON('clientes_por_mes'),
    fetchJSON('activos_vs_recurrentes'),
    fetchJSON('asistencia_vs_faltas'),
    fetchJSON('eventos_operativos_vs_digitales'),
    fetchJSON('capacidad_vs_uso'),
    fetchJSON('ingreso_vs_costo')
  ]).then(([
    meta,
    totalIngresos,
    clientesActivos,
    nuevosClientes,
    tasaAbandono,
    tendenciaIngresos,
    clientesPorMes,
    activosVsRecurrentes,
    asistenciaVsFaltas,
    eventosOpVsDigitales,
    capacidadVsUso,
    ingresoVsCosto
  ]) => {

    // Título y año
    document.getElementById('dashboard_title').textContent      = `${meta.business_name} · Dashboard ${meta.year}`;
    document.getElementById('dashboard_year_badge').textContent = `Año ${meta.year}`;

    // Tarjetas de valor
    document.getElementById('kpi_total_ingresos').textContent  = formatCompact(totalIngresos.total_ingresos);
    document.getElementById('kpi_clientes_activos').textContent = formatCompact(clientesActivos.clientes_activos);
    document.getElementById('kpi_nuevos_clientes').textContent  = formatCompact(nuevosClientes.nuevos_clientes);
    document.getElementById('kpi_tasa_abandono').textContent    = `${formatNumber(tasaAbandono.tasa_abandono, 1)}%`;

    // GRÁFICO 1 — Línea: Tendencia de ingresos
    Highcharts.chart('chart_tendencia_ingresos', Highcharts.merge(baseChartOptions(), {
      xAxis: {
        categories: tendenciaIngresos.categories,
        labels: { rotation: -35, style: { color: '#94a3b8', fontSize: '10px' } }
      },
      yAxis: { title: { text: 'Ingresos (S/)' } },
      tooltip: { pointFormat: '<b>S/ {point.y:,.2f}</b>' },
      legend: { enabled: false },
      plotOptions: {
        series: {
          marker: { enabled: false },
          dataLabels: { enabled: false }
        }
      },
      series: [{
        type:      'line',
        name:      'Ingresos',
        color:     COLORS.cyan,
        lineWidth: 3,
        data:      tendenciaIngresos.series || []
      }]
    }));

    // GRÁFICO 2 — Columnas: Clientes por mes
    Highcharts.chart('chart_clientes_por_mes', Highcharts.merge(baseChartOptions(), {
      xAxis: {
        categories: clientesPorMes.categories,
        labels: { rotation: -35, style: { color: '#94a3b8', fontSize: '10px' } }
      },
      yAxis: { title: { text: 'Nuevos clientes' } },
      legend: { enabled: false },
      plotOptions: {
        column: {
          borderRadius: 6,
          dataLabels: { enabled: true, formatter: function () { return formatNumber(this.y); } }
        }
      },
      series: [{
        type:  'column',
        name:  'Nuevos clientes',
        color: COLORS.lime,
        data:  clientesPorMes.series || []
      }]
    }));

    // GRÁFICO 3 — Columnas apiladas: Activos vs Recurrentes
    Highcharts.chart('chart_activos_vs_recurrentes', Highcharts.merge(baseChartOptions(), {
      xAxis: {
        categories: activosVsRecurrentes.categories,
        labels: { rotation: -35, style: { color: '#94a3b8', fontSize: '10px' } }
      },
      yAxis: { title: { text: 'Clientes' } },
      plotOptions: {
        column: {
          stacking:     'normal',
          borderRadius: 4,
          dataLabels:   { enabled: false }
        }
      },
      series: [
        {
          type:  'column',
          name:  'Clientes activos',
          color: COLORS.cyan,
          data:  activosVsRecurrentes.clientes_activos || []
        },
        {
          type:  'column',
          name:  'Clientes recurrentes',
          color: COLORS.purple,
          data:  activosVsRecurrentes.clientes_recurrentes || []
        }
      ]
    }));

    // GRÁFICO 4 — Área: Asistencia vs Faltas
    Highcharts.chart('chart_asistencia_vs_faltas', Highcharts.merge(baseChartOptions(), {
      xAxis: {
        categories: asistenciaVsFaltas.categories,
        labels: { rotation: -35, style: { color: '#94a3b8', fontSize: '10px' } }
      },
      yAxis: { title: { text: 'Cantidad' } },
      plotOptions: {
        area: {
          fillOpacity: 0.22,
          marker:      { enabled: false },
          dataLabels:  { enabled: false }
        }
      },
      series: [
        {
          type:  'area',
          name:  'Asistencia',
          color: COLORS.lime,
          data:  asistenciaVsFaltas.asistencia || []
        },
        {
          type:  'area',
          name:  'No show',
          color: COLORS.fuchsia,
          data:  asistenciaVsFaltas.no_show || []
        }
      ]
    }));

    // GRÁFICO 7 — Pie: Eventos operativos vs Digitales
    Highcharts.chart('chart_eventos_pie', Highcharts.merge(baseChartOptions(), {
      tooltip: { pointFormat: '<b>{point.percentage:.1f}%</b> ({point.y:,.0f})' },
      plotOptions: {
        pie: {
          innerSize:  '50%',
          borderWidth: 0,
          dataLabels: {
            enabled:   true,
            distance:  12,
            formatter: function () { return `${this.point.name}: ${formatNumber(this.y)}`; }
          }
        }
      },
      series: [{
        type:   'pie',
        name:   'Eventos',
        colors: [COLORS.purple, COLORS.orange],
        data:   eventosOpVsDigitales.data || []
      }]
    }));

    // GRÁFICO 5 — Columna + Línea: Capacidad vs Uso
    Highcharts.chart('chart_capacidad_vs_uso', Highcharts.merge(baseChartOptions(), {
      xAxis: {
        categories: capacidadVsUso.categories,
        labels: { rotation: -35, style: { color: '#94a3b8', fontSize: '10px' } }
      },
      yAxis: { title: { text: 'Valor (%)' } },
      plotOptions: {
        column: {
          borderRadius: 4,
          dataLabels: { enabled: false }
        }
      },
      series: [
        {
          type:  'column',
          name:  'Ocupación',
          color: COLORS.orange,
          data:  capacidadVsUso.ocupacion || []
        },
        {
          type:      'line',
          name:      'Uso de capacidad',
          color:     COLORS.cyan,
          lineWidth: 2,
          marker:    { enabled: false },
          data:      capacidadVsUso.uso_capacidad || []
        }
      ]
    }));

    // GRÁFICO 6 — Columnas: Ingreso promedio vs Costo de adquisición
    Highcharts.chart('chart_ingreso_vs_costo', Highcharts.merge(baseChartOptions(), {
      xAxis: {
        categories: ingresoVsCosto.categories,
        labels: { rotation: -35, style: { color: '#94a3b8', fontSize: '10px' } }
      },
      yAxis: { title: { text: 'Valor (S/)' } },
      plotOptions: {
        column: {
          borderRadius: 6,
          dataLabels: { enabled: true, formatter: function () { return formatNumber(this.y); } }
        }
      },
      series: [
        {
          type:  'column',
          name:  'Ingreso promedio',
          color: COLORS.cyan,
          data:  ingresoVsCosto.ingreso_promedio || []
        },
        {
          type:  'column',
          name:  'Costo de adquisición',
          color: COLORS.fuchsia,
          data:  ingresoVsCosto.costo_adquisicion || []
        }
      ]
    }));

  }).catch(err => {
    console.error(err);
  });
});
