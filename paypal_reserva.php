
<?php
session_start();

header('Content-Type: application/json');

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/paypal_config.php';
require_once __DIR__ . '/enviar_correo.php';

try {

    $entrada = json_decode(file_get_contents('php://input'), true);
    $accion = $entrada['accion'] ?? '';

    if (!isset($_SESSION['reserva_pendiente'])) {
        throw new Exception('No hay una reservación pendiente.');
    }

    $reserva = $_SESSION['reserva_pendiente'];
    $token = obtenerTokenPayPal();

    // CREAR ORDEN DE PAGO
    if ($accion === 'crear') {

        $total = number_format((float)$reserva['total'], 2, '.', '');

        $orden = responderPayPal(
            'POST',
            '/v2/checkout/orders',
            $token,
            [
                'intent' => 'CAPTURE',
                'purchase_units' => [
                    [
                        'description' => 'Reserva de habitación AGIV Hotels',
                        'amount' => [
                            'currency_code' => 'MXN',
                            'value' => $total
                        ]
                    ]
                ]
            ]
        );

        $_SESSION['paypal_order_id'] = $orden['id'];

        echo json_encode([
            'id' => $orden['id']
        ]);

    }

    // CAPTURAR PAGO Y REGISTRAR RESERVA
    elseif ($accion === 'capturar') {

        $orderID = $entrada['orderID'] ?? '';

        if (
            empty($orderID) ||
            empty($_SESSION['paypal_order_id']) ||
            $orderID !== $_SESSION['paypal_order_id']
        ) {
            throw new Exception('La orden de PayPal no es válida.');
        }

        $pago = responderPayPal(
            'POST',
            '/v2/checkout/orders/' . rawurlencode($orderID) . '/capture',
            $token
        );

        if (($pago['status'] ?? '') !== 'COMPLETED') {
            throw new Exception('PayPal no confirmó el pago.');
        }

        $captura = $pago['purchase_units'][0]['payments']['captures'][0] ?? [];
        $importe = $captura['amount']['value'] ?? '';
        $moneda = $captura['amount']['currency_code'] ?? '';

        $totalEsperado = number_format((float)$reserva['total'], 2, '.', '');

        if ($moneda !== 'MXN' || $importe !== $totalEsperado) {
            throw new Exception('El importe confirmado no coincide con la reservación.');
        }

        // COMPROBAR DISPONIBILIDAD Y REGISTRAR RESERVACIÓN
        $conexion->beginTransaction();

        $sql_check = "SELECT id_reservacion
                      FROM reservacion
                      WHERE id_habitacion = :id_habitacion
                        AND estado = 'confirmada'
                        AND fecha_check_in < :fecha_salida
                        AND fecha_check_out > :fecha_entrada";

        $stmt_check = $conexion->prepare($sql_check);

        $stmt_check->execute([
            ':id_habitacion' => $reserva['id_hab'],
            ':fecha_salida' => $reserva['f_out'],
            ':fecha_entrada' => $reserva['f_in']
        ]);

        if ($stmt_check->fetch()) {
            $conexion->rollBack();
            throw new Exception('La habitación ya no está disponible para esas fechas.');
        }

        // INSERTAR RESERVACIÓN
        $sql_ins = "INSERT INTO reservacion
                    (id_cliente, id_habitacion, fecha_check_in,
                     fecha_check_out, total_pagado, estado)
                    VALUES
                    (:id_cliente, :id_habitacion, :fecha_entrada,
                     :fecha_salida, :total, 'confirmada')";

        $stmt_ins = $conexion->prepare($sql_ins);

        $stmt_ins->execute([
            ':id_cliente' => $reserva['id_cliente'],
            ':id_habitacion' => $reserva['id_hab'],
            ':fecha_entrada' => $reserva['f_in'],
            ':fecha_salida' => $reserva['f_out'],
            ':total' => $reserva['total']
        ]);

        $conexion->commit();

        // GUARDAR CONFIRMACIÓN EN LA SESIÓN
        $_SESSION['reserva_completada'] = $reserva;
        $_SESSION['reserva_completada']['transaccion'] =
            $captura['id'] ?? $orderID;

        // Evitar que se vuelva a procesar esta reservación.
        unset($_SESSION['reserva_pendiente']);
        unset($_SESSION['paypal_order_id']);

        // ==========================================
        // ENVIAR CORREO DE CONFIRMACIÓN CON BREVO
        // ==========================================

        $correoEnviado = false;

        try {

            // Obtener información del cliente.
            $sql_cliente = "SELECT nombre, apellidos, email
                            FROM cliente
                            WHERE id_cliente = :id_cliente";

            $stmt_cliente = $conexion->prepare($sql_cliente);

            $stmt_cliente->execute([
                ':id_cliente' => $reserva['id_cliente']
            ]);

            $cliente = $stmt_cliente->fetch();

            // Obtener habitación y hotel.
            $sql_habitacion = "SELECT
                                h.numero_habitacion,
                                h.tipo,
                                ho.nombre AS hotel
                               FROM habitacion h
                               LEFT JOIN hotel ho
                               ON h.id_hotel = ho.id_hotel
                               WHERE h.id_habitacion = :id_habitacion";

            $stmt_habitacion = $conexion->prepare($sql_habitacion);

            $stmt_habitacion->execute([
                ':id_habitacion' => $reserva['id_hab']
            ]);

            $habitacion = $stmt_habitacion->fetch();

            if (
                $cliente &&
                $habitacion &&
                filter_var($cliente['email'], FILTER_VALIDATE_EMAIL)
            ) {

                $nombreCompleto = trim(
                    $cliente['nombre'] . ' ' . $cliente['apellidos']
                );

                $descripcionHabitacion =
                    'Habitación ' . $habitacion['numero_habitacion'] .
                    ' (' . $habitacion['tipo'] . ')' .
                    ($habitacion['hotel']
                        ? ' - ' . $habitacion['hotel']
                        : '');

                $correoEnviado = enviarCorreoConfirmacion(
                    $cliente['email'],
                    $nombreCompleto,
                    $descripcionHabitacion,
                    $reserva['f_in'],
                    $reserva['f_out'],
                    $reserva['noches'],
                    $reserva['total']
                );

            } else {
                error_log('Brevo: no se encontraron datos válidos del cliente o habitación.');
            }

        } catch (Throwable $errorCorreo) {
            // Un error de correo no cancela una reservación ya pagada.
            error_log('Error preparando correo de confirmación: ' . $errorCorreo->getMessage());
        }

        echo json_encode([
            'status' => 'COMPLETED',
            'transaccion' => $captura['id'] ?? $orderID,
            'correo_enviado' => $correoEnviado
        ]);

    } else {
        throw new Exception('Acción no válida.');
    }

} catch (Throwable $e) {

    if (isset($conexion) && $conexion->inTransaction()) {
        $conexion->rollBack();
    }

    http_response_code(500);

    echo json_encode([
        'error' => $e->getMessage()
    ]);
}
?>
