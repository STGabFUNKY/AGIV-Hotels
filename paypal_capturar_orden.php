
<?php

header('Content-Type: application/json');

require_once 'paypal_config.php';

try {

    $entrada = json_decode(file_get_contents('php://input'), true);

    $orderID = $entrada['orderID'] ?? '';

    if (!$orderID) {
        throw new Exception('No se recibió el identificador de la orden.');
    }

    $token = obtenerTokenPayPal();

    $resultado = responderPayPal(
        'POST',
        '/v2/checkout/orders/' . rawurlencode($orderID) . '/capture',
        $token
    );

    echo json_encode($resultado);

} catch (Exception $e) {

    http_response_code(500);

    echo json_encode([
        'error' => $e->getMessage()
    ]);
}
?>
