<?php
namespace Taller;

use PDO;
use PDOStatement;

final class RepositorioPDO
{
    public function __construct(private PDO $db) {}

    public function ejecutar(string $sql, array $datos = []): PDOStatement
    {
        $consulta = $this->db->prepare($sql);
        $consulta->execute($datos);
        return $consulta;
    }

    public function fila(string $sql, array $datos = []): ?array
    {
        return $this->ejecutar($sql, $datos)->fetch() ?: null;
    }

    public function filas(string $sql, array $datos = []): array
    {
        $consulta = $this->ejecutar($sql, $datos);
        $filas = $consulta->fetchAll();
        $consulta->closeCursor();
        return $filas;
    }

    public function id(): int
    {
        return (int)$this->db->lastInsertId();
    }

    public function transaccion(callable $operacion): mixed
    {
        $this->db->beginTransaction();
        try {
            $resultado = $operacion();
            $this->db->commit();
            return $resultado;
        } catch (\Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }
    }
}
