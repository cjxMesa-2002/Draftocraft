<?php

require_once __DIR__ . '/conexionDB.php';

class PartidaOnlineDAO {
  private PDO $conn;

  public function __construct() {
    $this->conn = Conexion::getInstancia()->getConexion();
    $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
  }

  public function crearPartida(string $creador, string $codigo): ?int {
    try {
      $stmt = $this->conn->prepare("INSERT INTO partidas_online (codigo, creador, estado, fecha_creacion) VALUES (?, ?, 'espera', NOW())");
      $stmt->execute([$codigo, $creador]);           
      $partidaId = (int)$this->conn->lastInsertId();
            
      $this->agregarJugador($partidaId, $creador);
            
      return $partidaId;
    }catch (PDOException $e) {
      error_log("Error al crear partida: " . $e->getMessage());
      return null;
    }
  }

  public function obtenerIdPartida(string $codigo): ?int {
    try {
      $stmt = $this->conn->prepare("SELECT id FROM partidas_online WHERE codigo = ? AND estado = 'espera'");
      $stmt->execute([$codigo]);
      $resultado = $stmt->fetch(PDO::FETCH_ASSOC);            
      return $resultado ? (int)$resultado['id'] : null;
    }catch (PDOException $e) {
      error_log("Error al obtener ID partida: " . $e->getMessage());
      return null;
    }
  }

  public function agregarJugador(int $partidaId, string $apodo): bool {
    try {          
      $stmt = $this->conn->prepare("SELECT estado FROM partidas_online WHERE id = ?");
      $stmt->execute([$partidaId]);
      $partida = $stmt->fetch(PDO::FETCH_ASSOC);
            
      if (!$partida || $partida['estado'] !== 'espera') return false;
        
      $cantidadActual = $this->contarJugadores($partidaId);
      if ($cantidadActual >= 5) return false;
              
      $stmt = $this->conn->prepare("INSERT INTO jugadores_partida_online (partida_id, apodo, fecha_union) VALUES (?, ?, NOW())");
      $stmt->execute([$partidaId, $apodo]);
            
      return true;
    } catch (PDOException $e) {
      // Si es error de duplicate key, el jugador ya está en la partida
      if ($e->getCode() == 23000) return true; 
        
      error_log("Error al agregar jugador: " . $e->getMessage());
      return false;
    }
  }

  public function obtenerJugadores(int $partidaId): array {
    try {
      $stmt = $this->conn->prepare("SELECT apodo, fecha_union FROM jugadores_partida_online WHERE partida_id = ? ORDER BY fecha_union ASC");
      $stmt->execute([$partidaId]);
            
      return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }catch (PDOException $e) {
      error_log("Error al obtener jugadores: " . $e->getMessage());
      return [];
    }
  }

  public function contarJugadores(int $partidaId): int {
    try {
      $stmt = $this->conn->prepare("SELECT COUNT(*) as total FROM jugadores_partida_online WHERE partida_id = ?");
      $stmt->execute([$partidaId]);
      $resultado = $stmt->fetch(PDO::FETCH_ASSOC);
            
      return (int)$resultado['total'];
    }catch (PDOException $e) {
      error_log("Error al contar jugadores: " . $e->getMessage());
      return 0;
    }
  }

  public function eliminarJugador(int $partidaId, string $apodo): bool {
    try {
      $stmt = $this->conn->prepare("DELETE FROM jugadores_partida_online WHERE partida_id = ? AND apodo = ?");
      $stmt->execute([$partidaId, $apodo]);
            
      // Si era el creador y quedan jugadores, eliminar la partida
      $stmt = $this->conn->prepare("SELECT creador FROM partidas_online WHERE id = ?");
      $stmt->execute([$partidaId]);
      $partida = $stmt->fetch(PDO::FETCH_ASSOC);
            
      if ($partida['creador'] === $apodo) {
        $this->eliminarPartida($partidaId);
      }            
      return true;
    }catch (PDOException $e) {
      error_log("Error al eliminar jugador: " . $e->getMessage());
      return false;
    }
  }
 
  public function eliminarPartida(int $partidaId): bool {
    try {
      $stmt = $this->conn->prepare("DELETE FROM partidas_online WHERE id = ?");
      $stmt->execute([$partidaId]);
      return true;
    }catch (PDOException $e) {
      error_log("Error al eliminar partida: " . $e->getMessage());
      return false;
    }
  }

  public function obtenerPartida(int $partidaId): ?array {
    try {
      $stmt = $this->conn->prepare("SELECT * FROM partidas_online WHERE id = ?");
      $stmt->execute([$partidaId]);
      $partida = $stmt->fetch(PDO::FETCH_ASSOC);
            
      return $partida ?: null;
    }catch (PDOException $e) {
      error_log("Error al obtener partida: " . $e->getMessage());
      return null;
    }
  }

  public function cambiarEstado(int $partidaId, string $estado): bool {
    try {
      $stmt = $this->conn->prepare("UPDATE partidas_online SET estado = ? WHERE id = ?");
      $stmt->execute([$estado, $partidaId]);
      return true;
    }catch (PDOException $e) {
      error_log("Error al cambiar estado: " . $e->getMessage());
      return false;
    }
  }

    /**
     * Limpia partidas antiguas (más de 24 horas en espera)
     */
    public function limpiarPartidasAntiguas(): void {
        try {
            $stmt = $this->conn->prepare(
                "DELETE FROM partidas_online 
                 WHERE estado = 'espera' 
                 AND fecha_creacion < DATE_SUB(NOW(), INTERVAL 24 HOUR)"
            );
            $stmt->execute();
        } catch (PDOException $e) {
            error_log("Error al limpiar partidas: " . $e->getMessage());
        }
    }

  public function obtenerPartidaActiva(string $creador): ?array {
    try {
      $stmt = $this->conn->prepare("SELECT id,codigo FROM partidas_online WHERE creador = ? AND estado = 'espera' LIMIT 1");
      $stmt->execute([$creador]);
      $partida = $stmt->fetch(PDO::FETCH_ASSOC);           
      return $partida ?: null;
    }catch (PDOException $e) {
      error_log("Error al obtener partida activa: " . $e->getMessage());
       return null;
    }
  }
}