<?php
require_once __DIR__ . '/../config/conexion.php';

class Artista
{
    public function mostrarArtistas()
    {
        $stmt = Conexion::conectar()->prepare('SELECT id, nombre FROM artista ORDER BY nombre');
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function existeNombre($nombre, $idExcluir = null)
    {
        $sql = 'SELECT id FROM artista WHERE LOWER(nombre) = LOWER(?)';
        $params = [$nombre];
        if ($idExcluir !== null) {
            $sql .= ' AND id != ?';
            $params[] = $idExcluir;
        }
        $stmt = Conexion::conectar()->prepare($sql . ' LIMIT 1');
        $stmt->execute($params);
        return (bool) $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function crearArtista($nombre)
    {
        $stmt = Conexion::conectar()->prepare('INSERT INTO artista (nombre) VALUES (?)');
        return $stmt->execute([$nombre]);
    }

    public function actualizarArtista($id, $nombre)
    {
        $stmt = Conexion::conectar()->prepare('UPDATE artista SET nombre = ? WHERE id = ?');
        return $stmt->execute([$nombre, $id]);
    }

    public function eliminarArtista($id)
    {
        $stmt = Conexion::conectar()->prepare('DELETE FROM artista WHERE id = ?');
        return $stmt->execute([$id]);
    }
}
