<?php

require_once __DIR__ . '/conexionDB.php';

class PoolFigurasDAO {
    private PDO $conn;

    public function __construct() {
        $this->conn = Conexion::getInstancia()->getConexion();
        $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    /**
     * Guarda el pool inicial de figuras en la base de datos
     */
    public function guardarPool(int $partidaId, array $pool): bool {
        try {
            // Limpiar pool anterior si existe
            $this->limpiarPool($partidaId);
            
            $stmt = $this->conn->prepare(
                "INSERT INTO pool_figuras (partida_id, figura, usado) VALUES (?, ?, FALSE)"
            );
            
            foreach ($pool as $figura) {
                $stmt->execute([$partidaId, $figura]);
            }
            
            return true;
        } catch (PDOException $e) {
            error_log("Error al guardar pool: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Obtiene figuras disponibles (no usadas) del pool
     */
    public function obtenerDisponibles(int $partidaId, int $cantidad): array {
        try {
            $stmt = $this->conn->prepare("SELECT id, figura FROM pool_figuras WHERE partida_id = ? AND usado = FALSE ORDER BY id ASC LIMIT $cantidad");
            
            $stmt->execute([$partidaId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error al obtener disponibles: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Marca figuras como usadas
     */
    public function marcarComoUsadas(array $ids): bool {
        try {
            if (empty($ids)) return true;
            
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $stmt = $this->conn->prepare(
                "UPDATE pool_figuras SET usado = TRUE WHERE id IN ($placeholders)"
            );
            
            $stmt->execute($ids);
            return true;
        } catch (PDOException $e) {
            error_log("Error al marcar como usadas: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Cuenta cuántas figuras quedan disponibles
     */
    public function contarDisponibles(int $partidaId): int {
        try {
            $stmt = $this->conn->prepare(
                "SELECT COUNT(*) as total FROM pool_figuras 
                 WHERE partida_id = ? AND usado = FALSE"
            );
            
            $stmt->execute([$partidaId]);
            $resultado = $stmt->fetch(PDO::FETCH_ASSOC);
            
            return (int)$resultado['total'];
        } catch (PDOException $e) {
            error_log("Error al contar disponibles: " . $e->getMessage());
            return 0;
        }
    }

    /**
     * Limpia el pool de una partida
     */
    public function limpiarPool(int $partidaId): bool {
        try {
            $stmt = $this->conn->prepare(
                "DELETE FROM pool_figuras WHERE partida_id = ?"
            );
            $stmt->execute([$partidaId]);
            return true;
        } catch (PDOException $e) {
            error_log("Error al limpiar pool: " . $e->getMessage());
            return false;
        }
    }
}