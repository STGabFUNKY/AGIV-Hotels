<?php

error_log("AGIV DEBUG: Ejecutando confirmar_reserva.php");

if (headers_sent($archivo, $linea)) {
    error_log("AGIV DEBUG: La salida comenzó en $archivo, línea $linea");
} else {
    error_log("AGIV DEBUG: Todavía no se ha enviado ninguna salida");
}

session_start();

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/paypal_config.php';



$status_color = "#b01c44";
$mensaje = "";
$exito = false;
$pago_pendiente = false;

$noches = 0;
$total = 0;
$f_in = '';
$f_out = '';
$id_hab = 0;

// Mostrar la confirmación después de completar el pago.
if (
    isset($_GET['pagada']) &&
    $_GET['pagada'] == '1' &&
    isset($_SESSION['reserva_completada'])
) {
    $reserva = $_SESSION['reserva_completada'];

    $id_hab = (int)$reserva['id_hab'];
    $f_in = $reserva['f_in'];
    $f_out = $reserva['f_out'];
    $noches = (int)$reserva['noches'];
    $total = (float)$reserva['total'];

    $mensaje = "¡Reserva y pago confirmados!";
    $exito = true;

} else {

    $id_hab = isset($_POST['id_habitacion'])
        ? (int)$_POST['id_habitacion'] : 0;

    if (!isset($_SESSION['id_cliente'])) {

        $mensaje = "Debes iniciar sesión para realizar una reserva.";

    } elseif ($_SERVER['REQUEST_METHOD'] !== 'POST' || $id_hab <= 0) {

        $mensaje = "No se recibieron los datos de la reservación.";

    } else {

        $id_cliente = (int)$_SESSION['id_cliente'];

        $f_in = $_POST['fecha_check_in'] ?? '';
        $f_out = $_POST['fecha_check_out'] ?? '';

        $fecha1 = DateTime::createFromFormat('!Y-m-d', $f_in);
        $fecha2 = DateTime::createFromFormat('!Y-m-d', $f_out);

        if (
            !$fecha1 ||
            !$fecha2 ||
            $fecha1->format('Y-m-d') !== $f_in ||
            $fecha2->format('Y-m-d') !== $f_out ||
            $f_out <= $f_in
        ) {

            $mensaje = "La fecha de salida debe ser posterior a la de entrada.";

        } else {

            $noches = (int)$fecha1->diff($fecha2)->days;

            // Comprobar disponibilidad.
            $sql_check = "SELECT id_reservacion
                          FROM reservacion
                          WHERE id_habitacion = :id_habitacion
                            AND estado = 'confirmada'
                            AND fecha_check_in < :fecha_salida
                            AND fecha_check_out > :fecha_entrada";

            $stmt_check = $conexion->prepare($sql_check);

            $stmt_check->execute([
                ':id_habitacion' => $id_hab,
                ':fecha_salida' => $f_out,
                ':fecha_entrada' => $f_in
            ]);

            $res_check = $stmt_check->fetch();

            if ($res_check) {

                $mensaje = "Lo sentimos, la habitación ya está ocupada en esas fechas.";

            } else {

                // Obtener precio por noche.
                $stmt_price = $conexion->prepare(
                    'SELECT precio_por_noche
                     FROM habitacion
                     WHERE id_habitacion = :id_habitacion'
                );

                $stmt_price->execute([
                    ':id_habitacion' => $id_hab
                ]);

                $hab = $stmt_price->fetch();

                if (!$hab) {

                    $mensaje = "No se encontró la habitación seleccionada.";

                } else {

                    $total = $noches * (float)$hab['precio_por_noche'];

                    if ($total <= 0) {

                        $mensaje = "El precio de la habitación no es válido.";

                    } else {

                        // Guardar los datos en la sesión.
                        // El importe se calcula en PHP, no en JavaScript.
                        $_SESSION['reserva_pendiente'] = [
                            'id_cliente' => $id_cliente,
                            'id_hab' => $id_hab,
                            'f_in' => $f_in,
                            'f_out' => $f_out,
                            'noches' => $noches,
                            'total' => $total
                        ];

                        $mensaje = "Revisa los datos de tu estancia y realiza el pago.";
                        $pago_pendiente = true;
                    }
                }
            }
        }
    }
}

// Consultar ocupación de la habitación.
$reservas_previas = [];

if ($id_hab > 0) {

    $stmt_monitoreo = $conexion->prepare(
        "SELECT fecha_check_in, fecha_check_out
         FROM reservacion
         WHERE id_habitacion = :id_habitacion
           AND estado = 'confirmada'
         ORDER BY fecha_check_in ASC"
    );

    $stmt_monitoreo->execute([
        ':id_habitacion' => $id_hab
    ]);

    $reservas_previas = $stmt_monitoreo->fetchAll();
}
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Estado de la Reserva | AGIV Hotels</title>

    <?php if ($pago_pendiente): ?>
        <script src="https://www.paypal.com/sdk/js?client-id=<?= htmlspecialchars(PAYPAL_CLIENT_ID, ENT_QUOTES, 'UTF-8') ?>&currency=MXN&intent=capture"></script>
    <?php endif; ?>

    <style>
        body {
            font-family: 'Segoe UI', sans-serif;
            background: #f4f4f4;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            margin: 20px 0;
        }

        .card {
            background: white;
            padding: 40px;
            border-radius: 12px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
            text-align: center;
            max-width: 450px;
            width: 90%;
            margin-bottom: 20px;
        }

        .icon {
            font-size: 50px;
            margin-bottom: 20px;
            color: <?= $exito ? '#27ae60' : '#b01c44' ?>;
        }

        h2 {
            color: #333;
            margin-bottom: 10px;
        }

        .details {
            background: #f9f9f9;
            padding: 15px;
            border-radius: 8px;
            margin: 20px 0;
            border-top: 3px solid <?= $status_color ?>;
        }

        .monitoring-panel {
            background: #fff;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            max-width: 450px;
            width: 90%;
            border-left: 5px solid #333;
        }

        .monitoring-panel h3 {
            margin-top: 0;
            color: #333;
            font-size: 16px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .reserva-item {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px dashed #ddd;
            font-size: 14px;
            color: #555;
        }

        .status-tag {
            color: #b01c44;
            font-weight: bold;
            font-size: 11px;
            background: #ffe6eb;
            padding: 2px 8px;
            border-radius: 10px;
        }

        .btn {
            background: <?= $status_color ?>;
            color: white;
            text-decoration: none;
            padding: 12px 25px;
            border-radius: 5px;
            display: inline-block;
            margin-top: 10px;
        }

        #paypal-button-container {
            margin-top: 20px;
        }

        #resultado-pago {
            margin-top: 15px;
            font-weight: bold;
        }
    </style>
</head>

<body>

<div class="card">

    <div class="icon">
        <?= $exito ? '✔' : ($pago_pendiente ? '●' : '✖') ?>
    </div>

    <h2><?= htmlspecialchars($mensaje) ?></h2>

    <?php if ($pago_pendiente || $exito): ?>

        <div class="details">

            <p><strong>Habitación:</strong> #<?= $id_hab ?></p>

            <p><strong>Check-in:</strong> <?= htmlspecialchars($f_in) ?></p>

            <p><strong>Check-out:</strong> <?= htmlspecialchars($f_out) ?></p>

            <p><strong>Noches:</strong> <?= $noches ?></p>

            <p><strong>Precio total:</strong>
                $<?= number_format($total, 2) ?> MXN
            </p>

            <?php if ($exito): ?>
                <p><strong>Estado:</strong> Pago completado</p>
                <p><strong>Transacción:</strong>
                    <?= htmlspecialchars($reserva['transaccion'] ?? '') ?>
                </p>
            <?php endif; ?>

        </div>

    <?php endif; ?>

    <?php if ($pago_pendiente): ?>

        <h3>Realizar pago con PayPal</h3>

        <div id="paypal-button-container"></div>

        <div id="resultado-pago"></div>

        <script>
        paypal.Buttons({

            createOrder: async function() {

                const respuesta = await fetch('paypal_reserva.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        accion: 'crear'
                    })
                });

                const datos = await respuesta.json();

                if (!respuesta.ok || !datos.id) {
                    throw new Error(datos.error || 'No se pudo crear el pago.');
                }

                return datos.id;
            },

            onApprove: async function(data) {

                document.getElementById('resultado-pago').innerText =
                    'Procesando el pago...';

                const respuesta = await fetch('paypal_reserva.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        accion: 'capturar',
                        orderID: data.orderID
                    })
                });

                const resultado = await respuesta.json();

                if (!respuesta.ok || resultado.status !== 'COMPLETED') {
                    throw new Error(resultado.error || 'El pago no pudo completarse.');
                }

                document.getElementById('resultado-pago').innerText =
                    '¡Pago realizado! Confirmando tu reservación...';

                window.location.href = 'confirmar_reserva.php?pagada=1';
            },

            onCancel: function() {

                document.getElementById('resultado-pago').innerText =
                    'Cancelaste el pago. Tu reservación todavía no está confirmada.';
            },

            onError: function(error) {

                console.error(error);

                document.getElementById('resultado-pago').innerText =
                    error.message || 'Ocurrió un error al conectar con PayPal.';
            }

        }).render('#paypal-button-container');
        </script>

    <?php endif; ?>

    <a href="index.php" class="btn">Volver al inicio</a>

</div>

<div class="monitoring-panel">

    <h3>Ocupación de esta Habitación</h3>

    <?php if (count($reservas_previas) > 0): ?>

        <?php foreach ($reservas_previas as $row): ?>

            <div class="reserva-item">

                <span>
                    Desde: <strong><?= htmlspecialchars($row['fecha_check_in']) ?></strong>
                    al <strong><?= htmlspecialchars($row['fecha_check_out']) ?></strong>
                </span>

                <span class="status-tag">OCUPADO,</span>

            </div>

        <?php endforeach; ?>

    <?php else: ?>

        <p style="font-size:14px;color:#888;">
            No hay reservaciones previas para esta habitación
        </p>

    <?php endif; ?>

    <p style="font-size:11px;color:#999;margin-top:15px;font-style:italic;">
        * Los nombres de los huéspedes no se muestran por privacidad.
    </p>

</div>

</body>
</html>
