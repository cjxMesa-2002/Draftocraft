<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Sala de Espera - Drafto Craft</title>
  <link rel="icon" type="image/png" href="assets/Imagenes/Logo.png">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link rel="stylesheet" href="../public/css/SalaOnline.css">
</head>
<body class="d-flex justify-content-center align-items-center vh-100">

  <div class="text-center border rounded p-4 shadow bg-light position-relative" style="width: 90%; max-width: 500px;">

    <img src="assets/Imagenes/Logo.png" alt="Logo Drafto Craft" style="max-height: 100px;" class="mb-3">
    <h2 class="mb-2">Sala de Espera Online</h2>

    <!-- Código de la Sala -->    
    <div class="codigo-sala position-relative d-inline-block" id="codigoSala">
      <?= htmlspecialchars($_SESSION["codigoPartida"]) ?>
    </div>

    <?php if (isset($mensaje)): ?>
      <div class="alert alert-warning alert-dismissible fade show" role="alert">
        <?= htmlspecialchars($mensaje) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    <?php endif; ?>

    <!-- Contador de jugadores -->
    <div class="mb-3">
      <span class="badge bg-info text-dark fs-6">
        👥 <span id="contadorJugadores">0</span> / 5 jugadores
      </span>
    </div>

    <!-- Lista de jugadores -->
    <div class="mb-4">
      <h5 class="mb-3">Jugadores conectados:</h5>
      <ul class="list-group" id="listaJugadores">
        <li class="list-group-item text-center text-muted">
          <div class="spinner-border spinner-border-sm me-2" role="status"></div>
          Cargando jugadores...
        </li>
      </ul>
    </div>

    <!-- Indicador de conexión -->
    <div class="mb-3">
      <small>
        <span class="badge bg-success" id="estadoConexion">
          ● Conectado
        </span>
      </small>
    </div>

    <!-- Botones -->
    <div class="d-flex flex-column gap-2">
      <?php if (isset($_SESSION["esCreador"]) && $_SESSION["esCreador"]): ?>
        <button id="btnIniciar" class="btn btn-primary btn-lg" onclick="iniciarPartida()" disabled>
          <span class="spinner-border spinner-border-sm me-2" role="status" id="spinnerIniciar" style="display:none;"></span>
          🎮 Iniciar Partida
        </button>
      <?php else: ?>
        <div class="alert alert-info mb-2">
          <div class="spinner-border spinner-border-sm me-2" role="status"></div>
          Esperando a que el anfitrión inicie la partida...
        </div>
      <?php endif; ?>
      
      <button class="btn btn-danger" onclick="salirSala()">
        🚪 Salir de la Sala
      </button>
    </div>

  </div>

  <script>
    const esCreador = <?= isset($_SESSION["esCreador"]) && $_SESSION["esCreador"] ? 'true' : 'false' ?>;
    const usuarioActual = "<?= htmlspecialchars($_SESSION["usuario"]) ?>";
  </script>
  <script src="js/polling.js"></script>

</body>
</html>