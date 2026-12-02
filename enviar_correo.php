
<?php

require_once __DIR__ . '/brevo_config.php';

function enviarCorreoConfirmacion(
    $destinatario,
    $nombre,
    $habitacion,
    $entrada,
    $salida,
    $noches,
    $total
) {
    $nombre = htmlspecialchars($nombre, ENT_QUOTES, 'UTF-8');
    $habitacion = htmlspecialchars($habitacion, ENT_QUOTES, 'UTF-8');
    $entrada = htmlspecialchars($entrada, ENT_QUOTES, 'UTF-8');
    $salida = htmlspecialchars($salida, ENT_QUOTES, 'UTF-8');

    $datos = [
        'sender' => [
            'name' => BREVO_NOMBRE,
            'email' => BREVO_REMITENTE
        ],
        'to' => [
            [
                'email' => $destinatario,
                'name' => $nombre
            ]
        ],
        'subject' => 'Confirmación de reservación - AGIV Hotels',
        'htmlContent' => "
            <div style='font-family:Arial,sans-serif;max-width:600px;margin:auto;padding:25px;border:1px solid #ddd;border-radius:10px;'>
                <h2 style='color:#b01c44;'>¡Tu reservación está confirmada!</h2>
                <p>Hola <strong>$nombre</strong>, hemos recibido correctamente tu pago.</p>
                <h3>Detalles de tu reservación</h3>
                <p><strong>Habitación:</strong> $habitacion</p>
                <p><strong>Entrada:</strong> $entrada</p>
                <p><strong>Salida:</strong> $salida</p>
                <p><strong>Noches:</strong> $noches</p>
                <p><strong>Total pagado:</strong> $" . number_format((float)$total, 2) . " MXN</p>
                <hr>
                <p>Gracias por elegir AGIV Hotels.</p>
            </div>
        "
    ];

    $ch = curl_init('https://api.brevo.com/v3/smtp/email');

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => [
            'accept: application/json',
            'api-key: ' . BREVO_API_KEY,
            'content-type: application/json'
        ],
        CURLOPT_POSTFIELDS => json_encode($datos),
        CURLOPT_TIMEOUT => 20
    ]);

    $respuesta = curl_exec($ch);
    $codigo = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);

    curl_close($ch);

    if ($respuesta === false || $codigo < 200 || $codigo >= 300) {
        error_log("Error enviando correo Brevo. HTTP: $codigo. Error: $error. Respuesta: $respuesta");
        return false;
    }

    return true;
}
