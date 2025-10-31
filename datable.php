<?php include 'estilos/head.php'; ?>

<body id="page-top">
    <!-- Page Wrapper -->
    <div id="wrapper">
     
        <?php include 'estilos/sidebar.php'; ?>

        <!-- Content Wrapper -->
         <div id="content-wrapper" class="d-flex flex-column">

            <!-- Main Content -->
            <div id="content">

                <!-- Topbar -->
        <?php include 'estilos/nav.php'; ?>
                <!-- End of Topbar -->

                <!-- Begin Page Content -->
                <div class="container-fluid pb-5">


                    <!-- Page Heading -->
                    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Datatable</h1>
    
    </div>

                    <!-- Avisos de error -->
<div id="errorAlert" class="alert alert-danger d-none" role="alert">
  <div class="d-flex justify-content-between align-items-start">
    <div>
      <strong>No pudimos cargar los datos.</strong>
      <div id="errorMsg" class="small mt-1">
        Verifica tu conexión e intenta de nuevo.
      </div>
    </div>
    <div class="ml-3">
      <button id="btnRetry" type="button" class="btn btn-sm btn-light">
        Reintentar
      </button>
    </div>
  </div>
</div>

<!-- Content Row -->
<!-- Filtros existentes arriba (País, Año, Reset, y el nuevo Cantidad Top N) -->
<!-- Agrega el filtro Top N si aún no lo tienes -->
<!-- Filtros -->

 <div class="row">
  <!-- COLUMNA IZQUIERDA: Último año + filtros + TopN + DataTable -->
  <div class="col-12 col-lg-6">
    <!-- Filtros (Último año) -->
    <div class="card shadow mb-3">
      <div class="card-header py-2">
        <h6 class="m-0 font-weight-bold text-primary">Filtros — Último año</h6>
      </div>
      <div class="card-body">
        <div class="row align-items-end">
          <div class="col-md-6 mb-3">
            <label for="filterCountry-2" class="small text-uppercase font-weight-bold text-secondary">País</label>
            <select id="filterCountry-2" class="form-control" style="width:100%"></select>
          </div>
          <div class="col-md-3 mb-3">
            <label for="filterYear" class="small text-uppercase font-weight-bold text-secondary">Año</label>
            <select id="filterYear" class="form-control"></select>
          </div>
          <div class="col-md-3 mb-3">
            <button id="btnReset" class="btn btn-outline-secondary btn-block">Reset filtros</button>
          </div>
          <div class="col-md-6 mb-0">
            <label for="filterCount" class="small text-uppercase font-weight-bold text-secondary">Cantidad (Top N)</label>
            <select id="filterCount" class="form-control">
              <option value="">Todos</option>
              <option value="10">Top 10</option>
              <option value="25">Top 25</option>
              <option value="50">Top 50</option>
              <option value="100">Top 100</option>
            </select>
          </div>
        </div>
      </div>
    </div>

    <!-- DataTable (Último año) -->
    <div class="card shadow mb-4 ">
      <div class="card-header py-2">
        <h6 class="m-0 font-weight-bold text-primary">Datos — Último año</h6>
      </div>
      <div class="card-body">
        <div class="table-responsive">
          <table id="dataTableLatest" class="table table-bordered w-100" cellspacing="0">
            <thead>
              <tr>
                <th>País</th>
                <th>Código</th>
                <th>Año</th>
                <th>Valor</th>
                <th>Indicador</th>
              </tr>
            </thead>
            <tbody><!-- JS --></tbody>
          </table>
        </div>
      </div>
    </div>
  </div>

  <!-- COLUMNA DERECHA: Todos los años (server-side) + filtros + DataTable -->
  <div class="col-12 col-lg-6">
    <!-- Filtros (Todos los años) -->
    <div class="card shadow mb-3">
      <div class="card-header py-2">
        <h6 class="m-0 font-weight-bold text-primary">Filtros — Todos los años (paginado)</h6>
      </div>
      <div class="card-body">
        <div class="row align-items-end">
          <div class="col-md-6 mb-3">
            <label for="filterCountryAll" class="small text-uppercase font-weight-bold text-secondary">País</label>
            <select id="filterCountryAll" class="form-control">
              <option value="">Todos</option>
              <!-- Se llena por JS -->
            </select>
          </div>
          <div class="col-md-3 mb-3">
            <label for="filterYearAll" class="small text-uppercase font-weight-bold text-secondary">Año</label>
            <select id="filterYearAll" class="form-control">
              <option value="">Todos</option>
              <!-- Se llena por JS -->
            </select>
          </div>
          <div class="col-md-3 mb-3">
            <button id="btnResetAll" class="btn btn-outline-secondary btn-block">Reset (Todos)</button>
          </div>
        </div>
      </div>
    </div>

    <!-- DataTable (Todos los años, paginado real) -->
    <div class="card shadow mb-4 ">
      <div class="card-header py-2 d-flex justify-content-between">
        <h6 class="m-0 font-weight-bold text-primary">Datos — Todos los años (~17k, server-side)</h6>
        <small class="text-muted d-none d-md-inline">Paginación por API</small>
      </div>
      <div class="card-body">
        <div class="table-responsive">
          <table id="dataTableAll" class="table table-bordered w-100" cellspacing="0">
            <thead>
              <tr>
                <th>País</th>
                <th>Código</th>
                <th>Año</th>
                <th>Valor</th>
                <th>Indicador</th>
              </tr>
            </thead>
            <tbody><!-- JS --></tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>


            <!-- End of Main Content -->

            <!-- Footer -->
            <footer class="sticky-footer bg-white">
                <div class="container my-auto">
                    <div class="copyright text-center my-auto">
                        <span>Copyright &copy; Your Lariza Pelayo 2021</span>
                    </div>
                </div>
            </footer>
            <!-- End of Footer -->

        </div>
        <!-- End of Content Wrapper -->

    </div>
    <!-- End of Page Wrapper -->

    <!-- Scroll to Top Button-->
    <a class="scroll-to-top rounded" href="#page-top">
        <i class="fas fa-angle-up"></i>
    </a>



    <?php include 'estilos/script.php'; ?>

</body>
</html>