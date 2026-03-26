<?php
// Configura tus credenciales de BD aquí.
// RECOMENDADO: crea un usuario con permisos mínimos (solo SELECT) para este dashboard.
/*
$host = "srv465.hstgr.io";
$db   = "u777467137_forms_ia";
$user = "u777467137_fredanampa";
$pass = "Devioz10##";
*/
$host = '1_contenedor_mariadb'; 
$user = 'root';
$pass = 'root';
$db   = 'maria_nombre_base_de_datos';

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    http_response_code(500);
    die(json_encode(["error" => "Error de conexión a la base de datos"]));
}

$conn->set_charset("utf8");
