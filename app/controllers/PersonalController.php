<?php
require_once __DIR__ . '/../../config/config.php';

class PersonalController {
    private $db;

    public function __construct() {
        $this->db = Conexion::conectar();
    }

    public function registrar($datos) {
        if ($datos['password'] !== $datos['confirm_password']) {
            return false;
        }
        $sql = "INSERT INTO personal (nombre, rol, usuario, password, estado)
                VALUES (:nombre, :rol, :usuario, :password, 'Activo')";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':nombre'   => trim($datos['nombre']),
            ':rol'      => $datos['rol'],
            ':usuario'  => trim($datos['usuario']),
            ':password' => password_hash($datos['password'], PASSWORD_DEFAULT),
        ]);
    }

    public function listarTodos() {
        return $this->db->query("SELECT id, nombre, usuario, rol, estado FROM personal ORDER BY id DESC")->fetchAll();
    }

    public function obtenerPorId($id) {
        $stmt = $this->db->prepare("SELECT id, nombre, usuario, rol, estado FROM personal WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => (int) $id]);
        return $stmt->fetch();
    }

    public function actualizar($datos) {
        $estado = (strtolower($datos['estado'] ?? '') === 'inactivo') ? 'Inactivo' : 'Activo';

        if (!empty($datos['password'])) {
            if ($datos['password'] !== ($datos['confirm_password'] ?? '')) {
                return false;
            }
            $sql = "UPDATE personal 
                    SET nombre = :nombre, rol = :rol, usuario = :usuario, estado = :estado, password = :password 
                    WHERE id = :id";
            $params = [
                ':nombre'   => trim($datos['nombre']),
                ':rol'      => $datos['rol'],
                ':usuario'  => trim($datos['usuario']),
                ':estado'   => $estado,
                ':password' => password_hash($datos['password'], PASSWORD_DEFAULT),
                ':id'       => (int) $datos['id'],
            ];
        } else {
            $sql = "UPDATE personal 
                    SET nombre = :nombre, rol = :rol, usuario = :usuario, estado = :estado 
                    WHERE id = :id";
            $params = [
                ':nombre'  => trim($datos['nombre']),
                ':rol'     => $datos['rol'],
                ':usuario' => trim($datos['usuario']),
                ':estado'  => $estado,
                ':id'      => (int) $datos['id'],
            ];
        }

        $stmt = $this->db->prepare($sql);
        return $stmt->execute($params);
    }

    public function cambiarEstado($id, $nuevoEstado) {
        if (!in_array($nuevoEstado, ['Activo', 'Inactivo'], true)) {
            return false;
        }
        $stmt = $this->db->prepare("UPDATE personal SET estado = :estado WHERE id = :id");
        return $stmt->execute([
            ':estado' => $nuevoEstado,
            ':id'     => (int) $id
        ]);
    }
}

$ctrl = new PersonalController();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $accionGet = $_GET['accion'] ?? '';

    if ($accionGet === 'listar') {
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode($ctrl->listarTodos());
        exit;
    }

    if ($accionGet === 'obtener') {
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode($ctrl->obtenerPorId($_GET['id'] ?? 0));
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'registrar_personal') {
        $ctrl->registrar($_POST);
        header("Location: ../views/personal/personal.html?ok=1");
        exit;
    }

    if ($accion === 'actualizar_personal') {
        $exito = $ctrl->actualizar($_POST);
        if (!$exito) {
            $id = (int) ($_POST['id'] ?? 0);
            header("Location: ../views/editar%20personal/editar_personal.html?id=$id&error=password");
            exit;
        }
        header("Location: ../views/personal/personal.html?editado=1");
        exit;
    }

    if ($accion === 'cambiar_estado') {
        $ctrl->cambiarEstado($_POST['id'] ?? 0, $_POST['nuevo_estado'] ?? '');
        header("Location: ../views/personal/personal.html");
        exit;
    }
}