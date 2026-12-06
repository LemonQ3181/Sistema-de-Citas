<?php
date_default_timezone_set('America/Caracas');

define('DB_HOST', 'localhost');
define('DB_NAME', 'clinica_julieth_quintero');
define('DB_USER', 'root');
define('DB_PASS', '');

class Conexion {
    public static function conectar() {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
            $opciones = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];
            return new PDO($dsn, DB_USER, DB_PASS, $opciones);
        } catch (PDOException $e) {
            die("Error de conexión a la base de datos: " . $e->getMessage());
        }
    }
}

$pdo = Conexion::conectar();