<?php

// Conexión a la base de datos activada (el modelo Usuario la necesita).
// Ajusta usuario, contraseña y nombre de la base de datos si es necesario.
$conectarBD = true;

$db = null;

if ($conectarBD) {
    try {
        $db = mysqli_connect($_ENV['DB_HOST'], $_ENV['DB_USER'], $_ENV['DB_PASS'], $_ENV['DB_NAME']);
        $db->set_charset('utf8');
    } catch (mysqli_sql_exception $e) {
        echo "Error: No se pudo conectar a MySQL.<br>";
        echo "errno de depuración: " . mysqli_connect_errno() . "<br>";
        echo "error de depuración: " . mysqli_connect_error();
        exit;
    }
}
