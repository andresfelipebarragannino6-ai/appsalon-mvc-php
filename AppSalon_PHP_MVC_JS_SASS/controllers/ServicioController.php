<?php

namespace Controllers;

use MVC\Router;
use Model\Servicio;

class ServicioController {
    public static function index(Router $router){

        if(session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        isAdmin();

        $servicios = Servicio::all();

        $router->render('servicios/index', [
            'nombre' => $_SESSION['nombre'],
            'servicios' => $servicios
        ]);
    }

    public static function crear(Router $router){

        if(session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        isAdmin();       

        $servicio = new Servicio;
        $alertas = [];

        if($_SERVER['REQUEST_METHOD'] === 'POST'){
            $servicio->sincronizar($_POST);

            $alertas = $servicio->validar();

            if(empty($alertas)) {
                $servicio->guardar();
                header('Location: /servicios');
                exit;
            }
        }

        $router->render('servicios/crear', [
            'nombre' => $_SESSION['nombre'],
            'servicio' => $servicio,
            'alertas' => $alertas
        ]);
    }

    public static function actualizar(Router $router){

        if(session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        isAdmin();

        $id = $_GET['id'] ?? '';
        if(!is_numeric($id)) {
            header('Location: /servicios');
            exit;
        }

        $servicio = Servicio::find($id);
        // Si el servicio no existe no hay nada que actualizar
        if(!$servicio) {
            header('Location: /servicios');
            exit;
        }
        $alertas = [];

        if($_SERVER['REQUEST_METHOD'] === 'POST'){
            $servicio->sincronizar($_POST);

            $alertas = $servicio->validar();

            if(empty($alertas)) {
                $servicio->guardar();
                header('Location: /servicios');
                exit;
            }
        }

        $router->render('servicios/actualizar', [
            'nombre' => $_SESSION['nombre'],
            'servicio' => $servicio,
            'alertas' => $alertas
        ]);
    }

    public static function eliminar(Router $router){

        if(session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        isAdmin();

        if($_SERVER['REQUEST_METHOD'] === 'POST'){
           $id = $_POST['id'] ?? '';
           $servicio = Servicio::find($id);
           // Si el servicio ya no existe o está asociado a citas, no se puede eliminar
           if($servicio) {
               try {
                   $servicio->eliminar();
               } catch (\mysqli_sql_exception $e) {
                   // Sin acción: el servicio se conserva y se vuelve al listado
               }
           }
           header('Location: /servicios');
           exit;
        }
    }
}