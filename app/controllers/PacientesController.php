<?php
require_once __DIR__ . '/../../config/config.php';

class PacientesController {
    private $db;

    public function __construct() {
        $this->db = Conexion::conectar();
    }

    public function registrar($datos) {
        $sql = "INSERT INTO pacientes (cedula, nombre_completo, fecha_nacimiento, genero, tipo_sangre, telefono, direccion, nombre_contacto, parentesco, telefono_contacto)
                VALUES (:cedula, :nombre_completo, :fecha_nacimiento, :genero, :tipo_sangre, :telefono, :direccion, :nombre_contacto, :parentesco, :telefono_contacto)";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':cedula'            => trim($datos['cedula']),
            ':nombre_completo'   => trim($datos['nombre_completo']),
            ':fecha_nacimiento'  => $datos['fecha_nacimiento'],
            ':genero'            => $datos['genero'],
            ':tipo_sangre'       => $datos['tipo_sangre'],
            ':telefono'          => trim($datos['telefono']),
            ':direccion'         => trim($datos['direccion']),
            ':nombre_contacto'   => trim($datos['nombre_contacto']),
            ':parentesco'        => trim($datos['parentesco']),
            ':telefono_contacto' => trim($datos['telefono_contacto']),
        ]);
    }

    public function buscarPorCedula($cedula = '') {
        if (trim($cedula) === '') {
            return $this->db->query("SELECT * FROM pacientes ORDER BY id DESC LIMIT 20")->fetchAll();
        }
        $stmt = $this->db->prepare("SELECT * FROM pacientes WHERE cedula LIKE :cedula ORDER BY nombre_completo ASC");
        $stmt->execute([':cedula' => '%' . trim($cedula) . '%']);
        return $stmt->fetchAll();
    }

    public function obtenerPorRangoFechas($fechaInicio, $fechaFin) {
        $sql = "SELECT cedula, nombre_completo, telefono, tipo_sangre, genero, DATE(fecha_registro) AS fecha_reg
                FROM pacientes
                WHERE DATE(fecha_registro) BETWEEN :inicio AND :fin
                ORDER BY fecha_registro DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':inicio' => $fechaInicio, ':fin' => $fechaFin]);
        return $stmt->fetchAll();
    }
}

$ctrl = new PacientesController();

if ($_SERVER['REQUEST_METHOD'] === 'GET' && ($_GET['accion'] ?? '') === 'buscar') {
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($ctrl->buscarPorCedula($_GET['cedula'] ?? ''));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'registrar_paciente') {
    $ctrl->registrar($_POST);
    header("Location: ../views/pacientes/pacientes.html?ok=1");
    exit;
}