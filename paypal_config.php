<?php
// paypal_config.php
// Configuración de PayPal Sandbox para AGIV Hotels

define('PAYPAL_CLIENT_ID', getenv('PAYPAL_CLIENT_ID') ?: '');
define('PAYPAL_SECRET', getenv('PAYPAL_SECRET') ?: '');

define('PAYPAL_API', getenv('PAYPAL_API') ?: 'https://api-m.sandbox.paypal.com');

function obtenerTokenPayPal() {

    $curl = curl_init();

    curl_setopt_array($curl, [
        CURLOPT_URL => PAYPAL_API . '/v1/oauth2/token',
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_USERPWD => PAYPAL_CLIENT_ID . ':' . PAYPAL_SECRET,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => 'grant_type=client_credentials',
        CURLOPT_HTTPHEADER => [
            'Accept: application/json',
            'Accept-Language: es_MX'
        ]
    ]);

    $respuesta = curl_exec($curl);
    $codigo = curl_getinfo($curl, CURLINFO_HTTP_CODE);

    if ($respuesta === false) {
        $error = curl_error($curl);
        curl_close($curl);
        throw new Exception($error);
    }

    curl_close($curl);

    $datos = json_decode($respuesta, true);

    if ($codigo !== 200 || empty($datos['access_token'])) {
        throw new Exception('No se pudo autenticar con PayPal.');
    }

    return $datos['access_token'];
}

function responderPayPal($metodo, $ruta, $token, $datos = null) {

    $curl = curl_init();

    $opciones = [
        CURLOPT_URL => PAYPAL_API . $ruta,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => $metodo,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $token
        ]
    ];

    if ($datos !== null) {
        $opciones[CURLOPT_POSTFIELDS] = json_encode($datos);
    }

    curl_setopt_array($curl, $opciones);

    $respuesta = curl_exec($curl);
    $codigo = curl_getinfo($curl, CURLINFO_HTTP_CODE);

    if ($respuesta === false) {
        $error = curl_error($curl);
        curl_close($curl);
        throw new Exception($error);
    }

    curl_close($curl);

    $resultado = json_decode($respuesta, true);

    if ($codigo < 200 || $codigo >= 300) {
        $mensaje = $resultado['message'] ?? 'Error en PayPal';
        throw new Exception($mensaje);
    }

    return $resultado;
}
?>