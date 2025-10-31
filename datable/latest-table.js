
// =================== latest-table.js ===================
const WB_API_URL = "https://api.worldbank.org/v2/country/all/indicator/SP.POP.TOTL?format=json&per_page=20000";

let dtLatest;            // DataTable izquierda
let latestBaseData = []; // dataset base (último año, sin agregados)

const fmtES = new Intl.NumberFormat('es-ES');
const nfmt = (n) => (n == null ? 'N/A' : fmtES.format(n));

function mapRow(r){
  return {
    country: r?.country?.value || 'N/A',
    countryCode: r?.countryiso3code || 'N/A',
    year: r?.date || 'N/A',
    value: r?.value ?? 0,
    indicator: r?.indicator?.value || 'N/A'
  };
}

// Construye dataset del último año y excluye agregados
function toLatestYearDataset(json){
  const rows = Array.isArray(json?.[1]) ? json[1] : [];
  if (!rows.length) return [];
  let maxYear = 0;
  for (const r of rows){
    const y = Number(r.date);
    if (!isNaN(y) && y > maxYear) maxYear = y;
  }
  return rows
    .filter(r => Number(r.date) === maxYear && r?.country?.region?.id !== "NA")
    .map(mapRow);
}

function initDTLatest(){
  if ($.fn.DataTable.isDataTable('#dataTableLatest')){
    $('#dataTableLatest').DataTable().destroy();
    $('#dataTableLatest').empty().append(
      `<thead><tr>
        <th>País</th><th>Código</th><th>Año</th><th>Valor</th><th>Indicador</th>
      </tr></thead><tbody></tbody>`
    );
  }
  dtLatest = $('#dataTableLatest').DataTable({
    language: { url: "//cdn.datatables.net/plug-ins/1.13.6/i18n/es-ES.json" },
    pageLength: 10,
    lengthMenu: [10, 25, 50, 100],
    order: [[2, 'desc'], [0, 'asc']],
    deferRender: true,
    processing: true,
    responsive: true,
    columns: [
      { data: "country" },
      { data: "countryCode" },
      { data: "year" },
      { data: "value", render: (d,t)=> t==='display' ? nfmt(d) : d },
      { data: "indicator" }
    ]
  });
}

// Llena selects de País/Año desde el dataset base
function populateSelects(data){
  const $c = $('#filterCountry'), $y = $('#filterYear');
  $c.empty(); $y.empty();
  const countries = [...new Set(data.map(i => i.country))].sort();
  const years = [...new Set(data.map(i => i.year))].sort((a,b)=>b-a);
  $c.append('<option value="">Todos los países</option>');
  $y.append('<option value="">Todos los años</option>');
  countries.forEach(v => $c.append(`<option value="${v}">${v}</option>`));
  years.forEach(v => $y.append(`<option value="${v}">${v}</option>`));
}

// Aplica filtros País/Año + Top N y recarga
function applyLatestFilters(){
  const cFilter = $('#filterCountry').val();
  const yFilter = $('#filterYear').val();
  const topN = Number($('#filterCount').val()) || null;

  let filtered = latestBaseData.filter(r => {
    const okC = cFilter ? r.country === cFilter : true;
    const okY = yFilter ? String(r.year) === String(yFilter) : true;
    return okC && okY;
  });

  filtered.sort((a,b) => (b.value ?? 0) - (a.value ?? 0));
  if (topN) filtered = filtered.slice(0, topN);

  dtLatest.clear().rows.add(filtered).draw();
}

async function loadLatest(){
  const res = await fetch(WB_API_URL);
  if (!res.ok) throw new Error(`HTTP ${res.status}`);
  const json = await res.json();
  latestBaseData = toLatestYearDataset(json);
  initDTLatest();
  populateSelects(latestBaseData);
  applyLatestFilters();
}

function wireLatestEvents(){
  $('#filterCountry, #filterYear, #filterCount').off('change').on('change', applyLatestFilters);
  $('#btnReset').off('click').on('click', () => {
    $('#filterCountry').val('');
    $('#filterYear').val('');
    $('#filterCount').val('');
    applyLatestFilters();
  });
}

$(document).ready(() => {
  loadLatest().catch(err => alert("Error cargando último año: " + (err.message || err)));
  wireLatestEvents();
});
