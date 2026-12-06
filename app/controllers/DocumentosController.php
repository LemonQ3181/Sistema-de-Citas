<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/PacientesController.php';

class DocumentosController {
    private $db;

    public function __construct() {
        $this->db = Conexion::conectar();
    }

    public function emitir($datos) {
        $pacientesCtrl = new PacientesController();
        $encontrados = $pacientesCtrl->buscarPorCedula($datos['buscar_paciente'] ?? '');
        if (empty($encontrados)) {
            return false;
        }

        $sql = "INSERT INTO documentos (paciente_id, tipo_documento, diagnostico, dias_reposo, fecha_inicio, fecha_fin, observaciones)
                VALUES (:paciente_id, :tipo_documento, :diagnostico, :dias_reposo, :fecha_inicio, :fecha_fin, :observaciones)";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':paciente_id'    => $encontrados[0]['id'],
            ':tipo_documento' => $datos['tipo_documento'],
            ':diagnostico'    => $datos['diagnostico'],
            ':dias_reposo'    => !empty($datos['dias_reposo']) ? (int) $datos['dias_reposo'] : null,
            ':fecha_inicio'   => !empty($datos['fecha_inicio']) ? $datos['fecha_inicio'] : null,
            ':fecha_fin'      => !empty($datos['fecha_fin']) ? $datos['fecha_fin'] : null,
            ':observaciones'  => $datos['observaciones'] ?? '',
        ]);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ctrl = new DocumentosController();
    $ctrl->emitir($_POST);
    header("Location: ../views/documentos/documentos.html?ok=1");
    exit;
}