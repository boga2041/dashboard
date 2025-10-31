
// ======= all-years-serverside.js (paginación real + filtros país/año) =======
const WB_INDICATOR_ID = "SP.POP.TOTL";
const WB_BASE_COUNTRY_ALL = `https://api.worldbank.org/v2/country/all/indicator/${WB_INDICATOR_ID}`;
const WB_COUNTRY_LIST = "https://api.worldbank.org/v2/country?format=json&per_page=400"; // para llenar combo
const MAX_PER_PAGE = 1000;

// Mapea fila -> columnas DataTable
function mapRowAll(r){
  return {
    country: r?.country?.value || 'N/A',
    countryCode: r?.countryiso3code || 'N/A',
    year: r?.date || 'N/A',
    value: r?.value ?? 0,
    indicator: r?.indicator?.value || 'N/A'
  };
}

// Construye URL del World Bank según filtros y página
function buildWBUrl({ page, perPage, iso3, year }) {
  // Si hay país, cambiamos el path a /country/{ISO3}/indicator/...
  const base = iso3
    ? `https://api.worldbank.org/v2/country/${encodeURIComponent(iso3)}/indicator/${WB_INDICATOR_ID}`
    : WB_BASE_COUNTRY_ALL;

  const params = new URLSearchParams({
    format: "json",
    per_page: String(Math.min(perPage, MAX_PER_PAGE)),
    page: String(page)
  });

  // Si hay año, usamos un rango exacto YYYY:YYYY
  if (year) params.set("date", `${year}:${year}`);

  return `${base}?${params.toString()}`;
}

// fetch robusto: valida content-type y da mensaje claro si no es JSON
async function fetchWBPage(opts){
  const url = buildWBUrl(opts);
  const res = await fetch(url, { headers: { "Accept": "application/json" } });

  if (!res.ok) {
    const txt = await res.text().catch(() => "");
    throw new Error(`HTTP ${res.status} — ${txt.slice(0,120)}`);
  }
  const ctype = res.headers.get("content-type") || "";
  if (!ctype.includes("application/json")) {
    const txt = await res.text().catch(() => "");
    throw new Error(`Respuesta no JSON (${ctype}). Inicio: ${txt.slice(0,120)}`);
  }
  return res.json();
}

// ====== Poblar combos de País/Año para la tabla derecha ======
async function populateCountryAll() {
  try {
    const res = await fetch(WB_COUNTRY_LIST, { headers: { "Accept": "application/json" }});
    const json = await res.json();
    const rows = Array.isArray(json?.[1]) ? json[1] : [];
    // Excluir agregados (los que tienen region.id === "NA")
    const countries = rows
      .filter(c => c?.region?.id !== "NA")
      .map(c => ({ iso3: c.id, name: c.name }))
      .sort((a,b) => a.name.localeCompare(b.name));

    const sel = document.getElementById("filterCountryAll");
    if (!sel) return;
    // Mantén la opción "Todos"
    countries.forEach(c => {
      const opt = document.createElement("option");
      opt.value = c.iso3; opt.textContent = `${c.iso3} — ${c.name}`;
      sel.appendChild(opt);
    });
  } catch (err) {
    console.warn("No se pudieron cargar países para la tabla 'Todos':", err);
  }
}

function populateYearAll(minY = 1960, maxY = new Date().getFullYear()) {
  const sel = document.getElementById("filterYearAll");
  if (!sel) return;
  // Mantén "Todos"
  for (let y = maxY; y >= minY; y--) {
    const opt = document.createElement("option");
    opt.value = y; opt.textContent = y;
    sel.appendChild(opt);
  }
}

// Intenta deducir rango de años con la primera página (si se desea)
function inferYearsFromRows(rows){
  let minY = Infinity, maxY = -Infinity;
  for (const r of rows) {
    const y = Number(r?.date);
    if (!isNaN(y)) {
      if (y < minY) minY = y;
      if (y > maxY) maxY = y;
    }
  }
  if (minY === Infinity || maxY === -Infinity) return null;
  return { minY, maxY };
}

// ====== DataTable (serverSide) para TODOS los años ======
let dtAll;

function initDTAll(){
  if ($.fn.DataTable.isDataTable('#dataTableAll')){
    $('#dataTableAll').DataTable().destroy();
    $('#dataTableAll').empty().append(
      `<thead><tr>
        <th>País</th><th>Código</th><th>Año</th><th>Valor</th><th>Indicador</th>
      </tr></thead><tbody></tbody>`
    );
  }

  dtAll = $('#dataTableAll').DataTable({
    language: { url: "//cdn.datatables.net/plug-ins/1.13.6/i18n/es-ES.json" },
    processing: true,
    serverSide: true,
    searching: false,
    ordering: false,
    lengthMenu: [10, 25, 50, 100, 250, 500, 1000],
    pageLength: 10,
    responsive: true,
    deferRender: true,
    columns: [
      { data: "country" },
      { data: "countryCode" },
      { data: "year" },
      { data: "value",
        render: (d, t) => (t === "display" ? (d == null ? "N/A" : new Intl.NumberFormat("es-ES").format(d)) : d)
      },
      { data: "indicator" }
    ],
    ajax: async function (data, callback) {
      try {
        // Lee filtros actuales (derecha)
        const iso3 = document.getElementById("filterCountryAll")?.value || "";
        const year = document.getElementById("filterYearAll")?.value || "";

        const perPage = data.length || 25;
        const start = data.start || 0;
        const page  = Math.floor(start / perPage) + 1;

        const json = await fetchWBPage({ page, perPage, iso3, year });

        const meta = json?.[0] || {};
        const rows = Array.isArray(json?.[1]) ? json[1] : [];
        const total = Number(meta.total || 0);
        const mapped = rows.map(mapRowAll);

        // Primer pase: si el combo de años aún no se llenó, intenta inferir rango
        const yearSel = document.getElementById("filterYearAll");
        if (yearSel && yearSel.options.length <= 1) {
          const inferred = inferYearsFromRows(rows);
          if (inferred) populateYearAll(inferred.minY, inferred.maxY);
          else populateYearAll(1960, new Date().getFullYear());
        }

        callback({
          draw: data.draw,
          recordsTotal: total,
          recordsFiltered: total,
          data: mapped
        });
      } catch (err) {
        console.error("Error server-side:", err);
        alert("No se pudo obtener la página desde el Banco Mundial:\n" + (err.message || err));
        callback({
          draw: data.draw,
          recordsTotal: 0,
          recordsFiltered: 0,
          data: []
        });
      }
    }
  });
}

// ====== Eventos de filtros (derecha) ======
function wireAllFilters(){
  $("#filterCountryAll, #filterYearAll").off("change").on("change", function(){
    // reinicia a la primera página y recarga con los filtros
    $('#dataTableAll').DataTable().page(0).draw(false);
  });

  $("#btnResetAll").off("click").on("click", function(){
    $("#filterCountryAll").val("");
    $("#filterYearAll").val("");
    $('#dataTableAll').DataTable().page(0).draw(false);
  });
}

// ====== Inicio ======
$(document).ready(async () => {
  // Rellenar combos (país desde endpoint; año se intentará inferir en el primer ajax)
  await populateCountryAll().catch(()=>{ /* si falla, el select se queda en "Todos" */ });
  // Si prefieres prellenar años sin inferir:
  // populateYearAll(1960, new Date().getFullYear());

  initDTAll();
  wireAllFilters();
});

