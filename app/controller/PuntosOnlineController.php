<?php
class PuntosOnlineController{
  private $partidaDAO;

  public function __construct() {
    require_once __DIR__ . '/../model/PartidaOnlineDAO.php';
    $this->partidaDAO = new PartidaOnlineDAO();
  }
  
public function puntosController() {
    if (!isset($_SESSION["usuario"]) || !isset($_SESSION["idPartidaOnline"])) {
      header("Location: index.php?ruta=perfil");
      exit;
    }

    // Verificar que la partida esté finalizada
    $partida = $this->partidaDAO->obtenerPartida($_SESSION["idPartidaOnline"]);
    
    if ($partida['estado'] !== 'finalizada') {
      header("Location: index.php?ruta=tableroOnline");
      exit;
    }

    // Obtener todos los jugadores
    $jugadores = $this->partidaDAO->obtenerJugadores($_SESSION["idPartidaOnline"]);
    
    // Obtener todas las colocaciones
    require_once __DIR__ . '/../model/ColocacionDAO.php';
    $colocacionDAO = new ColocacionDAO();
    $todasColocaciones = $colocacionDAO->obtenerColocacionesPartida($_SESSION["idPartidaOnline"]);
    
    // Organizar colocaciones por jugador y recinto
    $tableros = [];
    foreach ($jugadores as $jugador) {
      $tableros[$jugador['apodo']] = [
        'equivalencia' => [],
        'diferencia' => [],
        'triada' => [],
        'amor' => [],
        'rio' => [],
        'rey' => [],
        'soledad' => []
      ];
    }
    
    foreach ($todasColocaciones as $colocacion) {
      $jugador = $colocacion['jugador'];
      $recinto = $colocacion['recinto'];
      $figura = $colocacion['figura'];
      
      if (isset($tableros[$jugador][$recinto])) {
        $tableros[$jugador][$recinto][] = $figura;
      }
    }
    
    error_log("📊 Tableros construidos: " . json_encode($tableros));
    
    // Calcular puntos para cada jugador
    $puntaje = [];
    
    foreach ($tableros as $nombreJugador => $tablero) {
      $puntosJug = 0;
      
      // Puntos del Rey
      if (!empty($tablero["rey"])) {
        $figuraRey = $tablero["rey"][0];
        $puntosRey = $this->calcularPuntosRey($tableros, $figuraRey, $nombreJugador);
        $puntosJug += $puntosRey;
        error_log("👑 $nombreJugador - Rey ($figuraRey): $puntosRey puntos");
      }
      
      // Puntos de Creeper
      $puntosCreeper = $this->calcularPuntosCreeper($tablero);
      $puntosJug += $puntosCreeper;
      error_log("🟢 $nombreJugador - Creepers: $puntosCreeper puntos");
      
      // Puntos de recintos
      $puntosRecintos = $this->calcularPuntosRecintos($tablero);
      $puntosJug += $puntosRecintos;
      error_log("🏛️ $nombreJugador - Recintos: $puntosRecintos puntos");
      
      $puntaje[$nombreJugador] = $puntosJug;
      error_log("📊 $nombreJugador - TOTAL: $puntosJug puntos");
    }
    
    // Ordenar por puntos (mayor a menor)
    arsort($puntaje);
    
    // Determinar ganador(es) considerando empates y creepers
    $ganador = $this->determinarGanador($puntaje, $tableros);
    
    error_log("🏆 Ganador(es): " . json_encode($ganador));
    error_log("📊 Puntaje final: " . json_encode($puntaje));
    
    // Guardar en sesión
    $_SESSION["resultados"] = $puntaje;
    $_SESSION["ganador"] = $ganador;
    
    // Mostrar vista de resultados
    require_once __DIR__ . '/../view/FinPartidaOnline.php';
  }

  /**
   * Calcula puntos de los recintos
   */
  private function calcularPuntosRecintos(array $tablero): int {
    $puntos = 0;

    // Equivalencia
    $equivalencia = [0, 2, 4, 8, 12, 18, 24];
    $puntos += $equivalencia[count($tablero["equivalencia"])];

    // Diferencia
    $diferencia = [0, 1, 3, 6, 10, 15, 21];
    $puntos += $diferencia[count($tablero["diferencia"])];

    // Triada (solo si tiene exactamente 3)
    if (count($tablero["triada"]) === 3) {
      $puntos += 7;
    }

    // Río (1 punto por figura)
    $puntos += count($tablero["rio"]);

    // Soledad (7 puntos si la figura no está en ningún otro recinto)
    if (!empty($tablero["soledad"])) {
      $puntos += $this->validarSoledad($tablero) ? 7 : 0;
    }

    // Amor (5 puntos por cada pareja del mismo tipo)
    if (!empty($tablero["amor"])) {
      $repetidas = array_count_values($tablero["amor"]);
      foreach ($repetidas as $cantidad) {
        $puntos += floor($cantidad / 2) * 5;
      }
    }

    return $puntos;
  }

  /**
   * Valida si la figura de soledad no está en ningún otro recinto
   */
  private function validarSoledad(array $tablero): bool {
    $figuraSoledad = $tablero["soledad"][0];
    
    foreach ($tablero as $recinto => $figurasColocadas) {
      if (in_array($figuraSoledad, $figurasColocadas) && $recinto !== "soledad") {
        return false;
      }
    }
    
    return true;
  }

  /**
   * Calcula puntos por creepers (1 punto por cada recinto con creeper)
   */
  private function calcularPuntosCreeper(array $tablero): int {
    $creeper = 0;
    
    foreach ($tablero as $recinto) {
      if (in_array("creeper", $recinto)) {
        $creeper++;
      }
    }
    
    return $creeper;
  }

  /**
   * Cuenta cuántas figuras del tipo "rey" tiene un jugador en todo su tablero
   */
  private function contarRey(array $tablero, string $figuraRey): int {
    $cantidad = 0;
    
    foreach ($tablero as $recinto) {
      $aux = array_count_values($recinto);
      $cantidad += $aux[$figuraRey] ?? 0;
    }
    
    return $cantidad;
  }

  /**
   * Calcula puntos del rey (7 puntos si tiene más de esa figura que los demás)
   */
  private function calcularPuntosRey(array $tableros, string $figuraRey, string $nombreJugador): int {
    $jugadoresRey = [];
    
    foreach ($tableros as $jugador => $tablero) {
      $cantRey = $this->contarRey($tablero, $figuraRey);
      $jugadoresRey[$jugador] = $cantRey;
    }
    
    arsort($jugadoresRey);
    
    $cantJugador = $jugadoresRey[$nombreJugador];
    $maxCantidad = reset($jugadoresRey); // Obtener el valor máximo
    
    return $cantJugador === $maxCantidad ? 7 : 0;
  }

  /**
   * Determina el ganador considerando empates y creepers
   */
  private function determinarGanador(array &$puntaje, array $tableros): array {
    $maxPuntos = max($puntaje);
    $ganadores = array_keys($puntaje, $maxPuntos);
    
    // Si solo hay un ganador, retornar
    if (count($ganadores) === 1) {
      return $ganadores;
    }
    
    // Si hay empate, desempatar por creepers
    error_log("🔄 Empate detectado, desempatando por creepers...");
    
    $ganadoresFinales = $this->desempatarPorCreeper($tableros, $ganadores);
    
    // Reorganizar el array de puntajes poniendo a los ganadores primero
    $ganadoresConPuntos = [];
    foreach ($ganadoresFinales as $ganador) {
      $ganadoresConPuntos[$ganador] = $puntaje[$ganador];
      unset($puntaje[$ganador]);
    }
    
    $puntaje = $ganadoresConPuntos + $puntaje;
    
    return $ganadoresFinales;
  }

  /**
   * Desempata por creepers (quien tenga más creepers gana)
   */
  private function desempatarPorCreeper(array $tableros, array $ganadores): array {
    $creeperJug = [];
    
    foreach ($ganadores as $jugador) {
      $creepers = 0;
      
      foreach ($tableros[$jugador] as $mobs) {
        $fichas = array_count_values($mobs);
        $creepers += $fichas["creeper"] ?? 0;
      }
      
      $creeperJug[$jugador] = $creepers;
      error_log("🟢 $jugador tiene $creepers creepers");
    }
    
    $maxCreepers = max($creeperJug);
    return array_keys($creeperJug, $maxCreepers);
  }
}  