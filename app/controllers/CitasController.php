<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/PacientesController.php';

class CitasController {
    private $db;

    public function __construct() {
        $this->db = Conexion::conectar();
    }

    public function agendar($datos) {
        $pacientesCtrl = new PacientesController();
        $encontrados = $pacientesCtrl->buscarPorCedula($datos['cedula_paciente']);

        if (empty($encontrados)) {
            return false;
        }

        $pacienteId = $encontrados[0]['id'];
        $sql = "INSERT INTO citas (paciente_id, area_medica, fecha, hora, motivo, estado)
                VALUES (:paciente_id, :area_medica, :fecha, :hora, :motivo, 'Programada')";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':paciente_id' => $pacienteId,
            ':area_medica' => $datos['area_medica'],
            ':fecha'       => $datos['fecha'],
            ':hora'        => $datos['hora'],
            ':motivo'      => $datos['motivo'] ?? '',
        ]);
    }

    public function listarRecientes() {
        $sql = "SELECT c.id, c.area_medica, c.fecha, c.hora, c.estado, p.cedula, p.nombre_completo
                FROM citas c
                INNER JOIN pacientes p ON c.paciente_id = p.id
                ORDER BY c.fecha DESC, c.hora ASC LIMIT 20";
        return $this->db->query($sql)->fetchAll();
    }

    public function cambiarEstado($citaId, $nuevoEstado) {
        $stmt = $this->db->prepare("UPDATE citas SET estado = :estado WHERE id = :id");
        return $stmt->execute([':estado' => $nuevoEstado, ':id' => (int) $citaId]);
    }

    public function obtenerPorEstadoYFechas($estado, $fechaInicio, $fechaFin) {
        $sql = "SELECT p.cedula, p.nombre_completo, p.telefono, c.area_medica, c.fecha, c.hora, c.estado
                FROM citas c
                INNER JOIN pacientes p ON c.paciente_id = p.id
                WHERE c.estado = :estado AND c.fecha BETWEEN :inicio AND :fin
                ORDER BY c.area_medica ASC, c.fecha DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':estado' => $estado,
            ':inicio' => $fechaInicio,
            ':fin'    => $fechaFin
        ]);
        return $stmt->fetchAll();
    }
}

$ctrl = new CitasController();

if ($_SERVER['REQUEST_METHOD'] === 'GET' && ($_GET['accion'] ?? '') === 'listar') {
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($ctrl->listarRecientes());
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'agendar_cita') {
        $exito = $ctrl->agendar($_POST);
        $param = $exito ? 'ok=1' : 'error=paciente_no_existe';
        header("Location: ../views/citas/citas.html?$param");
        exit;
    }

    if ($accion === 'cambiar_estado') {
        $ctrl->cambiarEstado($_POST['id'] ?? 0, $_POST['estado'] ?? 'Programada');
        header("Location: ../views/citas/citas.html");
        exit;
    }
}