<?php

require_once __DIR__ . '/conexionDB.php';

class ColocacionDAO {
    private PDO $conn;

    public function __construct() {
        $this->conn = Conexion::getInstancia()->getConexion();
        $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    /**
     * Guarda una colocación de figura en el tablero
     */
    public function guardarColocacion(int $partidaId, string $jugador, string $recinto, string $figura): bool {
        try {
            $stmt = $this->conn->prepare(
                "INSERT INTO colocaciones_tablero (partida_id, jugador, recinto, figura, timestamp) 
                 VALUES (?, ?, ?, ?, NOW())"
            );
            
            $stmt->execute([$partidaId, $jugador, $recinto, $figura]);
            return true;
        } catch (PDOException $e) {
            error_log("Error al guardar colocación: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Obtiene todas las colocaciones de una partida
     */
    public function obtenerColocacionesPartida(int $partidaId): array {
        try {
            $stmt = $this->conn->prepare(
                "SELECT jugador, recinto, figura, timestamp 
                 FROM colocaciones_tablero 
                 WHERE partida_id = ? 
                 ORDER BY timestamp ASC"
            );
            
            $stmt->execute([$partidaId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error al obtener colocaciones: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Obtiene las colocaciones de un jugador específico
     */
    public function obtenerColocacionesJugador(int $partidaId, string $jugador): array {
        try {
            $stmt = $this->conn->prepare(
                "SELECT recinto, figura, timestamp 
                 FROM colocaciones_tablero 
                 WHERE partida_id = ? AND jugador = ? 
                 ORDER BY timestamp ASC"
            );
            
            $stmt->execute([$partidaId, $jugador]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error al obtener colocaciones de jugador: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Cuenta cuántas figuras hay en un recinto específico de un jugador
     */
    public function contarFigurasEnRecinto(int $partidaId, string $jugador, string $recinto): int {
        try {
            $stmt = $this->conn->prepare(
                "SELECT COUNT(*) as total 
                 FROM colocaciones_tablero 
                 WHERE partida_id = ? AND jugador = ? AND recinto = ?"
            );
            
            $stmt->execute([$partidaId, $jugador, $recinto]);
            $resultado = $stmt->fetch(PDO::FETCH_ASSOC);
            
            return (int)$resultado['total'];
        } catch (PDOException $e) {
            error_log("Error al contar figuras en recinto: " . $e->getMessage());
            return 0;
        }
    }

    /**
     * Limpia todas las colocaciones de una partida
     */
    public function limpiarColocaciones(int $partidaId): bool {
        try {
            $stmt = $this->conn->prepare(
                "DELETE FROM colocaciones_tablero WHERE partida_id = ?"
            );
            $stmt->execute([$partidaId]);
            return true;
        } catch (PDOException $e) {
            error_log("Error al limpiar colocaciones: " . $e->getMessage());
            return false;
        }
    }
}