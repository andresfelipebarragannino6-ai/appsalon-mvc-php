<?php

function debuguear($variable) : string {
    echo "<pre>";
    var_dump($variable);
    echo "</pre>";
    exit;
}

// Escapa / Sanitizar el HTML
function s($html) : string {
    $s = htmlspecialchars($html);
    return $s;
}

// Ruta de un archivo local de /public (CSS, JS, fuentes) con su fecha de modificación como versión,
// así el navegador descarga de nuevo el archivo cuando se genera un build nuevo
function asset(string $ruta) : string {
    $archivo = __DIR__ . '/../public' . $ruta;
    return is_file($archivo) ? $ruta . '?v=' . filemtime($archivo) : $ruta;
}

function esUltimo(String $actual,String $proximo): bool{
    if($actual !== $proximo){
        return true;
    }

    return false;
}

// Función que revisa que el usuario este autenticado

function isAuth() : void {
    if(!isset($_SESSION['login'])){
        header('Location: /');
        exit;
    }
}

function isAdmin() : void {
    if(!isset($_SESSION['admin'])){
        header('Location: /');
        exit;
    }
}