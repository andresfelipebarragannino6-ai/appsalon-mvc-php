<?php

namespace Controllers;

use Model\Cita;
use Model\CitaServicio;
use Model\Servicio;

class APIController {
    public static function index() {
        $servicio = Servicio::all();
        header('Content-Type: application/json');
        echo json_encode($servicio);
    }

    public static function guardar() {

        header('Content-Type: application/json');

        // Solo un usuario autenticado puede reservar y la cita siempre queda a su nombre
        if(!isset($_SESSION['login'])) {
            echo json_encode(['resultado' => false, 'mensaje' => 'Debes iniciar sesión para reservar una cita']);
            return;
        }
        $_POST['usuarioId'] = $_SESSION['id'];
        // Siempre es una cita nueva: un id enviado desde fuera sobrescribiría la cita de otra persona
        unset($_POST['id']);

        // Validar los datos antes de guardar nada (evita citas incompletas o huérfanas)
        $fecha = $_POST['fecha'] ?? '';
        $hora = $_POST['hora'] ?? '';
        $fechaValida = \DateTime::createFromFormat('Y-m-d', $fecha);
        $horaValida = \DateTime::createFromFormat('H:i', $hora);

        $idServicios = array_filter(explode(",", $_POST['servicios'] ?? ''), fn($idServicio) => $idServicio !== '');
        $idServicios = array_unique($idServicios);

        $datosValidos = $fechaValida && $fechaValida->format('Y-m-d') === $fecha
            && $horaValida && $horaValida->format('H:i') === $hora
            && count($idServicios) > 0;

        // Las mismas reglas del formulario: desde mañana, de lunes a viernes y entre las 7 y las 22 horas
        if($datosValidos) {
            $datosValidos = $fecha >= date('Y-m-d', strtotime('+1 day'))
                && $fechaValida->format('N') < 6
                && (int) $horaValida->format('H') >= 7
                && (int) $horaValida->format('H') <= 22;
        }

        if($datosValidos) {
            foreach($idServicios as $idServicio) {
                if(!ctype_digit($idServicio) || !Servicio::find($idServicio)) {
                    $datosValidos = false;
                    break;
                }
            }

            // "1" y "01" son el mismo servicio: se normaliza para no guardarlo dos veces en la misma cita
            if($datosValidos) {
                $idServicios = array_unique(array_map('intval', $idServicios));
            }
        }

        if(!$datosValidos) {
            echo json_encode(['resultado' => false, 'mensaje' => 'Los datos de la cita no son válidos']);
            return;
        }

        $id = null;

        try {
            // Almacena la Cita y devuelve el id
            $cita = new Cita($_POST);
            $resultado = $cita -> guardar();

            // Si la cita no se pudo guardar no se almacenan los servicios
            if(!$resultado['resultado']) {
                echo json_encode(['resultado' => false, 'mensaje' => 'No se pudo guardar la cita']);
                return;
            }

            $id = $resultado['id'];

            // Almacena la Cita y el Servicio

            // Almacena los Servicios con el ID de la Cita
            foreach($idServicios as $idServicio) {
                $args = [
                    'citaId' => $id,
                    'servicioId' => $idServicio
                ];
                $citaServicio = new CitaServicio($args);
                $citaServicio->guardar();
            }
        } catch (\mysqli_sql_exception $e) {
            // Si la cita ya se había creado, se elimina junto con los servicios que alcanzaron a guardarse
            // (primero los servicios: la cita no se puede borrar mientras tenga servicios asociados)
            if($id) {
                try {
                    $serviciosGuardados = CitaServicio::SQL("SELECT * FROM citasservicios WHERE citaId = '" . (int) $id . "'");
                    foreach($serviciosGuardados as $servicioGuardado) {
                        $servicioGuardado->eliminar();
                    }
                    $citaIncompleta = Cita::find($id);
                    if($citaIncompleta) {
                        $citaIncompleta->eliminar();
                    }
                } catch (\mysqli_sql_exception $e2) {
                    // Sin acción: se responde igualmente con el error original
                }
            }
            // mysqli lanza excepción ante un error de BD: se responde en JSON para que el front muestre el error
            error_log('AppSalon guardar cita: ' . $e->getMessage());
            $detalle = (($_ENV['APP_DEBUG'] ?? '') === 'true') ? ': ' . $e->getMessage() : '';
            echo json_encode(['resultado' => false, 'mensaje' => 'No se pudo guardar la cita' . $detalle]);
            return;
        }

        echo json_encode(['resultado' => $resultado]);
    }

    public static function eliminar() {
        // Solo el administrador puede eliminar citas
        isAdmin();

        if($_SERVER['REQUEST_METHOD'] ===  'POST'){
            $id = $_POST['id'] ?? '';

            $cita = Cita::find($id);
            // Si la cita ya fue eliminada (doble clic u otra pestaña) no hay nada que borrar
            if($cita) {
                // Primero se eliminan los servicios de la cita para no dejar registros huérfanos
                $serviciosCita = CitaServicio::SQL("SELECT * FROM citasservicios WHERE citaId = '" . (int) $cita->id . "'");
                foreach($serviciosCita as $servicioCita) {
                    $servicioCita->eliminar();
                }
                $cita->eliminar();
            }

            header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? '/admin'));
            exit;
        }
    }
}
