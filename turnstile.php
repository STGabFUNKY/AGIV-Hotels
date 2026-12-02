<?php

function verificarTurnstile(): bool
{
    $secretKey = getenv('TURNSTILE_SECRET_KEY') ?: '';

    if ($secretKey === '') {
        error_log('AGIV Hotels: falta TURNSTILE_SECRET_KEY.');
        return false;
    }

    $token = $_POST['cf-turnstile-response'] ?? '';

    if (empty($token)) {
        return false;
    }

    $datos = [
        'secret' => $secretKey,
        'response' => $token
    ];

    $ch = curl_init(
        'https://challenges.cloudflare.com/turnstile/v0/siteverify'
    );

    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query($datos),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 10
    ]);

    $respuesta = curl_exec($ch);

    if ($respuesta === false) {
        curl_close($ch);
        return false;
    }

    curl_close($ch);

    $resultado = json_decode($respuesta, true);

    return isset($resultado['success']) && $resultado['success'] === true;
}
?>
