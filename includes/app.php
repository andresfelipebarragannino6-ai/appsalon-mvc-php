<?php 

use Model\ActiveRecord;
require __DIR__ . '/../vendor/autoload.php';
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__);
$dotenv->safeLoad();

require __DIR__ . '/funciones.php';
require __DIR__ . '/database.php';


// Zona horaria: evita que date('Y-m-d') cambie de día por la zona configurada en php.ini
date_default_timezone_set('America/Bogota');

// Conectarnos a la base de datos

ActiveRecord::setDB($db);