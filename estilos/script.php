<!-- Bootstrap core JavaScript-->
<script src="estilos/vendor/jquery/jquery.min.js"></script>
<script src="estilos/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>

<!-- Core plugin JavaScript-->
<script src="estilos/vendor/jquery-easing/jquery.easing.min.js"></script>

<!-- Custom scripts for all pages-->
<script src="estilos/js/sb-admin-2.min.js"></script>

<!-- Page level plugins -->
<script src="estilos/vendor/chart.js/Chart.min.js"></script>

<!-- Page level custom scripts -->
<script src="estilos/js/demo/chart-area-demo.js"></script>
<script src="estilos/js/demo/chart-pie-demo.js"></script>

<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet"/>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<!-- Chart.js (solo si tu template NO lo incluye ya) -->

<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap4.min.css">
<script type="text/javascript" charset="utf8" src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script type="text/javascript" charset="utf8" src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap4.min.js"></script>


<script type="text/javascript" charset="utf8" src="datable/all-years-table.js"></script>
<script type="text/javascript" charset="utf8" src="datable/latest-table.js"></script>

<!-- Filtros -->
<script>
/* ...tus comentarios originales... */

const DATE_RANGE_START = 1960;
const DATE_RANGE_END   = 2100;
const API_URL_BASE = `https://api.worldbank.org/v2/country/all/indicator/SP.POP.TOTL?format=json&date=${DATE_RANGE_START}:${DATE_RANGE_END}&per_page=1000`;

const fmt = new Intl.NumberFormat();
const charts = { area: null, pie: null };
let datosCrudos = [];
let ultimoAnioGlobal = 0;
let indicadorNombre = "Población, total";

const PALETTE = [
  "#4e73df","#1cc88a","#36b9cc","#f6c23e","#e74a3b",
  "#858796","#20c997","#fd7e14","#6f42c1","#2c9faf"
];
const isV3 = () => typeof Chart !== "undefined" && Chart.defaults && Chart.defaults.font;

function setupExportsPop(){
  const link1 = document.querySelector("#dropdownMenuLinkPop")?.parentElement?.nextElementSibling?.querySelector(".dropdown-item[href='#']");
  if (link1) link1.onclick = (e)=>{ e.preventDefault(); descargaPNGPop("myAreaChartPop","area-chart-pop.png"); };

  const link2 = document.querySelector("#dropdownMenuLink2Pop")?.parentElement?.nextElementSibling?.querySelector(".dropdown-item[href='#']");
  if (link2) link2.onclick = (e)=>{ e.preventDefault(); descargaPNGPop("myPieChartPop","pie-chart-pop.png"); };
}
function descargaPNGPop(canvasId, filename){
  const c = elPop(canvasId); if (!c) return;
  const a = document.createElement("a");
  a.href = c.toDataURL("image/png"); a.download = filename; a.click();
}

const elPop = (id) => document.getElementById(id);
const setTextPop = (id, texto) => { const n = elPop(id); if (n) n.textContent = texto; };
const setProgressPop = (id, pct) => {
  const n = elPop(id); if (!n) return;
  const p = Math.max(0, Math.min(100, Number(pct) || 0));
  n.style.width = p + "%"; n.setAttribute("aria-valuenow", String(p));
};
const disableFiltersPop = (disabled) => {
  const selPais = elPop("filterCountryPop");
  const selYear = elPop("filterYearPop");
  const btnReset = elPop("btnResetPop");
  if (selPais) selPais.disabled = disabled;
  if (selYear) selYear.disabled = disabled;
  if (btnReset) btnReset.disabled = disabled;
  if (window.jQuery && jQuery.fn.select2 && selPais) {
    jQuery(selPais).prop("disabled", disabled).trigger("change.select2");
  }
};

const showErrorPop = (msg) => {
  const box = elPop("errorAlertPop");
  const p = elPop("errorMsgPop");
  if (p) p.textContent = msg || "Ocurrió un error al obtener los datos.";
  if (box) box.classList.remove("d-none");
  disableFiltersPop(true);
};
const hideErrorPop = () => {
  const box = elPop("errorAlertPop");
  if (box) box.classList.add("d-none");
  disableFiltersPop(false);
};
const wireRetryPop = (handler) => {
  const btn = elPop("btnRetryPop");
  if (btn) btn.onclick = () => { hideErrorPop(); handler(); };
};

async function traerDatosPop() {
  const primera = await fetchPaginaPop(1);
  const meta = primera.meta;
  let filas = primera.filas;

  const totalPaginas = Number(meta.pages || 1);
  const tareas = [];
  for (let p = 2; p <= totalPaginas; p++) {
    tareas.push(fetchPaginaPop(p).then(r => r.filas));
  }
  if (tareas.length) {
    const resto = await Promise.all(tareas);
    for (const arr of resto) filas = filas.concat(arr);
  }
  return filas;
}

async function fetchPaginaPop(page) {
  const url = `${API_URL_BASE}&page=${page}`;
  const controller = new AbortController();
  const t = setTimeout(() => controller.abort(), 15000);

  try {
    const res = await fetch(url, { signal: controller.signal, headers: { Accept: "application/json" } });
    clearTimeout(t);
    if (!res.ok) throw new Error(`HTTP ${res.status}`);
    const ctype = res.headers.get("content-type") || "";
    if (!ctype.includes("application/json")) {
      const txt = await res.text().catch(()=> "");
      throw new Error(`Respuesta no JSON (${ctype}). Inicio: ${txt.slice(0,120)}`);
    }
    const json = await res.json();
    const meta = json && json[0] ? json[0] : {};
    const filas = Array.isArray(json?.[1]) ? json[1] : [];
    if (!filas.length && page === 1) throw new Error("La API devolvió una lista vacía.");
    return { meta, filas };
  } catch (err) {
    clearTimeout(t);
    if (page === 1) {
      const res2 = await fetch(url, { headers: { Accept: "application/json" } });
      if (!res2.ok) throw new Error(`HTTP ${res2.status}`);
      const json2 = await res2.json();
      const meta2 = json2 && json2[0] ? json2[0] : {};
      const filas2 = Array.isArray(json2?.[1]) ? json2[1] : [];
      if (!filas2.length) throw new Error("La API devolvió una lista vacía (reintento).");
      return { meta: meta2, filas: filas2 };
    }
    throw err;
  }
}

function construirLatestPorISOPop(filas) {
  const latest = {};
  for (let i = 0; i < filas.length; i++) {
    const f = filas[i];
    const iso3 = f.countryiso3code;
    const year = Number(f.date);
    const value = (f.value == null) ? null : Number(f.value);
    if (!iso3 || !year) continue;
    const nombrePais = (f.country && f.country.value) ? f.country.value : "";
    const isAggregate = f.country && f.country.region && f.country.region.id === "NA";
    const prev = latest[iso3];
    if (!prev || year > prev.year || (year === prev.year && value != null && prev.value == null)) {
      latest[iso3] = { country: nombrePais, iso3, value, year, isAggregate };
    }
  }
  return latest;
}

function seriePorISOPop(filas, iso3, yearFiltro = null) {
  const arr = [];
  for (let i = 0; i < filas.length; i++) {
    const f = filas[i];
    if (f.countryiso3code === iso3 && f.value != null) {
      const year = Number(f.date);
      if (yearFiltro && year !== yearFiltro) continue;
      arr.push({ year, value: Number(f.value) });
    }
  }
  arr.sort((a, b) => a.year - b.year);
  return arr;
}

function calcularTop5yCoberturaPop(latestMap, year) {
  const paisesYear = [];
  for (const iso in latestMap) {
    const x = latestMap[iso];
    if (!x.isAggregate && x.year === year) paisesYear.push(x);
  }
  const conValor = paisesYear.filter(p => p.value != null);
  const cobertura = paisesYear.length ? Math.round((conValor.length / paisesYear.length) * 100) : 0;
  const top5 = conValor.slice().sort((a, b) => b.value - a.value).slice(0, 5);
  return { paisesYear, conValor, cobertura, top5 };
}

function dibujarAreaPop(serie, etiquetaY, etiquetaSerie, yearFiltro = null) {
  const c = elPop("myAreaChartPop"); if (!c) return;
  if (charts.area) charts.area.destroy();

  const ctx = c.getContext("2d");
  const gradient = ctx.createLinearGradient(0, 0, 0, ctx.canvas.height);
  gradient.addColorStop(0, "rgba(78,115,223,0.28)");
  gradient.addColorStop(1, "rgba(78,115,223,0.04)");

  // Datos: serie completa o solo un año
  const dataLabels = yearFiltro ? [yearFiltro] : serie.map(p => p.year);
  const dataValues = yearFiltro ? 
    [serie.find(p => p.year === yearFiltro)?.value || 0] : 
    serie.map(p => p.value);

  const data = {
    labels: dataLabels,
    datasets: [{
      // Etiqueta visible al usuario
      label: etiquetaSerie,               // p.ej. "Población de México"
      data: dataValues,
      fill: !yearFiltro,
      tension: 0.25,
      lineTension: 0.25,
      pointRadius: yearFiltro ? 6 : 2,
      pointHoverRadius: yearFiltro ? 8 : 4,
      pointHitRadius: 16,
      borderWidth: yearFiltro ? 3 : 2,
      borderColor: PALETTE[0],
      backgroundColor: gradient
    }]
  };

  const optionsV2 = {
    maintainAspectRatio: false,
    scales: {
      xAxes: [{ gridLines: { display: false }, ticks: { autoSkip: !yearFiltro } }],
      yAxes: [{
        gridLines: { color:"rgba(0,0,0,.05)" },
        scaleLabel: { display:true, labelString: "Habitantes" },
        ticks: { callback: v => formatoNumeroCorto(v) }
      }]
    },
    tooltips: {
      backgroundColor: "rgba(17,24,39,.95)",
      displayColors: false,
      xPadding: 10, yPadding: 10,
      callbacks: {
        title: items => "Año: " + items[0].label,
        label: (i, d) => {
          const v = d.datasets[i.datasetIndex].data[i.index] || 0;
          return " " + d.datasets[i.datasetIndex].label + ": " + formatoNumeroCorto(v);
        }
      }
    },
    legend: { display:false }
  };

  const optionsV3 = {
    maintainAspectRatio: false,
    scales: {
      x: { grid: { display:false }, title: { display:true, text:"Año" } },
      y: {
        grid: { color:"rgba(0,0,0,.05)" },
        title: { display:true, text: "Habitantes" },
        ticks: { callback: v => formatoNumeroCorto(v) }
      }
    },
    plugins: {
      legend: { display:false },
      tooltip: {
        backgroundColor: "rgba(17,24,39,.95)",
        displayColors: false,
        callbacks: {
          title: items => "Año: " + items[0].label,
          label: ctx => " " + ctx.dataset.label + ": " + formatoNumeroCorto(ctx.parsed.y)
        }
      }
    }
  };

  charts.area = new Chart(ctx, { type: yearFiltro ? "bar" : "line", data, options: isV3() ? optionsV3 : optionsV2 });

  // Título visible sobre el gráfico
  const areaTitle = elPop("areaChartTitlePop");
  if (areaTitle) {
    areaTitle.textContent = yearFiltro
      ? (etiquetaSerie + " – " + yearFiltro)
      : (etiquetaSerie + " (serie completa)");
  }
}

function dibujarPiePop(top5, anio, indicador) {
  const c = elPop("myPieChartPop"); if (!c) return;
  if (charts.pie) charts.pie.destroy();

  const labels = top5.map(x => x.country);
  const values = top5.map(x => x.value);
  const colors = labels.map((_, i) => PALETTE[i % PALETTE.length]);
  const total = values.reduce((a,b)=>a+Number(b||0),0);

  const data = { labels, datasets: [{ data: values, backgroundColor: colors, borderColor: "rgba(255,255,255,.9)", borderWidth: 2 }] };

  const optionsV2 = {
    maintainAspectRatio: false,
    legend: { display:true, position:"bottom" },   // ← visible para usuarios
    tooltips: {
      backgroundColor: "rgba(17,24,39,.95)",
      displayColors: true,
      xPadding: 10, yPadding: 10,
      callbacks: {
        label: (i, d) => {
          const val = d.datasets[0].data[i.index] || 0;
          const pct = total ? (val * 100 / total) : 0;
          return ` ${d.labels[i.index]}: ${formatoNumeroCorto(val)} (${pct.toFixed(1)}%)`;
        }
      }
    }
  };

  const optionsV3 = {
    maintainAspectRatio: false,
    plugins: {
      legend: { display:true, position:"bottom" },
      tooltip: {
        backgroundColor: "rgba(17,24,39,.95)",
        displayColors: true,
        callbacks: {
          label: ctx => {
            const val = ctx.parsed || 0;
            const pct = total ? (val * 100 / total) : 0;
            return ` ${ctx.label}: ${formatoNumeroCorto(val)} (${pct.toFixed(1)}%)`;
          }
        }
      }
    }
  };

  charts.pie = new Chart(c.getContext("2d"), { type:"doughnut", data, options: isV3() ? optionsV3 : optionsV2 });

  // Título claro
  const pieTitle = elPop("pieChartTitlePop");
  if (pieTitle) pieTitle.textContent = "Los 5 países más poblados (" + anio + ")";

  // Leyenda HTML adicional (si tienes el contenedor)
  const legendEl = elPop("pieLegendPop");
  if (legendEl) {
    legendEl.innerHTML = "";
    labels.forEach((lbl, i) => {
      const item = document.createElement("span");
      item.className = "legend-item";
      item.innerHTML = `<span class="dot" style="background:${colors[i]}"></span>${lbl}`;
      legendEl.appendChild(item);
    });
  }
}

function pintarCardsPop(latestMap, indicador, yearGlobal, serieSeleccionada, etiquetaSerie, yearFiltro = null) {
  const ultimoAnioDeSerie = serieSeleccionada.length ? serieSeleccionada[serieSeleccionada.length - 1].year : null;

  const valorMostrar = yearFiltro
    ? (serieSeleccionada.find(p => p.year === yearFiltro)?.value ?? null)
    : (serieSeleccionada.length ? serieSeleccionada[serieSeleccionada.length - 1].value : null);

  // Card 1: valor principal
  setTextPop("card1TitlePop", "Población");
  setTextPop("card1ValuePop", (valorMostrar != null) ? formatoNumeroCorto(Math.round(valorMostrar)) : "Sin datos");

  // Año usado para resto de métricas
  const yearParaMetricas = yearFiltro || ultimoAnioDeSerie || yearGlobal;

  const t = calcularTop5yCoberturaPop(latestMap, yearParaMetricas);
  setTextPop("card2TitlePop", "Países con dato en " + yearParaMetricas);
  setTextPop("card2ValuePop", t.conValor.length + " / " + t.paisesYear.length);

  setTextPop("card3TitlePop", "Cobertura del indicador (" + yearParaMetricas + ")");
  setTextPop("card3ValuePop", t.cobertura + "%");
  setProgressPop("card3BarPop", t.cobertura);

  setTextPop("card4TitlePop", yearFiltro ? "Año seleccionado" : "Último año con dato");
  setTextPop("card4ValuePop", String(yearParaMetricas));

  const areaTitle = elPop("areaChartTitlePop");
  if (areaTitle) {
    areaTitle.textContent = yearFiltro
      ? (etiquetaSerie + " – " + yearFiltro)
      : (etiquetaSerie + " (serie completa)");
  }
}


function poblarFiltroPaisPop(latestMap) {
  const sel = elPop("filterCountryPop"); if (!sel) return;
  sel.innerHTML = '<option value="WLD" selected>WLD — Mundo</option>';

  const lista = [];
  for (const iso in latestMap) {
    const x = latestMap[iso];
    if (!x.isAggregate) lista.push({ iso, name: x.country });
  }
  lista.sort((a, b) => a.name.localeCompare(b.name));
  for (const item of lista) {
    const opt = document.createElement("option");
    opt.value = item.iso; opt.textContent = item.iso + " — " + item.name;
    sel.appendChild(opt);
  }
  if (window.jQuery && jQuery.fn.select2) {
    jQuery(sel).select2({ width: "100%", placeholder: "Elegir país..." });
  }
}

function poblarFiltroAnioPop(minYear, maxYear) {
  const sel = elPop("filterYearPop"); if (!sel) return;
  sel.innerHTML = "";

  const optAll = document.createElement("option");
  optAll.value = "ALL";
  optAll.textContent = "Todos los años";
  sel.appendChild(optAll);

  for (let y = maxYear; y >= minYear; y--) {
    const opt = document.createElement("option");
    opt.value = y; opt.textContent = y;
    sel.appendChild(opt);
  }
  sel.value = "ALL";
}

function formatoNumeroCorto(n){
  if (n == null || isNaN(n)) return "Sin datos";
  const v = Number(n);
  if (Math.abs(v) >= 1e9)  return (v/1e9).toFixed(1).replace(".", ",") + " mil millones";
  if (Math.abs(v) >= 1e6)  return (v/1e6).toFixed(1).replace(".", ",") + " millones";
  if (Math.abs(v) >= 1e3)  return (v/1e3).toFixed(1).replace(".", ",") + " mil";
  return new Intl.NumberFormat("es").format(v);
}


// 👇 Añade este helper cerca de las utilidades
function obtenerISO3(valor) {
  if (!valor) return "WLD";
  return String(valor).split(/[—\-\,]/)[0].trim().toUpperCase().slice(0,3);
}


function valorPaisActual() {
  const selPais = document.getElementById("filterCountryPop");
  if (!selPais) return "WLD";
  if (window.jQuery && jQuery.fn.select2) {
    const v = jQuery(selPais).val();
    return obtenerISO3(v);
  }
  return obtenerISO3(selPais.value);
}
// Dame el nombre de país legible a partir del mapa latest (o "Mundo" para WLD)
function nombrePaisDeISO(latestMap, iso){
  if (iso === "WLD") return "Mundo";
  const item = latestMap && latestMap[iso];
  return (item && item.country) ? item.country : iso;
}

function conectarEventosPop(latestMap) {
  const selPais = elPop("filterCountryPop");
  const selYear = elPop("filterYearPop");
  const btnReset = elPop("btnResetPop");

  const refrescar = (forzarTodosLosAnios = false) => {
    const isoElegido = valorPaisActual();
    if (forzarTodosLosAnios && selYear) selYear.value = "ALL";

    const yearSel = selYear ? selYear.value : String(ultimoAnioGlobal);
    const isAllYears = (yearSel === "ALL");
    const yearFiltro = isAllYears ? null : Number(yearSel);

    const serie = seriePorISOPop(datosCrudos, isoElegido, yearFiltro);
    const ultimoAnioDeSerie = serie.length ? serie[serie.length - 1].year : ultimoAnioGlobal;
    const yearEfectivo = yearFiltro || ultimoAnioDeSerie;

    // Etiqueta legible: "Población de México" o "Población del Mundo"
    const nombrePais = nombrePaisDeISO(latestMap, isoElegido);
    const etiquetaSerie = (nombrePais === "Mundo") ? "Población del Mundo" : ("Población de " + nombrePais);

    pintarCardsPop(latestMap, indicadorNombre, ultimoAnioGlobal, serie, etiquetaSerie, yearFiltro);
    dibujarAreaPop(serie, indicadorNombre, etiquetaSerie, yearFiltro);

    const res = calcularTop5yCoberturaPop(latestMap, yearEfectivo);
    dibujarPiePop(res.top5, yearEfectivo, indicadorNombre);

    // Ajustes de textos auxiliares para que suenen naturales
    if (isAllYears) {
      setTextPop("card2TitlePop", "Países con dato en " + yearEfectivo);
      setTextPop("card3TitlePop", "Cobertura del indicador (" + yearEfectivo + ")");
      const pieTitle = elPop("pieChartTitlePop");
      if (pieTitle) pieTitle.textContent = "Los 5 países más poblados (" + yearEfectivo + ")";
    } else {
      setTextPop("card2TitlePop", "Países con dato en " + yearFiltro);
      setTextPop("card3TitlePop", "Cobertura del indicador (" + yearFiltro + ")");
      const pieTitle = elPop("pieChartTitlePop");
      if (pieTitle) pieTitle.textContent = "Los 5 países más poblados (" + yearFiltro + ")";
    }
  };

  // Eventos robustos (select2 o nativo)
  if (selPais) {
    if (window.jQuery && jQuery.fn.select2) {
      jQuery(selPais).off("change.select2._pop select2:select._pop");
      jQuery(selPais).on("change.select2._pop select2:select._pop", () => refrescar(true));
    } else {
      selPais.removeEventListener("change", selPais._popHandler || (()=>{}));
      selPais._popHandler = () => refrescar(true);
      selPais.addEventListener("change", selPais._popHandler);
    }
  }
  if (selYear) {
    selYear.removeEventListener("change", selYear._popHandler || (()=>{}));
    selYear._popHandler = () => refrescar(false);
    selYear.addEventListener("change", selYear._popHandler);
  }
  if (btnReset) {
    btnReset.removeEventListener("click", btnReset._popHandler || (()=>{}));
    btnReset._popHandler = () => {
      if (selPais) {
        if (window.jQuery && jQuery.fn.select2) { jQuery(selPais).val("WLD").trigger("change.select2"); }
        else selPais.value = "WLD";
      }
      if (selYear) selYear.value = "ALL";
      refrescar(false);
    };
    btnReset.addEventListener("click", btnReset._popHandler);
  }

  // Primer render
  refrescar(false);
}


async function iniciarPop() {
  hideErrorPop();
  disableFiltersPop(true);

  try {
    const filas = await traerDatosPop();
    datosCrudos = filas.slice();

    indicadorNombre = (filas[0] && filas[0].indicator && filas[0].indicator.value) || indicadorNombre;

    const latest = construirLatestPorISOPop(filas);

    ultimoAnioGlobal = 0;
    for (const iso in latest) if (latest[iso].year > ultimoAnioGlobal) ultimoAnioGlobal = latest[iso].year;

    const years = Array.from(new Set(
      filas.map(r => Number(r.date)).filter(y => !isNaN(y))
    )).sort((a,b)=>a-b);

    const minYear = years[0] ?? DATE_RANGE_START;
    const maxYear = years[years.length - 1] ?? ultimoAnioGlobal;

    poblarFiltroPaisPop(latest);
    poblarFiltroAnioPop(minYear, maxYear);
    conectarEventosPop(latest);

    setupExportsPop();

    hideErrorPop();
    disableFiltersPop(false);
  } catch (err) {
    console.error(err);
    showErrorPop(err.message || "No pudimos cargar los datos. Intenta más tarde.");
    setTextPop("card1TitlePop", "Error"); setTextPop("card1ValuePop", "—");
    setTextPop("card2TitlePop", "—"); setTextPop("card2ValuePop", "—");
    setTextPop("card3TitlePop", "—"); setTextPop("card3ValuePop", "—");
    setTextPop("card4TitlePop", "—"); setTextPop("card4ValuePop", "—");
    wireRetryPop(iniciarPop);
  }
}

wireRetryPop(iniciarPop);
iniciarPop();
</script>







<script>
(function () {
  // IDs/clases que ya tienes
  var SIDEBAR_ID = 'accordionSidebar';
  var MOBILE_BTN_ID = 'sidebarToggleTop';      // tu botón actual (móvil)
  var DESKTOP_BTN_ID = 'sidebarToggleDesktop'; // el que crearemos por JS
  var DESKTOP_MQ = '(min-width: 768px)';       // breakpoint "md" de Bootstrap

  function toggleSidebar(e) {
    if (e) e.preventDefault();
    document.body.classList.toggle('sidebar-toggled');
    var sidebar = document.getElementById(SIDEBAR_ID);
    if (sidebar) {
      sidebar.classList.toggle('toggled');
      // Si se ocultó, cerramos collapses abiertos dentro del sidebar
      if (sidebar.classList.contains('toggled')) {
        var collapses = sidebar.querySelectorAll('.collapse.show');
        collapses.forEach(function (c) { c.classList.remove('show'); });
      }
    }
  }

  // Restaura el sidebar a su estado "normal" (visible) en escritorio
  function restoreSidebarForDesktop() {
    var sidebar = document.getElementById(SIDEBAR_ID);
    document.body.classList.remove('sidebar-toggled');
    if (sidebar) sidebar.classList.remove('toggled');
  }

  // Debounce para resize
  var resizeTO = null;
  function onResize() {
    clearTimeout(resizeTO);
    resizeTO = setTimeout(function () {
      if (window.matchMedia(DESKTOP_MQ).matches) {
        // Al volver a escritorio, lo mostramos/restauramos
        restoreSidebarForDesktop();
      }
      // En móvil no forzamos nada (deja el estado en el que esté)
    }, 120);
  }

  // 1) Conectar el botón móvil que ya tienes
  var btnMobile = document.getElementById(MOBILE_BTN_ID);
  if (btnMobile) btnMobile.addEventListener('click', toggleSidebar);

  // 2) Crear e insertar el botón de escritorio por JS
  //    Lo colocamos en el Topbar, al lado izquierdo, antes de la lista .navbar-nav.ml-auto
  var topbar = document.querySelector('nav.navbar.topbar, nav.navbar'); // tu <nav> topbar
  if (!topbar) topbar = document.querySelector('.topbar');              // fallback

  if (topbar && !document.getElementById(DESKTOP_BTN_ID)) {
    var deskBtn = document.createElement('button');
    deskBtn.id = DESKTOP_BTN_ID;
    deskBtn.type = 'button';
    // Solo visible en escritorio
    deskBtn.className = 'btn btn-link d-none d-md-inline rounded-circle mr-3';
    deskBtn.setAttribute('aria-label', 'Alternar sidebar en escritorio');
    deskBtn.innerHTML = '<i class="fa fa-bars"></i>';
    deskBtn.addEventListener('click', toggleSidebar);

    // Insertarlo al inicio del navbar (antes del contenido)
    topbar.insertBefore(deskBtn, topbar.firstChild);
  }

  // 3) Restaurar automáticamente al pasar a escritorio
  //    Usamos matchMedia "change" (moderno) y también un listener de resize con debounce.
  var mql = window.matchMedia(DESKTOP_MQ);
  if (mql.addEventListener) {
    mql.addEventListener('change', function (e) {
      if (e.matches) {
        // Ahora estamos en escritorio
        restoreSidebarForDesktop();
      }
    });
  } else if (mql.addListener) {
    // Soporte legacy
    mql.addListener(function (e) {
      if (e.matches) restoreSidebarForDesktop();
    });
  }

  window.addEventListener('resize', onResize);

  // 4) En la primera carga, si ya estamos en escritorio, nos aseguramos de que esté visible
  if (window.matchMedia(DESKTOP_MQ).matches) {
    restoreSidebarForDesktop();
  }
})();
</script>


<script>
document.addEventListener('DOMContentLoaded', function () {
  var SIDEBAR_ID = 'accordionSidebar';
  var btnMob = document.getElementById('sidebarToggleTop');       // móvil (d-md-none)
  var btnDesk = document.getElementById('sidebarToggleDesktop');  // escritorio (d-md-inline)
  var sidebar = document.getElementById(SIDEBAR_ID);
  var mq = window.matchMedia('(min-width: 768px)');

  function toggleSidebar(e) {
    if (e) e.preventDefault();
    document.body.classList.toggle('sidebar-toggled');
    if (sidebar) {
      sidebar.classList.toggle('toggled');
      // Cierra submenús abiertos si se ocultó
      if (sidebar.classList.contains('toggled')) {
        sidebar.querySelectorAll('.collapse.show').forEach(function (c) {
          c.classList.remove('show');
        });
      }
    }
  }

  function restoreForDesktop() {
    // Al volver a escritorio, deja el sidebar visible
    document.body.classList.remove('sidebar-toggled');
    if (sidebar) sidebar.classList.remove('toggled');
  }

  // Conectar ambos botones
  if (btnMob)  btnMob.addEventListener('click', toggleSidebar);
  if (btnDesk) btnDesk.addEventListener('click', toggleSidebar);

  // Restaurar automáticamente cuando vuelvas a escritorio
  if (mq.addEventListener) {
    mq.addEventListener('change', function (e) { if (e.matches) restoreForDesktop(); });
  } else if (mq.addListener) {
    mq.addListener(function (e) { if (e.matches) restoreForDesktop(); });
  }

  // En la primera carga, si ya es escritorio, asegúrate de que esté visible
  if (mq.matches) restoreForDesktop();
});
</script>













</html>