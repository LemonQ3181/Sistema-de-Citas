<?php
session_start();
require_once __DIR__ . '/../../config/config.php';

class AuthController {
    private $db;

    public function __construct() {
        $this->db = Conexion::conectar();
    }

    public function login($usuario, $password) {
        $stmt = $this->db->prepare("SELECT id, nombre, usuario, rol, password, estado FROM personal WHERE usuario = :usuario LIMIT 1");
        $stmt->execute([':usuario' => trim($usuario)]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password'])) {
            return 'credenciales_invalidas';
        }

        if ($user['estado'] === 'Inactivo') {
            return 'usuario_inactivo';
        }

        $_SESSION['usuario_id'] = $user['id'];
        $_SESSION['nombre']     = $user['nombre'];
        $_SESSION['usuario']    = $user['usuario'];
        $_SESSION['rol']        = $user['rol'];

        return 'ok';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $auth = new AuthController();
    $resultado = $auth->login($_POST['usuario'] ?? '', $_POST['password'] ?? '');

    if ($resultado === 'ok') {
        header("Location: ../views/dashboard/dashboard.html");
        exit;
    }

    header("Location: ../views/login/login.html?error=" . $resultado);
    exit;
}