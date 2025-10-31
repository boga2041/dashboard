<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="description" content="">
    <meta name="author" content="">

    <title>The World Bank</title>

    <!-- Custom fonts for this template-->
    <link href="estilos/vendor/fontawesome-free/css/all.min.css" rel="stylesheet" type="text/css">
    <link
        href="https://fonts.googleapis.com/css?family=Nunito:200,200i,300,300i,400,400i,600,600i,700,700i,800,800i,900,900i"
        rel="stylesheet">

    <!-- Custom styles for this template-->


    <link href="estilos/css/sb-admin-2.min.css" rel="stylesheet">
</head>
<!-- Content Row -->
<!-- ===== Estilos extra (Bootstrap 4 compatible) ===== -->
<style>
  :root{
    --primary:#4e73df;
    --success:#1cc88a;
    --info:#36b9cc;
    --warning:#f6c23e;

    --card-bg:#fff;
    --muted:#6c757d;
    --title:#4a4a4a;
    --value:#1f2937;
    --ring:rgba(17,24,39,.08);
  }

  .stat-card{
    position:relative;
    background:var(--card-bg);
    border:1px solid rgba(0,0,0,.06);
    border-left-width:.375rem;      /* acento */
    border-radius:.75rem;            /* esquinas más suaves */
    box-shadow:0 1px 2px rgba(0,0,0,.05);
    transition:box-shadow .2s ease, transform .2s ease;
  }
  .stat-card:hover{
    box-shadow:0 6px 18px var(--ring);
    transform:translateY(-1px);
  }

  .stat-card .card-body{
    padding:1rem 1.125rem;
  }

  .stat-title{
    font-size:.7rem;
    font-weight:700;
    letter-spacing:.06em;
    text-transform:uppercase;
    color:var(--muted);
    margin-bottom:.25rem;
  }
  .stat-value{
    font-size:1.35rem;
    font-weight:700;
    color:var(--value);
    line-height:1.2;
  }

  .stat-icon{
    opacity:.75;
  }

  /* variantes de acento */
  .stat-primary{ border-left-color:var(--primary); }
  .stat-success{ border-left-color:var(--success); }
  .stat-info   { border-left-color:var(--info); }
  .stat-warning{ border-left-color:var(--warning); }

  /* progreso compacto y redondeado */
  .progress.progress-sm{
    height:.5rem;
    border-radius:999px;
    background:rgba(0,0,0,.06);
  }
  .progress-bar{
    border-radius:999px;
  }
  .progress-bar.bg-info{ background:var(--info); }

  /* utilidades pequeñas para alineación */
  .gap-3 > * + *{ margin-left:.75rem; }
  @media (max-width: 575.98px){
    .stat-value{ font-size:1.2rem; }
  }
</style>
<style>
  :root{
    --primary:#4e73df;
    --muted:#6c757d;
    --header:#1f2937;
  }

  /* Card header más limpio */
  .card-header{
    border-bottom: 1px solid rgba(0,0,0,.06);
  }
  .card-header h6{
    letter-spacing:.02em;
  }

  /* Hover sutil en el ícono del menú */
  .card-header .fa-ellipsis-v{ opacity:.7; transition:opacity .2s ease; }
  .card-header .fa-ellipsis-v:hover{ opacity:1; }

  /* Área del gráfico con altura fija responsiva */
  .chart-area, .chart-pie{
    position: relative;
    width: 100%;
  }
  .chart-area{ min-height: 320px; }
  .chart-pie { min-height: 320px; }

  @media (max-width: 575.98px){
    .chart-area{ min-height: 260px; }
    .chart-pie { min-height: 260px; }
  }

  /* Leyenda del pie */
  #pieLegend .legend-item{
    display:inline-flex; align-items:center;
    margin:.25rem .5rem; font-size:.85rem; color:#374151;
  }
  #pieLegend .dot{
    width:.75rem; height:.75rem; border-radius:999px; margin-right:.5rem;
    box-shadow:0 0 0 2px rgba(0,0,0,.06) inset;
  }

  /* Dropdown animado (compatible con animated--fade-in) */
  .dropdown-menu.animated--fade-in{
    animation:fadeIn .15s ease both;
  }
  @keyframes fadeIn{ from{opacity:0; transform:translateY(-2px)} to{opacity:1; transform:none} }
</style>
<style>
  /* ====== Filtros (BS4) ====== */
  .filter-card .card-body{ padding:1rem 1.25rem; }
  .filter-label{
    font-size:.72rem; letter-spacing:.06em; text-transform:uppercase;
    font-weight:700; color:#6c757d; margin-bottom:.35rem;
  }
  .filter-group{
    background:#fff; border:1px solid rgba(0,0,0,.08);
    border-radius:.65rem; padding:.4rem .6rem;
    display:flex; align-items:center; transition:box-shadow .15s ease, border-color .15s ease;
  }
  .filter-group:focus-within{
    border-color:#4e73df; box-shadow:0 0 0 .2rem rgba(78,115,223,.15);
  }
  .filter-icon{
    width:1.15rem; text-align:center; opacity:.6; margin-right:.5rem;
  }
  .filter-select{
    border:0; box-shadow:none!important; background:transparent; width:100%;
    padding-left:0; padding-right:0; height:calc(1.5em + .75rem + 2px);
  }
  .btn-reset{
    height:calc(1.5em + .75rem + 2px); border-radius:.65rem;
  }

  /* Select2 “embebido” */
  .select2-container--default .select2-selection--single{
    border:0; height:auto; background:transparent;
  }
  .select2-container--default .select2-selection--single .select2-selection__rendered{
    line-height:1.5; padding-left:0; color:#495057;
  }
  .select2-container--default .select2-selection--single .select2-selection__arrow{
    height:100%;
  }
  /* Dropdown sombra suave */
  .select2-container .select2-dropdown{
    border:1px solid rgba(0,0,0,.08); box-shadow:0 10px 24px rgba(17,24,39,.08);
  }

  /* Responsive tweaks */
  @media (max-width: 575.98px){
    .filter-card .card-body{ padding: .9rem; }
  }
</style>
