
<?php

header('Content-Type: application/json');

require_once 'paypal_config.php';

try {

    $token = obtenerTokenPayPal();

    $orden = responderPayPal(
        'POST',
        '/v2/checkout/orders',
        $token,
        [
            'intent' => 'CAPTURE',
            'purchase_units' => [
                [
                    'description' => 'Reserva de prueba - AGIV Hotels',
                    'amount' => [
                        'currency_code' => 'MXN',
                        'value' => '100.00'
                    ]
                ]
            ]
        ]
    );

    echo json_encode($orden);

} catch (Exception $e) {

    http_response_code(500);

    echo json_encode([
        'error' => $e->getMessage()
    ]);
}
?>
