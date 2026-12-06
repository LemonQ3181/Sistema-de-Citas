<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/PacientesController.php';

class HistorialesController {
    private $db;

    public function __construct() {
        $this->db = Conexion::conectar();
    }

    public function guardarEvolucion($datos) {
        $pacientesCtrl = new PacientesController();
        $encontrados = $pacientesCtrl->buscarPorCedula($datos['cedula_paciente'] ?? '');
        if (empty($encontrados)) {
            return false;
        }

        $sql = "INSERT INTO historiales (paciente_id, fecha_consulta, servicio_area, motivo_consulta, diagnostico, tratamiento_plan)
                VALUES (:paciente_id, :fecha_consulta, :servicio_area, :motivo_consulta, :diagnostico, :tratamiento_plan)";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':paciente_id'      => $encontrados[0]['id'],
            ':fecha_consulta'   => $datos['fecha_consulta'],
            ':servicio_area'    => $datos['servicio_area'],
            ':motivo_consulta'  => $datos['motivo_consulta'],
            ':diagnostico'      => $datos['diagnostico'],
            ':tratamiento_plan' => $datos['tratamiento_plan'] ?? '',
        ]);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ctrl = new HistorialesController();
    $ctrl->guardarEvolucion($_POST);
    header("Location: ../views/historiales/historiales.html?ok=1");
    exit;
}