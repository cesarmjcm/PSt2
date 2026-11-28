<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../include/guardian.php';
require_once __DIR__ . '/../modelos/artista.php';
require_once __DIR__ . '/../helpers/validador.php';
require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/../modelos/modelo_bitacora.php';

class ArtistaController
{
    private $model;

    public function __construct()
    {
        $this->model = new Artista();
    }

    public function dispatch()
    {
        $action = isset($_REQUEST['action']) ? $_REQUEST['action'] : '';
        switch ($action) {
            case 'crear':
                $this->crear();
                break;
            case 'actualizar':
                $this->actualizar();
                break;
            case 'eliminar':
                $this->eliminar();
                break;
            case 'listar':
                $this->listar();
                break;
            default:
                $this->error('Acción inválida.');
                break;
        }
    }

    private function crear()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->error('Método no permitido.');
            return;
        }
        guardian_requerirMaestro('artista', 'json');

        $nombre = trim(Validador::normalizarTexto(isset($_POST['nombre']) ? $_POST['nombre'] : ''));
        if (!Validador::esTextoValido($nombre, 2, 50)) {
            $this->error('El nombre debe tener entre 2 y 50 caracteres y solo puede contener letras, números, espacios y signos de puntuación válidos.');
            return;
        }
        if (Validador::tieneRepeticionSospechosa($nombre)) {
            $this->error('El nombre no puede tener caracteres o patrones repetidos.');
            return;
        }
        if ($this->model->existeNombre($nombre)) {
            $this->error('Ya existe un artista con ese nombre.');
            return;
        }

        try {
            if ($this->model->crearArtista($nombre)) {
                if (!empty($_SESSION['user_id'])) {
                    registrar_bitacora(Conexion::conectar(), $_SESSION['user_id'], 'Crear', 'Artista', 'Artista registrado: ' . $nombre);
                }
                $this->success('Artista creado correctamente.');
                return;
            }
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $this->error('Ya existe un artista con ese nombre.');
                return;
            }
            $this->error('No se pudo crear el artista.');
            return;
        }

        $this->error('No se pudo crear el artista.');
    }

    private function actualizar()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->error('Método no permitido.');
            return;
        }
        guardian_requerirMaestro('artista', 'json');

        $id = (int) (isset($_POST['id']) ? $_POST['id'] : 0);
        $nombre = trim(Validador::normalizarTexto(isset($_POST['nombre']) ? $_POST['nombre'] : ''));
        if ($id <= 0 || !Validador::esTextoValido($nombre, 2, 50)) {
            $this->error('El ID debe ser válido y el nombre debe tener entre 2 y 50 caracteres.');
            return;
        }
        if (Validador::tieneRepeticionSospechosa($nombre)) {
            $this->error('El nombre no puede tener caracteres o patrones repetidos.');
            return;
        }
        if ($this->model->existeNombre($nombre, $id)) {
            $this->error('Ya existe otro artista con ese nombre.');
            return;
        }

        try {
            if ($this->model->actualizarArtista($id, $nombre)) {
                if (!empty($_SESSION['user_id'])) {
                    registrar_bitacora(Conexion::conectar(), $_SESSION['user_id'], 'Editar', 'Artista', "Artista #$id actualizado: " . $nombre);
                }
                $this->success('Artista actualizado correctamente.');
                return;
            }
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $this->error('Ya existe otro artista con ese nombre.');
                return;
            }
            $this->error('No se pudo actualizar el artista.');
            return;
        }

        $this->error('No se pudo actualizar el artista.');
    }

    private function eliminar()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->error('Método no permitido.');
            return;
        }
        guardian_requerirMaestro('artista', 'json');

        $id = (int) (isset($_POST['id']) ? $_POST['id'] : 0);
        if ($id <= 0) {
            $this->error('ID inválido.');
            return;
        }

        try {
            if ($this->model->eliminarArtista($id)) {
                if (!empty($_SESSION['user_id'])) {
                    registrar_bitacora(Conexion::conectar(), $_SESSION['user_id'], 'Eliminar', 'Artista', "Artista #$id eliminado");
                }
                $this->success('Artista eliminado correctamente.');
                return;
            }
        } catch (Exception $e) {
            $this->error('No se pudo eliminar el artista.');
            return;
        }

        $this->error('No se pudo eliminar el artista.');
    }

    private function listar()
    {
        $this->respond(['success' => true, 'data' => $this->model->mostrarArtistas()]);
    }

    private function success($message)
    {
        $this->respond(['success' => true, 'message' => $message]);
    }

    private function error($message)
    {
        $this->respond(['success' => false, 'message' => $message]);
    }

    private function respond(array $payload)
    {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE);
        exit;
    }
}

(new ArtistaController())->dispatch();
