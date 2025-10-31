
// ===================================================================
// Dashboard de población (SP.POP.TOTL) — con paginación completa
// - Descarga TODAS las páginas del Banco Mundial (no solo la 1ª).
// - Llena filtros (País/Año) correctamente (1960…último).
// - Gráficos y cards con mejoras visuales y exportación PNG.
// ===================================================================

const DATE_RANGE_START = 1960;
const DATE_RANGE_END   = 2100; // rango amplio; la API devolverá hasta su último año real
const API_URL_BASE = `https://api.worldbank.org/v2/country/all/indicator/SP.POP.TOTL?format=json&date=${DATE_RANGE_START}:${DATE_RANGE_END}&per_page=1000`;

const fmt = new Intl.NumberFormat();
const charts = { area: null, pie: null };
let datosCrudos = [];
let ultimoAnioGlobal = 0;
let indicadorNombre = "Población, total";

// ===== Paleta y compat =====
const PALETTE = [
  "#4e73df","#1cc88a","#36b9cc","#f6c23e","#e74a3b",
  "#858796","#20c997","#fd7e14","#6f42c1","#2c9faf"
];
const isV3 = () => typeof Chart !== "undefined" && Chart.defaults && Chart.defaults.font;

// Conecta los "Export" de tus dropdowns a PNG
function setupExports(){
  const link1 = document.querySelector("#dropdownMenuLink")?.parentElement?.nextElementSibling?.querySelector(".dropdown-item[href='#']");
  if (link1) link1.onclick = (e)=>{ e.preventDefault(); descargaPNG("myAreaChart","area-chart.png"); };

  const link2 = document.querySelector("#dropdownMenuLink2")?.parentElement?.nextElementSibling?.querySelector(".dropdown-item[href='#']");
  if (link2) link2.onclick = (e)=>{ e.preventDefault(); descargaPNG("myPieChart","pie-chart.png"); };
}
function descargaPNG(canvasId, filename){
  const c = el(canvasId); if (!c) return;
  const a = document.createElement("a");
  a.href = c.toDataURL("image/png"); a.download = filename; a.click();
}

// --------------------- utilidades DOM ---------------------
const el = (id) => document.getElementById(id);
const setText = (id, texto) => { const n = el(id); if (n) n.textContent = texto; };
const setProgress = (id, pct) => {
  const n = el(id); if (!n) return;
  const p = Math.max(0, Math.min(100, Number(pct) || 0));
  n.style.width = p + "%"; n.setAttribute("aria-valuenow", String(p));
};
const disableFilters = (disabled) => {
  const selPais = el("filterCountry");
  const selYear = el("filterYear");
  const btnReset = el("btnReset");
  if (selPais) selPais.disabled = disabled;
  if (selYear) selYear.disabled = disabled;
  if (btnReset) btnReset.disabled = disabled;
  if (window.jQuery && jQuery.fn.select2 && selPais) {
    jQuery(selPais).prop("disabled", disabled).trigger("change.select2");
  }
};

// ------------------ manejo de errores UI ------------------
const showError = (msg) => {
  const box = el("errorAlert");
  const p = el("errorMsg");
  if (p) p.textContent = msg || "Ocurrió un error al obtener los datos.";
  if (box) box.classList.remove("d-none");
  disableFilters(true);
};
const hideError = () => {
  const box = el("errorAlert");
  if (box) box.classList.add("d-none");
  disableFilters(false);
};
const wireRetry = (handler) => {
  const btn = el("btnRetry");
  if (btn) btn.onclick = () => { hideError(); handler(); };
};

// -------------- descarga con PAGINACIÓN --------------
async function traerDatos() {
  // Descarga la primera página para conocer cuántas hay
  const primera = await fetchPagina(1);
  const meta = primera.meta;
  let filas = primera.filas;

  const totalPaginas = Number(meta.pages || 1);
  // Si hay más páginas, las traemos y concatenamos
  const tareas = [];
  for (let p = 2; p <= totalPaginas; p++) {
    tareas.push(fetchPagina(p).then(r => r.filas));
  }
  if (tareas.length) {
    const resto = await Promise.all(tareas);
    for (const arr of resto) filas = filas.concat(arr);
  }
  return filas;
}

// helper: descarga UNA página con timeout y checks
async function fetchPagina(page) {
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
    // Un reintento suave sin signal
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

// ----------------- procesamiento básico -----------------
function construirLatestPorISO(filas) {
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

function seriePorISO(filas, iso3, yearFiltro = null) {
  const arr = [];
  for (let i = 0; i < filas.length; i++) {
    const f = filas[i];
    if (f.countryiso3code === iso3 && f.value != null) {
      const year = Number(f.date);
      // Si hay filtro de año, solo incluir ese año específico
      if (yearFiltro && year !== yearFiltro) continue;
      arr.push({ year, value: Number(f.value) });
    }
  }
  arr.sort((a, b) => a.year - b.year);
  return arr;
}

function calcularTop5yCobertura(latestMap, year) {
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

// ----------------------- gráficos (mejorados) -----------------------
function dibujarArea(serie, etiquetaY, etiquetaSerie, yearFiltro = null) {
  const c = el("myAreaChart"); if (!c) return;
  if (charts.area) charts.area.destroy();

  const ctx = c.getContext("2d");
  const gradient = ctx.createLinearGradient(0, 0, 0, ctx.canvas.height);
  gradient.addColorStop(0, "rgba(78,115,223,0.28)");
  gradient.addColorStop(1, "rgba(78,115,223,0.04)");

  // Si hay filtro de año, mostrar solo ese punto
  const dataLabels = yearFiltro ? [yearFiltro] : serie.map(p => p.year);
  const dataValues = yearFiltro ? 
    [serie.find(p => p.year === yearFiltro)?.value || 0] : 
    serie.map(p => p.value);

  const data = {
    labels: dataLabels,
    datasets: [{
      label: etiquetaSerie.includes("WLD") ? "Mundo (WLD)" : etiquetaSerie,
      data: dataValues,
      fill: !yearFiltro, // Solo rellenar si no es filtro por año
      tension: 0.25,           // v3
      lineTension: 0.25,       // v2
      pointRadius: yearFiltro ? 6 : 2, // Punto más grande si es solo un año
      pointHoverRadius: yearFiltro ? 8 : 4,
      pointHitRadius: 16,
      borderWidth: yearFiltro ? 3 : 2, // Línea más gruesa si es solo un año
      borderColor: PALETTE[0],
      backgroundColor: gradient
    }]
  };

  const optionsV2 = {
    maintainAspectRatio: false,
    scales: {
      xAxes: [{ 
        gridLines: { display: false },
        ticks: {
          autoSkip: !yearFiltro // Mostrar todos los labels si es solo un año
        }
      }],
      yAxes: [{
        gridLines: { color:"rgba(0,0,0,.05)" },
        ticks: { callback: v => fmt.format(v) }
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
          return " " + d.datasets[i.datasetIndex].label + ": " + fmt.format(Math.round(v));
        }
      }
    },
    legend: { display:false }
  };

  const optionsV3 = {
    maintainAspectRatio: false,
    scales: {
      x: { 
        grid: { display:false }, 
        title: { display:true, text:"Año" } 
      },
      y: {
        grid: { color:"rgba(0,0,0,.05)" },
        title: { display:true, text: etiquetaY },
        ticks: { callback: v => fmt.format(v) }
      }
    },
    plugins: {
      legend: { display:false },
      tooltip: {
        backgroundColor: "rgba(17,24,39,.95)",
        displayColors: false,
        callbacks: {
          title: items => "Año: " + items[0].label,
          label: ctx => " " + ctx.dataset.label + ": " + fmt.format(Math.round(ctx.parsed.y))
        }
      }
    }
  };

  charts.area = new Chart(ctx, { type: yearFiltro ? "bar" : "line", data, options: isV3() ? optionsV3 : optionsV2 });

  const areaTitle = el("areaChartTitle");
  if (areaTitle) {
    if (yearFiltro) {
      areaTitle.textContent = etiquetaSerie + " - Año " + yearFiltro;
    } else {
      areaTitle.textContent = etiquetaSerie + " (serie temporal)";
    }
  }
}

function dibujarPie(top5, anio, indicador) {
  const c = el("myPieChart"); if (!c) return;
  if (charts.pie) charts.pie.destroy();

  const labels = top5.map(x => x.country);
  const values = top5.map(x => x.value);
  const colors = labels.map((_, i) => PALETTE[i % PALETTE.length]);
  const total = values.reduce((a,b)=>a+Number(b||0),0);

  const data = { labels, datasets: [{ data: values, backgroundColor: colors, borderColor: "rgba(255,255,255,.9)", borderWidth: 2 }] };

  const optionsV2 = {
    maintainAspectRatio: false,
    legend: { display:false },
    tooltips: {
      backgroundColor: "rgba(17,24,39,.95)",
      displayColors: false,
      xPadding: 10, yPadding: 10,
      callbacks: {
        label: (i, d) => {
          const val = d.datasets[0].data[i.index] || 0;
          const pct = total ? (val * 100 / total) : 0;
          return ` ${d.labels[i.index]}: ${fmt.format(Math.round(val))} (${pct.toFixed(1)}%)`;
        }
      }
    }
  };

  const optionsV3 = {
    maintainAspectRatio: false,
    plugins: {
      legend: { display:false },
      tooltip: {
        backgroundColor: "rgba(17,24,39,.95)",
        displayColors: false,
        callbacks: {
          label: ctx => {
            const val = ctx.parsed || 0;
            const pct = total ? (val * 100 / total) : 0;
            return ` ${ctx.label}: ${fmt.format(Math.round(val))} (${pct.toFixed(1)}%)`;
          }
        }
      }
    }
  };

  charts.pie = new Chart(c.getContext("2d"), { type:"doughnut", data, options: isV3() ? optionsV3 : optionsV2 });

  const pieTitle = el("pieChartTitle");
  if (pieTitle) pieTitle.textContent = "Top 5 países – " + indicador + " (" + anio + ")";

  // Leyenda HTML (si existe el contenedor)
  const legendEl = el("pieLegend");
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

// ----------------------- cards --------------------------
function pintarCards(latestMap, indicador, year, serieSeleccionada, etiquetaSerie, yearFiltro = null) {
  // Si hay filtro de año, usar ese año específico, sino el último de la serie
  const valorMostrar = yearFiltro ? 
    (serieSeleccionada.find(p => p.year === yearFiltro)?.value || null) :
    (serieSeleccionada.length ? serieSeleccionada[serieSeleccionada.length - 1].value : null);
  
  setText("card1Title", indicador);
  setText("card1Value", (valorMostrar != null) ? fmt.format(Math.round(valorMostrar)) : "Sin datos");

  const yearParaMetricas = yearFiltro || year;
  const t = calcularTop5yCobertura(latestMap, yearParaMetricas);
  setText("card2Title", "Países con datos – " + yearParaMetricas);
  setText("card2Value", t.conValor.length + " / " + t.paisesYear.length);

  setText("card3Title", "Cobertura – " + indicador + " (" + yearParaMetricas + ")");
  setText("card3Value", t.cobertura + "%");
  setProgress("card3Bar", t.cobertura);

  setText("card4Title", yearFiltro ? "Año seleccionado" : "Último año – " + indicador);
  setText("card4Value", String(yearParaMetricas));

  const areaTitle = el("areaChartTitle");
  if (areaTitle) {
    if (yearFiltro) {
      areaTitle.textContent = etiquetaSerie + " - Año " + yearFiltro;
    } else {
      areaTitle.textContent = etiquetaSerie + " (serie temporal)";
    }
  }
}

// ----------------------- filtros ------------------------
function poblarFiltroPais(latestMap) {
  const sel = el("filterCountry"); if (!sel) return;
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

function poblarFiltroAnio(minYear, maxYear) {
  const sel = el("filterYear"); if (!sel) return;
  sel.innerHTML = "";

  // Opción "Todos los años"
  const optAll = document.createElement("option");
  optAll.value = "ALL";
  optAll.textContent = "Todos los años";
  sel.appendChild(optAll);

  // Años individuales (desc)
  for (let y = maxYear; y >= minYear; y--) {
    const opt = document.createElement("option");
    opt.value = y; opt.textContent = y;
    sel.appendChild(opt);
  }

  // Por defecto: "Todos los años"
  sel.value = "ALL";
}

function conectarEventos(latestMap) {
  const selPais = el("filterCountry");
  const selYear = el("filterYear");
  const btnReset = el("btnReset");

  const refrescar = () => {
    const isoElegido = selPais ? selPais.value : "WLD";
    const yearSel = selYear ? selYear.value : String(ultimoAnioGlobal);
    const isAllYears = (yearSel === "ALL");
    const yearFiltro = isAllYears ? null : Number(yearSel);

    // Serie del país/agrupado elegido, con filtro de año si aplica
    const serie = seriePorISO(datosCrudos, isoElegido, yearFiltro);

    // Año "efectivo" para métricas por año:
    const yearEfectivo = yearFiltro || ultimoAnioGlobal;

    const etiquetaSerie = (isoElegido === "WLD")
      ? (indicadorNombre + " – WLD")
      : (indicadorNombre + " – " + isoElegido);

    pintarCards(latestMap, indicadorNombre, ultimoAnioGlobal, serie, etiquetaSerie, yearFiltro);
    dibujarArea(serie, indicadorNombre, etiquetaSerie, yearFiltro);

    const res = calcularTop5yCobertura(latestMap, yearEfectivo);
    dibujarPie(res.top5, yearEfectivo, indicadorNombre);

    if (isAllYears) {
      setText("card2Title", "Países con datos – último año");
      setText("card3Title", "Cobertura – " + indicadorNombre + " (último año)");
      const pieTitle = el("pieChartTitle");
      if (pieTitle) pieTitle.textContent = "Top 5 países – " + indicadorNombre + " (último año)";
    } else {
      setText("card2Title", "Países con datos – " + yearFiltro);
      setText("card3Title", "Cobertura – " + indicadorNombre + " (" + yearFiltro + ")");
      const pieTitle = el("pieChartTitle");
      if (pieTitle) pieTitle.textContent = "Top 5 países – " + indicadorNombre + " (" + yearFiltro + ")";
    }
  };

  if (selPais) selPais.addEventListener("change", refrescar);
  if (selYear) selYear.addEventListener("change", refrescar);
  if (btnReset) btnReset.addEventListener("click", () => {
    if (selPais) selPais.value = "WLD";
    if (window.jQuery && jQuery.fn.select2) { jQuery(selPais).val("WLD").trigger("change.select2"); }
    if (selYear) selYear.value = "ALL";
    refrescar();
  });

  refrescar();
}

// ------------------------ iniciar -----------------------
async function iniciar() {
  hideError();
  disableFilters(true);

  try {
    const filas = await traerDatos(); // ← trae TODAS las páginas
    datosCrudos = filas.slice();

    indicadorNombre = (filas[0] && filas[0].indicator && filas[0].indicator.value) || indicadorNombre;

    const latest = construirLatestPorISO(filas);

    // Último año global
    ultimoAnioGlobal = 0;
    for (const iso in latest) if (latest[iso].year > ultimoAnioGlobal) ultimoAnioGlobal = latest[iso].year;

    // Rango de años desde TODO el dataset
    const years = Array.from(new Set(
      filas.map(r => Number(r.date)).filter(y => !isNaN(y))
    )).sort((a,b)=>a-b);

    const minYear = years[0] ?? DATE_RANGE_START;
    const maxYear = years[years.length - 1] ?? ultimoAnioGlobal;

    poblarFiltroPais(latest);
    poblarFiltroAnio(minYear, maxYear);
    conectarEventos(latest);

    // Export PNG desde los menús de cada card (después del primer render)
    setupExports();

    hideError();
    disableFilters(false);

    // Depuración opcional
    // console.log("Años distintos:", years);
  } catch (err) {
    console.error(err);
    showError(err.message || "No pudimos cargar los datos. Intenta más tarde.");
    setText("card1Title", "Error"); setText("card1Value", "—");
    setText("card2Title", "—"); setText("card2Value", "—");
    setText("card3Title", "—"); setText("card3Value", "—");
    setText("card4Title", "—"); setText("card4Value", "—");
    wireRetry(iniciar);
  }
}

wireRetry(iniciar);
iniciar();
