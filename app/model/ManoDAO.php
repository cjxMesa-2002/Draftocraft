<?php

require_once __DIR__ . '/conexionDB.php';

class ManoDAO {
  private PDO $conn;

  public function __construct() {
    $this->conn = Conexion::getInstancia()->getConexion();
    $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
  }

  public function guardarMano(int $partidaId, string $jugador, array $figuras): bool {
    try {
      $this->limpiarMano($partidaId, $jugador);
            
      $stmt = $this->conn->prepare("INSERT INTO manos (partida_id, jugador, figura, posicion) VALUES (?, ?, ?, ?)");
            
      foreach ($figuras as $posicion => $figura) {
        $stmt->execute([$partidaId, $jugador, $figura, $posicion]);
      }
            
      return true;
    }catch (PDOException $e) {
      error_log("Error al guardar mano: " . $e->getMessage());
      return false;
    }
  }

  public function obtenerMano(int $partidaId, string $jugador): array {
    try {
      $stmt = $this->conn->prepare("SELECT figura FROM manos WHERE partida_id = ? AND jugador = ? ORDER BY posicion ASC");            
      $stmt->execute([$partidaId, $jugador]);
      $resultados = $stmt->fetchAll(PDO::FETCH_COLUMN);
            
      return $resultados ?: [];
    }catch (PDOException $e) {
      error_log("Error al obtener mano: " . $e->getMessage());
      return [];
    }
  }

  public function limpiarMano(int $partidaId, string $jugador): bool {
    try {
      $stmt = $this->conn->prepare("DELETE FROM manos WHERE partida_id = ? AND jugador = ?");
      $stmt->execute([$partidaId, $jugador]);
      return true;
    }catch (PDOException $e) {
      error_log("Error al limpiar mano: " . $e->getMessage());
      return false;
    }
  }

  public function eliminarFigura(int $partidaId, string $jugador, string $figura): bool {
    try {
      $stmt = $this->conn->prepare("DELETE FROM manos WHERE partida_id = ? AND jugador = ? AND figura = ? LIMIT 1");
      $stmt->execute([$partidaId, $jugador, $figura]);
      return true;
    } catch (PDOException $e) {
      error_log("Error al eliminar figura: " . $e->getMessage());
      return false;
    }
  }

  public function contarFiguras(int $partidaId, string $jugador): int {
    try {
      $stmt = $this->conn->prepare("SELECT COUNT(*) as total FROM manos WHERE partida_id = ? AND jugador = ?");
      $stmt->execute([$partidaId, $jugador]);
      $resultado = $stmt->fetch(PDO::FETCH_ASSOC);
            
      return (int)$resultado['total'];
    } catch (PDOException $e) {
      error_log("Error al contar figuras: " . $e->getMessage());
      return 0;
    }
  }
}