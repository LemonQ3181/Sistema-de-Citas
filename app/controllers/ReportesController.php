<?php
date_default_timezone_set('America/Caracas');
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/PacientesController.php';
require_once __DIR__ . '/CitasController.php';

class ReportesController {
    private $db;
    private $pacientesCtrl;
    private $citasCtrl;

    public function __construct() {
        $this->db = Conexion::conectar();
        $this->pacientesCtrl = new PacientesController();
        $this->citasCtrl = new CitasController();
    }

    private function resolverRangoFechas($periodo, $inicioCustom, $finCustom) {
        $hoy = date('Y-m-d');
        switch ($periodo) {
            case '24h':
                return [date('Y-m-d', strtotime('-1 day')), $hoy];
            case 'semana_actual':
                return [date('Y-m-d', strtotime('monday this week')), $hoy];
            case 'mes_actual':
                return [date('Y-m-01'), $hoy];
            case '3_meses':
                return [date('Y-m-d', strtotime('-3 months')), $hoy];
            case '6_meses':
                return [date('Y-m-d', strtotime('-6 months')), $hoy];
            case '1_ano':
                return [date('Y-m-d', strtotime('-1 year')), $hoy];
            case 'personalizado':
                $inicio = !empty($inicioCustom) ? $inicioCustom : '1900-01-01';
                $fin    = !empty($finCustom) ? $finCustom : $hoy;
                if ($inicio > $fin) {
                    [$inicio, $fin] = [$fin, $inicio];
                }
                return [$inicio, $fin];
            default:
                return [$hoy, $hoy];
        }
    }

    public function procesarReporte($post) {
        $tipo    = $post['tipo_reporte'] ?? '';
        $periodo = $post['periodo_reporte'] ?? '';
        $formato = $post['formato_exportacion'] ?? 'pdf';

        [$fechaInicio, $fechaFin] = $this->resolverRangoFechas(
            $periodo,
            $post['fecha_inicio'] ?? '',
            $post['fecha_fin'] ?? ''
        );

        $registros = [];
        $tituloReporte = '';

        if ($tipo === 'pacientes_nuevos') {
            $tituloReporte = 'REPORTE DE PACIENTES NUEVOS REGISTRADOS';
            $registros = $this->pacientesCtrl->obtenerPorRangoFechas($fechaInicio, $fechaFin);
        } elseif ($tipo === 'citas_atendidas') {
            $tituloReporte = 'REPORTE DE CITAS ATENDIDAS POR ESPECIALIDAD';
            $registros = $this->citasCtrl->obtenerPorEstadoYFechas('Atendida', $fechaInicio, $fechaFin);
        } elseif ($tipo === 'citas_canceladas') {
            $tituloReporte = 'REPORTE DE CITAS CANCELADAS O INASISTENCIAS';
            $registros = $this->citasCtrl->obtenerPorEstadoYFechas('Cancelada', $fechaInicio, $fechaFin);
        }

        // 1. Guardar en la base de datos cada reporte generado
        $sql = "INSERT INTO reportes_generados (tipo_reporte, periodo_reporte, fecha_inicio, fecha_fin, formato_exportacion, total_registros)
                VALUES (:tipo, :periodo, :inicio, :fin, :formato, :total)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':tipo'    => $tipo,
            ':periodo' => $periodo,
            ':inicio'  => $fechaInicio,
            ':fin'     => $fechaFin,
            ':formato' => $formato,
            ':total'   => count($registros),
        ]);

        // 2. Construir líneas de texto con las personas registradas
        $lineas = [];
        $lineas[] = "CLINICA DRA. JULIETH QUINTERO";
        $lineas[] = $tituloReporte;
        $lineas[] = "Periodo consultado: $fechaInicio hasta $fechaFin";
        $lineas[] = "Fecha de emision: " . date('d/m/Y H:i');
        $lineas[] = "Total de registros encontrados: " . count($registros);
        $lineas[] = str_repeat("-", 72);

        if (empty($registros)) {
            $lineas[] = "No se encontraron personas registradas en el rango seleccionado.";
        } else {
            foreach ($registros as $i => $r) {
                $num = $i + 1;
                if ($tipo === 'pacientes_nuevos') {
                    $lineas[] = "$num. {$r['cedula']} | {$r['nombre_completo']} | Tel: {$r['telefono']} | Sangre: {$r['tipo_sangre']} | Reg: {$r['fecha_reg']}";
                } else {
                    $area = strtoupper(str_replace('_', ' ', $r['area_medica']));
                    $lineas[] = "$num. {$r['cedula']} | {$r['nombre_completo']} | Area: $area | Fecha: {$r['fecha']} {$r['hora']} | Estado: {$r['estado']}";
                }
            }
        }

        // 3. Exportar en TXT o PDF
        $nombreArchivo = "reporte_{$tipo}_" . date('Ymd_His');
        if ($formato === 'txt') {
            $this->descargarTXT($nombreArchivo . ".txt", $lineas);
        } else {
            $this->descargarPDF($nombreArchivo . ".pdf", $lineas);
        }
    }

    private function descargarTXT($filename, $lineas) {
        header('Content-Type: text/plain; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        echo implode("\r\n", $lineas);
        exit;
    }

    // Generador PDF 1.4 nativo en PHP (sin dependencias externas)
    private function descargarPDF($filename, $lineas) {
        $limpiar = function($txt) {
            $txt = iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $txt);
            return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $txt);
        };

        $contenido = "BT\n/F1 10 Tf\n40 750 Td\n15 TL\n";
        foreach ($lineas as $idx => $linea) {
            $safe = $limpiar($linea);
            $contenido .= ($idx === 0) ? "($safe) Tj\n" : "T* ($safe) Tj\n";
        }
        $contenido .= "ET";

        $objetos = [];
        $objetos[] = "1 0 obj << /Type /Catalog /Pages 2 0 R >> endobj";
        $objetos[] = "2 0 obj << /Type /Pages /Kids [3 0 R] /Count 1 >> endobj";
        $objetos[] = "3 0 obj << /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >> endobj";
        $objetos[] = "4 0 obj << /Length " . strlen($contenido) . " >> stream\n$contenido\nendstream endobj";
        $objetos[] = "5 0 obj << /Type /Font /Subtype /Type1 /BaseFont /Courier /Encoding /WinAnsiEncoding >> endobj";

        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objetos as $obj) {
            $offsets[] = strlen($pdf);
            $pdf .= $obj . "\n";
        }
        $xrefPos = strlen($pdf);
        $pdf .= "xref\n0 " . (count($objetos) + 1) . "\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i <= count($objetos); $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }
        $pdf .= "trailer << /Size " . (count($objetos) + 1) . " /Root 1 0 R >>\nstartxref\n$xrefPos\n%%EOF";

        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($pdf));
        echo $pdf;
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $controller = new ReportesController();
    $controller->procesarReporte($_POST);
}