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
                <div class="container-fluid">

                    <!-- Page Heading -->
                    <div class="d-sm-flex align-items-center justify-content-between mb-4">
                        <h1 class="h3 mb-0 text-gray-800">Dashboard</h1>
                        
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


 <div class="card shadow mb-4 filter-card">
  <div class="card-body">
    <div class="row align-items-end">
      <!-- País con búsqueda -->
      <div class="col-md-6 mb-3">
        <label for="filterCountryPop" class="filter-label">País</label>
        <div class="filter-group">
          <span class="filter-icon"><i class="fas fa-flag"></i></span>
          <select id="filterCountryPop" class="form-control filter-select" style="width:100%;">
            <!-- Se llena por JS: WLD + países -->
          </select>
        </div>
        <!-- Hint opcional -->
        <small class="text-muted d-block mt-1">Escribe para buscar un país (WLD = Mundo)</small>
      </div>

      <!-- Año -->
      <div class="col-md-3 mb-3">
        <label for="filterYearPop" class="filter-label">Año</label>
        <div class="filter-group">
          <span class="filter-icon"><i class="fas fa-calendar-alt"></i></span>
          <select id="filterYearPop" class="form-control filter-select">
            <!-- Se llena por JS: últimos años disponibles -->
          </select>
        </div>
      </div>

      <!-- Reset -->
      <div class="col-md-3 mb-3">
        <label class="filter-label d-none d-md-block">&nbsp;</label>
        <button id="btnResetPop" class="btn btn-outline-secondary btn-block btn-reset">
          <i class="fas fa-undo mr-1"></i> Reset filtros
        </button>
      </div>
    </div>
  </div>
</div>




<div class="row">

  <!-- Indicador (nombre oficial de la API) -->
  <div class="col-xl-3 col-md-6 mb-4">
    <div class="card stat-card stat-primary shadow-sm h-100">
      <div class="card-body">
        <div class="d-flex align-items-center justify-content-between">
          <div class="mr-2">
            <div id="card1TitlePop" class="stat-title">—</div>
            <div id="card1ValuePop" class="stat-value">—</div>
          </div>
          <div class="stat-icon">
            <i class="fas fa-globe fa-2x text-muted"></i>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Países con dato -->
  <div class="col-xl-3 col-md-6 mb-4">
    <div class="card stat-card stat-success shadow-sm h-100">
      <div class="card-body">
        <div class="d-flex align-items-center justify-content-between">
          <div class="mr-2">
            <div id="card2TitlePop" class="stat-title">—</div>
            <div id="card2ValuePop" class="stat-value">—</div>
          </div>
          <div class="stat-icon">
            <i class="fas fa-flag fa-2x text-muted"></i>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Cobertura del indicador (%) -->
  <div class="col-xl-3 col-md-6 mb-4">
    <div class="card stat-card stat-info shadow-sm h-100">
      <div class="card-body">
        <div class="d-flex align-items-center justify-content-between">
          <div class="mr-2 w-100">
            <div id="card3TitlePop" class="stat-title">—</div>

            <div class="d-flex align-items-center">
              <div class="mr-3">
                <div id="card3ValuePop" class="stat-value">—</div>
              </div>
              <div class="flex-fill w-100">
                <div class="progress progress-sm">
                  <div id="card3Bar" class="progress-bar bg-info" role="progressbar"
                       style="width:0%" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100">
                  </div>
                </div>
              </div>
            </div>

          </div>
          <div class="stat-icon ml-3">
            <i class="fas fa-clipboard-list fa-2x text-muted"></i>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Último año disponible -->
  <div class="col-xl-3 col-md-6 mb-4">
    <div class="card stat-card stat-warning shadow-sm h-100">
      <div class="card-body">
        <div class="d-flex align-items-center justify-content-between">
          <div class="mr-2">
            <div id="card4TitlePop" class="stat-title">—</div>
            <div id="card4ValuePop" class="stat-value">—</div>
          </div>
          <div class="stat-icon">
            <i class="fas fa-calendar fa-2x text-muted"></i>
          </div>
        </div>
      </div>
    </div>
  </div>

</div>

<!-- Content Row -->
<div class="row">

  <!-- Área: título con nombre del indicador + etiqueta WLD desde API -->
  <div class="col-xl-8 col-lg-7">
    <div class="card shadow mb-4">
      <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
        <!-- e.g. "Population, total – WLD (time series)" -->
        <h6 id="areaChartTitle" class="m-0 font-weight-bold text-primary">—</h6>
        <div class="dropdown no-arrow">
          <a class="dropdown-toggle" href="#" role="button" id="dropdownMenuLink"
             data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
            <i class="fas fa-ellipsis-v fa-sm fa-fw text-gray-400"></i>
          </a>
          <div class="dropdown-menu dropdown-menu-right shadow animated--fade-in"
               aria-labelledby="dropdownMenuLink">
            <div class="dropdown-header">Options</div>
            <a class="dropdown-item" href="#">Export</a>
          </div>
        </div>
      </div>
      <div class="card-body">
        <div class="chart-area">
          <canvas id="myAreaChartPop"></canvas>
        </div>
      </div>
    </div>
  </div>

  <!-- Pie: título con “Top 5” + año y nombres de países desde la API -->
  <div class="col-xl-4 col-lg-5">
    <div class="card shadow mb-4">
      <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
        <!-- e.g. "Top 5 countries – Population, total (2022)" -->
        <h6 id="pieChartTitle" class="m-0 font-weight-bold text-primary">—</h6>
        <div class="dropdown no-arrow">
          <a class="dropdown-toggle" href="#" role="button" id="dropdownMenuLink2Pop"
             data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
            <i class="fas fa-ellipsis-v fa-sm fa-fw text-gray-400"></i>
          </a>
          <div class="dropdown-menu dropdown-menu-right shadow animated--fade-in"
               aria-labelledby="dropdownMenuLink2Pop">
            <div class="dropdown-header">Options</div>
            <a class="dropdown-item" href="#">Export</a>
          </div>
        </div>
      </div>
      <div class="card-body">
        <div class="chart-pie pt-4 pb-2">
          <canvas id="myPieChartPop"></canvas>
        </div>
        <!-- Leyenda generada con nombres reales de países -->
        <div id="pieLegend" class="mt-4 text-center small"></div>
      </div>
    </div>
  </div>

</div>

                    <!-- Content Row -->
            

                </div>
                <!-- /.container-fluid -->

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

    <!-- Logout Modal-->
    <div class="modal fade" id="logoutModal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel"
        aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="exampleModalLabel">Ready to Leave?</h5>
                    <button class="close" type="button" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">×</span>
                    </button>
                </div>
                <div class="modal-body">Select "Logout" below if you are ready to end your current session.</div>
                <div class="modal-footer">
                    <button class="btn btn-secondary" type="button" data-dismiss="modal">Cancel</button>
                    <a class="btn btn-primary" href="login.html">Logout</a>
                </div>
            </div>
        </div>
    </div>

    <?php include 'estilos/script.php'; ?>

</body>
</html>