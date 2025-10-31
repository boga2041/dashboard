<script>
// ================== Mejora de rendimiento (menos datos) ==================
// Estrategia: traer todo pero **cargar a la tabla solo el último año disponible**
// y solo países (excluye agregados del BM). Además, activamos opciones de
// DataTables que aceleran el render: deferRender, processing, responsive.

// Variable global para la DataTable
let dataTable;

// Función para inicializar DataTable (con mejoras de perf)
function initializeDataTable() {
    dataTable = $('#dataTable').DataTable({
        language: {
            url: "//cdn.datatables.net/plug-ins/1.13.6/i18n/es-ES.json"
        },
        pageLength: 10,
        lengthMenu: [10, 25, 50, 100],
        order: [[0, 'asc']],
        deferRender: true,     // renderiza bajo demanda
        processing: true,      // muestra indicador de procesamiento
        responsive: true,      // hace la tabla responsive
        columns: [
            { data: "country" },
            { data: "countryCode" },
            { data: "year" },
            { 
                data: "value",
                render: function(data, type) {
                    return type === 'display' ? formatNumber(data) : data;
                }
            },
            { data: "indicator" }
        ]
    });
}

// Función para cargar datos en la DataTable
function loadDataToTable(apiData) {
    if (dataTable) dataTable.destroy();

    // Solo tomamos el último año disponible y excluimos agregados
    const tableData = processDataForTableLatestOnly(apiData);

    initializeDataTable();
    dataTable.clear().rows.add(tableData).draw();

    updateFilters(tableData);
}

// Procesa: último año global y solo países (sin agregados)
function processDataForTableLatestOnly(apiData) {
    const rows = (apiData && apiData[1]) ? apiData[1] : [];
    if (!rows.length) return [];

    // Descubrir el último año disponible en el dataset
    let maxYear = 0;
    for (let i = 0; i < rows.length; i++) {
        const y = Number(rows[i].date);
        if (!isNaN(y) && y > maxYear) maxYear = y;
    }

    // Filtrar: solo ese año y sin agregados (region.id === "NA" son agregados del BM)
    const filtered = rows.filter(item => {
        const isLatest = Number(item.date) === maxYear;
        const isAggregate = item?.country?.region?.id === "NA";
        return isLatest && !isAggregate;
    });

    // Mapear a la estructura de la tabla
    return filtered.map(item => ({
        country: item.country?.value || 'N/A',
        countryCode: item.countryiso3code || 'N/A',
        year: item.date || 'N/A',
        value: item.value ?? 0,
        indicator: item.indicator?.value || 'N/A'
    }));
}

// Función para actualizar filtros basados en los datos
function updateFilters(tableData) {
    $('#filterCountry').empty();
    $('#filterYear').empty();

    const countries = [...new Set(tableData.map(i => i.country))].sort();
    const years = [...new Set(tableData.map(i => i.year))].sort((a, b) => b - a);

    $('#filterCountry').append('<option value="">Todos los países</option>');
    $('#filterYear').append('<option value="">Todos los años</option>');

    countries.forEach(country => {
        $('#filterCountry').append(`<option value="${country}">${country}</option>`);
    });
    years.forEach(year => {
        $('#filterYear').append(`<option value="${year}">${year}</option>`);
    });

    setupFilterEvents();
}

// Función para configurar eventos de filtrado
function setupFilterEvents() {
    $('#filterCountry, #filterYear').off('change').on('change', applyFilters);
    $('#btnReset').off('click').on('click', function() {
        $('#filterCountry').val('');
        $('#filterYear').val('');
        applyFilters();
    });
}

// Función para aplicar filtros
function applyFilters() {
    const countryFilter = $('#filterCountry').val();
    const yearFilter = $('#filterYear').val();

    dataTable.columns().search('');

    if (countryFilter) {
        dataTable.column(0).search(countryFilter, true, false);
    }
    if (yearFilter) {
        dataTable.column(2).search(yearFilter, true, false);
    }
    dataTable.draw();
}

// Función auxiliar para formatear números
function formatNumber(num) {
    if (num === null || num === undefined) return 'N/A';
    return new Intl.NumberFormat('es-ES').format(num);
}

// ===== API: Banco Mundial (SP.POP.TOTL) =====
const WB_API_URL = "https://api.worldbank.org/v2/country/all/indicator/SP.POP.TOTL?format=json&per_page=20000";

// Cargar datos desde la API y llenar la DataTable
async function loadDataFromAPI() {
    try {
        const res = await fetch(WB_API_URL);
        if (!res.ok) throw new Error("HTTP " + res.status);
        const json = await res.json();
        if (!json || !json[1] || !json[1].length) throw new Error("La API devolvió una lista vacía.");
        loadDataToTable(json);
    } catch (err) {
        console.error(err);
        alert("No se pudieron cargar los datos del Banco Mundial. Inténtalo de nuevo.\n\n" + (err.message || err));
    }
}

// Inicializar DataTable cuando el documento esté listo + cargar API
$(document).ready(function() {
    initializeDataTable();
    loadDataFromAPI();

    // (Opcional) botón de reintento si lo tienes en tu HTML
    $('#btnRetry').on('click', function() {
        loadDataFromAPI();
    });
});
</script>