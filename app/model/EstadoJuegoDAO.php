<?php

require_once __DIR__ . '/conexionDB.php';

class EstadoJuegoDAO {
    private PDO $conn;

    public function __construct() {
        $this->conn = Conexion::getInstancia()->getConexion();
        $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

  public function inicializarEstado(int $partidaId, array $jugadores): bool {
    try {
      $primerJugador = $jugadores[0]['apodo']; // El creador es el primero
      $jugadoresPendientes = json_encode(array_column($jugadores, 'apodo'));
            
      $stmt = $this->conn->prepare("INSERT INTO estado_juego (partida_id, ronda_actual, turno_actual, jugador_dado, jugadores_pendientes, dado_lanzado) VALUES (?, 1, 1, ?, ?, FALSE)");
            
      $stmt->execute([$partidaId, $primerJugador, $jugadoresPendientes]);
      return true;
    } catch (PDOException $e) {
      error_log("Error al inicializar estado: " . $e->getMessage());
      return false;
    }
  }

  public function obtenerEstado(int $partidaId): ?array {
    try {
      $stmt = $this->conn->prepare("SELECT * FROM estado_juego WHERE partida_id = ?");
      $stmt->execute([$partidaId]);
      $estado = $stmt->fetch(PDO::FETCH_ASSOC);
            
      if ($estado) {
        $estado['jugadores_pendientes'] = json_decode($estado['jugadores_pendientes'], true);
      }
            
      return $estado ?: null;
    }catch (PDOException $e) {
      error_log("Error al obtener estado: " . $e->getMessage());
      return null;
    }
  }

  public function lanzarDado(int $partidaId, string $caraDado): bool {
    try {
      $stmt = $this->conn->prepare("UPDATE estado_juego SET cara_dado = ?, dado_lanzado = TRUE, fecha_actualizacion = NOW()WHERE partida_id = ?");
            
      $stmt->execute([$caraDado, $partidaId]);
      return true;
    }catch (PDOException $e) {
      error_log("Error al lanzar dado: " . $e->getMessage());
      return false;
    }
  }

  public function marcarJugadorColoco(int $partidaId, string $jugador): bool {
    try {
      $estado = $this->obtenerEstado($partidaId);
      if (!$estado) return false;
            
      $pendientes = $estado['jugadores_pendientes'];
      $pendientes = array_filter($pendientes, fn($j) => $j !== $jugador);
            
      $stmt = $this->conn->prepare("UPDATE estado_juego SET jugadores_pendientes = ?, fecha_actualizacion = NOW() WHERE partida_id = ?"
      );
            
      $stmt->execute([json_encode(array_values($pendientes)), $partidaId]);
      return true;
    }catch (PDOException $e) {
      error_log("Error al marcar jugador: " . $e->getMessage());
      return false;
    }
  }

  public function avanzarTurno(int $partidaId, array $jugadores): bool {
    try {
      $estado = $this->obtenerEstado($partidaId);
      if (!$estado) return false;
        
      $turnoActual = $estado['turno_actual'];
      $rondaActual = $estado['ronda_actual'];
        
      $nuevoTurno = $turnoActual + 1;
      $nuevaRonda = $rondaActual;
        
      if ($rondaActual == 1 && $nuevoTurno > 6) {
        $nuevoTurno = 1;
        $nuevaRonda = 2;

        require_once __DIR__ . '/PoolFigurasDAO.php';
        require_once __DIR__ . '/ManoDAO.php';
            
        $poolDAO = new PoolFigurasDAO();
        $manoDAO = new ManoDAO();
            
        $totalNecesario = count($jugadores) * 6;
        $disponibles = $poolDAO->contarDisponibles($partidaId);
            
        $figurasPool = $poolDAO->obtenerDisponibles($partidaId, $totalNecesario);
            
        $idsUsados = [];
        $index = 0;
            
        foreach ($jugadores as $jugador) {
          $mano = [];
                
          for ($i = 0; $i < 6; $i++) {
            if ($index < count($figurasPool)) {
              $mano[] = $figurasPool[$index]['figura'];
              $idsUsados[] = $figurasPool[$index]['id'];
              $index++;
            }
          }               
          $manoDAO->limpiarMano($partidaId, $jugador['apodo']);
          $resultado = $manoDAO->guardarMano($partidaId, $jugador['apodo'], $mano);
                
        }
            
        $poolDAO->marcarComoUsadas($idsUsados);
            
        $restantes = $poolDAO->contarDisponibles($partidaId);
      }
        
      if ($nuevaRonda == 2 && $nuevoTurno > 6) {
        error_log("🏁 FIN DEL JUEGO");
        return $this->finalizarJuego($partidaId);
      }
        
      $indexActual = array_search($estado['jugador_dado'], array_column($jugadores, 'apodo'));
      $siguienteIndex = ($indexActual + 1) % count($jugadores);
      $siguienteJugador = $jugadores[$siguienteIndex]['apodo'];
        
      $jugadoresPendientes = json_encode(array_column($jugadores, 'apodo'));
        
        // Intercambiar manos (turnos 2-6 de cada ronda)
      $debeIntercambiar = (
        ($rondaActual == 1 && $nuevoTurno >= 2 && $nuevoTurno <= 6) ||
        ($nuevaRonda == 2 && $nuevoTurno >= 2 && $nuevoTurno <= 6)
      );
        
      if ($debeIntercambiar) $this->intercambiarManos($partidaId, $jugadores);
        
        $stmt = $this->conn->prepare(
            "UPDATE estado_juego 
            SET turno_actual = ?, ronda_actual = ?, jugador_dado = ?, 
                dado_lanzado = FALSE, cara_dado = NULL, 
                jugadores_pendientes = ?, fecha_actualizacion = NOW()
            WHERE partida_id = ?"
        );
        
        $stmt->execute([
            $nuevoTurno, 
            $nuevaRonda, 
            $siguienteJugador, 
            $jugadoresPendientes, 
            $partidaId
        ]);
        
        return true;
    } catch (PDOException $e) {
        error_log("❌ Error al avanzar turno: " . $e->getMessage());
        return false;
    }
  }

  private function intercambiarManos(int $partidaId, array $jugadores): bool {
    try {
      require_once __DIR__ . '/ManoDAO.php';
      $manoDAO = new ManoDAO();
            
      $manosActuales = [];
      foreach ($jugadores as $jugador) {
        $manosActuales[$jugador['apodo']] = $manoDAO->obtenerMano($partidaId, $jugador['apodo']);
      }

      $cantidadJugadores = count($jugadores);
      $nuevasManos = [];
            
      for ($i = 0; $i < $cantidadJugadores; $i++) {
        $jugadorActual = $jugadores[$i]['apodo'];
        $indexIzquierda = ($i - 1 + $cantidadJugadores) % $cantidadJugadores;
        $jugadorIzquierda = $jugadores[$indexIzquierda]['apodo'];
                
        // El jugador actual recibe la mano del jugador de la izquierda
        $nuevasManos[$jugadorActual] = $manosActuales[$jugadorIzquierda];
      }
            
      foreach ($nuevasManos as $jugador => $mano) {
        $manoDAO->limpiarMano($partidaId, $jugador);
        $manoDAO->guardarMano($partidaId, $jugador, $mano);
      }
            
      return true;
    }catch (Exception $e) {
      error_log("Error al intercambiar manos: " . $e->getMessage());
      return false;
    }
  }

  private function finalizarJuego(int $partidaId): bool {
    try {       
      $stmt = $this->conn->prepare("UPDATE partidas_online SET estado = 'finalizada' WHERE id = ?");
      $stmt->execute([$partidaId]);

      $stmt2 = $this->conn->prepare("UPDATE estado_juego SET ronda_actual = 2, turno_actual = 7 WHERE partida_id = ?");
      $stmt2->execute([$partidaId]);

      return true;
    }catch (PDOException $e) {
      error_log("❌ Error al finalizar juego: " . $e->getMessage());
      return false;
    }
  }

}