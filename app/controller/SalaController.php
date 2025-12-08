<?php

class SalaController {
  private $partidaDAO;

  public function __construct() {
    require_once __DIR__ . '/../model/PartidaOnlineDAO.php';
    $this->partidaDAO = new PartidaOnlineDAO();
  }

  private function generarCodigo(): string {
    $caracteres = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';       
    $codigo = '';
    for ($i = 0; $i < 6; $i++) {
        $codigo .= $caracteres[random_int(0, strlen($caracteres) - 1)];
    }    
    return $codigo;
  }

  /**
   * Inicializa el pool de 60 figuras (10 de cada tipo)
   */
  private function inicializarPoolFiguras(): array {
    $tiposFiguras = ['piglin', 'enderman', 'magma', 'creeper', 'bruja', 'zombie'];
    $pool = [];
    
    foreach ($tiposFiguras as $tipo) {
      for ($i = 0; $i < 10; $i++) {
        $pool[] = $tipo;
      }
    }
    
    // Mezclar el pool
    shuffle($pool);
    
    return $pool;
  }

  /**
   * Reparte 6 figuras aleatorias a cada jugador
   */
  private function repartirFiguras(array $jugadores, array $pool): array {
    $manos = [];
    
    foreach ($jugadores as $jugador) {
      $mano = [];
      
      for ($i = 0; $i < 6; $i++) {
        if (count($pool) > 0) {
          $mano[] = array_pop($pool);
        }
      }
      
      $manos[$jugador['apodo']] = $mano;
    }
    $_SESSION["figRestantes"] = $pool;
    return $manos;
  }

  public function crearSala() {
    header('Content-Type: application/json');
        
    if (!isset($_SESSION["usuario"])) {
      header("Location: index.php?ruta=login");
      exit();
    }

    $partidaActiva = $this->partidaDAO->obtenerPartidaActiva($_SESSION["usuario"]);
    if ($partidaActiva) {
      echo json_encode([
      'success' => true,
      'codigo' => $partidaActiva['codigo'],
      'partidaId' => $partidaActiva['id']
    ]);
    exit;
    }
        
    $codigo = $this->generarCodigo();
    $partidaId = $this->partidaDAO->crearPartida($_SESSION["usuario"],$codigo);
        
    if ($partidaId) {
      $_SESSION["idPartidaOnline"] = $partidaId;
      $_SESSION["codigoPartida"] = $codigo;
      $_SESSION["esCreador"] = true;
            
      echo json_encode([
        'success' => true,
        'codigo' => $codigo,
        'partidaId' => $partidaId
      ]);
    } else {
      echo json_encode([
        'success' => false,
        'error' => 'Error al crear la partida'
      ]);
    }
    exit;
  }

  public function unirseASala() {
    header('Content-Type: application/json');
        
    if (!isset($_SESSION["usuario"])) {
      header("Location: index.php?ruta=login");
      exit();
    }

    $data = json_decode(file_get_contents('php://input'), true);
    $codigo = strtoupper(trim($data['codigo'] ?? ''));
        
    if (strlen($codigo) !== 6) {
      echo json_encode([
        'success' => false,
        'error' => 'El código debe tener 6 caracteres'
      ]);
      exit;
    }

    $partidaId = $this->partidaDAO->obtenerIdPartida($codigo);
        
    if ($partidaId === null) {
      echo json_encode([
        'success' => false,
        'error' => 'No se encontró una partida con ese código o ya comenzó'
      ]);
      exit;
    }

    if ($this->partidaDAO->agregarJugador($partidaId, $_SESSION["usuario"])) {
      $_SESSION["idPartidaOnline"] = $partidaId;
      $_SESSION["codigoPartida"] = $codigo;
            
      echo json_encode([
        'success' => true,
        'codigo' => $codigo,
        'partidaId' => $partidaId
      ]);
    } else {
      echo json_encode([
        'success' => false,
        'error' => 'No se pudo unir a la partida. Puede estar llena'
      ]);
    }
    exit;
  }

  public function salaEspera() {
    if (!isset($_SESSION["usuario"]) || !isset($_SESSION["idPartidaOnline"])) {
      header("Location: index.php?ruta=perfil");
      exit;
    }

    require_once __DIR__ . '/../view/SalaEsperaOnline.php';
  }

  public function obtenerJugadores() {
    header('Content-Type: application/json');
        
    if (!isset($_SESSION["idPartidaOnline"])) {
      header("Location: index.php?ruta=perfil");
      exit;
    }

    $jugadores = $this->partidaDAO->obtenerJugadores($_SESSION["idPartidaOnline"]);
    $partida = $this->partidaDAO->obtenerPartida($_SESSION["idPartidaOnline"]);
        
    echo json_encode([
      'jugadores' => $jugadores,
      'estado' => $partida['estado'] ?? 'espera',
      'creador' => $partida['creador'] ?? ''
    ]);
    exit;
  }

  public function eliminarJugador() {
    if (!isset($_SESSION["usuario"]) || !isset($_SESSION["idPartidaOnline"])) {
      header("Location: index.php?ruta=perfil");
      exit;
    }

    $apodo = $_GET["jugador"] ?? "";        
    $partida = $this->partidaDAO->obtenerPartida($_SESSION["idPartidaOnline"]);
        
    // Solo el creador puede eliminar
    if ($partida['creador'] === $_SESSION["usuario"] || $apodo === $_SESSION["usuario"]) {
      $this->partidaDAO->eliminarJugador($_SESSION["idPartidaOnline"], $apodo);
            
      if ($apodo === $_SESSION["usuario"]) {
        unset($_SESSION["idPartidaOnline"]);
        unset($_SESSION["codigoPartida"]);
        unset($_SESSION["esCreador"]);
        header("Location: index.php?ruta=perfil");
        exit;
      }
    }

    header("Location: index.php?ruta=salaEsperaOnline");
    exit;
  }

  public function iniciarPartida() {
    if (!isset($_SESSION["usuario"]) || !isset($_SESSION["idPartidaOnline"])) {
      header("Location: index.php?ruta=perfil");
      exit;
    }

    $partida = $this->partidaDAO->obtenerPartida($_SESSION["idPartidaOnline"]);
        
    if ($partida['creador'] === $_SESSION["usuario"]) {
      $cantidadJugadores = $this->partidaDAO->contarJugadores($_SESSION["idPartidaOnline"]);
            
      if ($cantidadJugadores >= 2) {
        error_log("🎮 === INICIANDO PARTIDA ===");
        
        $this->partidaDAO->cambiarEstado($_SESSION["idPartidaOnline"], 'jugando');
        $_SESSION["idPartida"] = $_SESSION["idPartidaOnline"];
        
        $jugadores = $this->partidaDAO->obtenerJugadores($_SESSION["idPartidaOnline"]);
        $_SESSION["jugadores"] = array_column($jugadores, 'apodo');
        
        // 🎲 CREAR POOL Y GUARDAR EN BD
        $poolCompleto = $this->inicializarPoolFiguras(); // 60 figuras
        
        require_once __DIR__ . '/../model/PoolFigurasDAO.php';
        $poolDAO = new PoolFigurasDAO();
        $poolDAO->limpiarPool($_SESSION["idPartidaOnline"]);
        $poolDAO->guardarPool($_SESSION["idPartidaOnline"], $poolCompleto);
        
        error_log("✅ Pool de 60 figuras guardado en BD");
        
        // 🎲 REPARTIR PRIMERAS 6 FIGURAS DESDE EL POOL
        $totalNecesario = count($jugadores) * 6;
        $figurasPool = $poolDAO->obtenerDisponibles($_SESSION["idPartidaOnline"], $totalNecesario);
        
        $manos = [];
        $idsUsados = [];
        $index = 0;
        
        foreach ($jugadores as $jugador) {
          $mano = [];
          for ($i = 0; $i < 6; $i++) {        
              $mano[] = $figurasPool[$index]['figura'];
              $idsUsados[] = $figurasPool[$index]['id'];
              $index++;       
          }
          $manos[$jugador['apodo']] = $mano;
        }
        
        $poolDAO->marcarComoUsadas($idsUsados);
        $restantes = $poolDAO->contarDisponibles($_SESSION["idPartidaOnline"]);
        error_log("📊 Figuras restantes: $restantes");
        
        // 🎲 GUARDAR MANOS
        require_once __DIR__ . '/../model/ManoDAO.php';
        $manoDAO = new ManoDAO();
        
        foreach ($manos as $jugador => $mano) {
          $resultado = $manoDAO->guardarMano($_SESSION["idPartidaOnline"], $jugador, $mano);
          if (!$resultado) {
            error_log("❌ ERROR: No se pudo guardar la mano de $jugador");
          } else {
            error_log("✅ Mano guardada para $jugador");
          }
        }
        
        // 🎲 INICIALIZAR ESTADO
        require_once __DIR__ . '/../model/EstadoJuegoDAO.php';
        $estadoDAO = new EstadoJuegoDAO();
        $estadoDAO->inicializarEstado($_SESSION["idPartidaOnline"], $jugadores);
        
        error_log("🎮 === PARTIDA INICIADA ===");
        
        header("Location: index.php?ruta=tableroOnline");
        exit;
      } else {
        $_SESSION["mensaje_sala"] = "Se necesitan al menos 2 jugadores para comenzar.";
        header("Location: index.php?ruta=salaEsperaOnline");
        exit;
      }
    }
  }

  public function tableroOnline(){
    require_once __DIR__ . '/../view/tableroOnline.php';
  }

  /**
   * Coloca una figura en un recinto y la elimina de la mano
   */
  public function colocarFigura() {
    header('Content-Type: application/json');
    
    if (!isset($_SESSION["usuario"]) || !isset($_SESSION["idPartidaOnline"])) {
      echo json_encode(['success' => false, 'error' => 'No hay partida activa']);
      exit;
    }

    $data = json_decode(file_get_contents('php://input'), true);
    $recinto = $data['recinto'] ?? '';
    $figura = $data['figura'] ?? '';
    
    if (empty($recinto) || empty($figura)) {
      echo json_encode(['success' => false, 'error' => 'Datos incompletos']);
      exit;
    }

    // Eliminar la figura de la mano del jugador
    require_once __DIR__ . '/../model/ManoDAO.php';
    $manoDAO = new ManoDAO();
    
    $eliminado = $manoDAO->eliminarFigura(
      $_SESSION["idPartidaOnline"],
      $_SESSION["usuario"],
      $figura
    );

    if (!$eliminado) {
      echo json_encode(['success' => false, 'error' => 'No se pudo eliminar la figura de la mano']);
      exit;
    }

    // Guardar la colocación en el tablero
    require_once __DIR__ . '/../model/ColocacionDAO.php';
    $colocacionDAO = new ColocacionDAO();
    
    $guardado = $colocacionDAO->guardarColocacion(
      $_SESSION["idPartidaOnline"],
      $_SESSION["usuario"],
      $recinto,
      $figura
    );

    if (!$guardado) {
      echo json_encode(['success' => false, 'error' => 'No se pudo guardar la colocación']);
      exit;
    }

    // Marcar que el jugador colocó su figura
    require_once __DIR__ . '/../model/EstadoJuegoDAO.php';
    $estadoDAO = new EstadoJuegoDAO();
    $estadoDAO->marcarJugadorColoco($_SESSION["idPartidaOnline"], $_SESSION["usuario"]);
    
    // Verificar si todos colocaron para avanzar al siguiente turno
    $estado = $estadoDAO->obtenerEstado($_SESSION["idPartidaOnline"]);
    
    if (empty($estado['jugadores_pendientes'])) {
      // Todos colocaron, avanzar turno (esto intercambia las manos automáticamente)
      $jugadores = $this->partidaDAO->obtenerJugadores($_SESSION["idPartidaOnline"]);
      $estadoDAO->avanzarTurno($_SESSION["idPartidaOnline"], $jugadores);
      
      echo json_encode([
        'success' => true,
        'turno_avanzado' => true,
        'mensaje' => 'Turno completado. Avanzando...'
      ]);
      exit;
    }

    echo json_encode(['success' => true, 'turno_avanzado' => false]);
    exit;
  }

  /**
   * Obtiene las colocaciones de todos los jugadores (para polling)
   */
  public function obtenerColocaciones() {
    header('Content-Type: application/json');
    
    if (!isset($_SESSION["idPartidaOnline"])) {
      echo json_encode(['success' => false, 'error' => 'No hay partida activa']);
      exit;
    }

    require_once __DIR__ . '/../model/ColocacionDAO.php';
    $colocacionDAO = new ColocacionDAO();
    
    $colocaciones = $colocacionDAO->obtenerColocacionesPartida($_SESSION["idPartidaOnline"]);
    
    // Organizar por jugador
    $tableros = [];
    foreach ($colocaciones as $colocacion) {
      $jugador = $colocacion['jugador'];
      if (!isset($tableros[$jugador])) {
        $tableros[$jugador] = [];
      }
      $tableros[$jugador][] = [
        'recinto' => $colocacion['recinto'],
        'figura' => $colocacion['figura']
      ];
    }
    
    echo json_encode([
      'success' => true,
      'tableros' => $tableros
    ]);
    exit;
  }

  /**
   * Lanza el dado (solo el jugador que le toca)
   */
  public function lanzarDado() {
    header('Content-Type: application/json');
    
    if (!isset($_SESSION["usuario"]) || !isset($_SESSION["idPartidaOnline"])) {
      echo json_encode(['success' => false, 'error' => 'No hay partida activa']);
      exit;
    }

    require_once __DIR__ . '/../model/EstadoJuegoDAO.php';
    $estadoDAO = new EstadoJuegoDAO();
    
    $estado = $estadoDAO->obtenerEstado($_SESSION["idPartidaOnline"]);
    
    // Verificar que es el turno de este jugador
    if ($estado['jugador_dado'] !== $_SESSION["usuario"]) {
      echo json_encode(['success' => false, 'error' => 'No es tu turno de lanzar']);
      exit;
    }

    // Verificar que no se haya lanzado ya
    if ($estado['dado_lanzado']) {
      echo json_encode(['success' => false, 'error' => 'El dado ya fue lanzado']);
      exit;
    }

    // Generar cara aleatoria del dado
    $caras = ['aldea', 'minas', 'nether', 'overWorld', 'sinCreeper', 'sinMobs'];
    $caraResultado = $caras[array_rand($caras)];
    
    // Guardar el resultado
    $estadoDAO->lanzarDado($_SESSION["idPartidaOnline"], $caraResultado);
    
    echo json_encode([
      'success' => true,
      'cara' => $caraResultado
    ]);
    exit;
  }

  /**
   * Obtiene el estado actual del turno (polling)
   */
  public function obtenerEstadoTurno() {
    header('Content-Type: application/json');
    
    if (!isset($_SESSION["idPartidaOnline"])) {
      echo json_encode(['success' => false, 'error' => 'No hay partida activa']);
      exit;
    }

    require_once __DIR__ . '/../model/EstadoJuegoDAO.php';
    $estadoDAO = new EstadoJuegoDAO();
    
    $estado = $estadoDAO->obtenerEstado($_SESSION["idPartidaOnline"]);
    
    if (!$estado) {
      echo json_encode(['success' => false, 'error' => 'No se encontró el estado']);
      exit;
    }

    // Obtener la mano actualizada del jugador
    require_once __DIR__ . '/../model/ManoDAO.php';
    $manoDAO = new ManoDAO();
    $manoActual = $manoDAO->obtenerMano($_SESSION["idPartidaOnline"], $_SESSION["usuario"]);

    echo json_encode([
      'success' => true,
      'ronda' => $estado['ronda_actual'],
      'turno' => $estado['turno_actual'],
      'jugador_dado' => $estado['jugador_dado'],
      'cara_dado' => $estado['cara_dado'],
      'dado_lanzado' => (bool)$estado['dado_lanzado'],
      'jugadores_pendientes' => $estado['jugadores_pendientes'],
      'mi_mano' => $manoActual
    ]);
    exit;
  }
}