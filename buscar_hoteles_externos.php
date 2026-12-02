
<?php
require_once 'geoapify_config.php';

function consultarGeoapify($url) {
    if (!function_exists('curl_init')) {
        throw new Exception('La extensión cURL de PHP no está habilitada.');
    }

    $curl = curl_init($url);

    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_SSL_VERIFYPEER => true
    ]);

    $respuesta = curl_exec($curl);
    $error = curl_error($curl);
    $codigo = curl_getinfo($curl, CURLINFO_HTTP_CODE);

    curl_close($curl);

    if ($respuesta === false) {
        throw new Exception('Error de conexión: ' . $error);
    }

    $datos = json_decode($respuesta, true);

    if ($codigo !== 200) {
        $mensaje = $datos['message'] ?? 'No se pudo consultar Geoapify.';
        throw new Exception($mensaje . ' (HTTP ' . $codigo . ')');
    }

    return $datos;
}

$ciudad = trim($_GET['ciudad'] ?? '');
$hoteles = [];
$error = '';

if ($ciudad !== '') {
    try {
        // 1. Obtener las coordenadas de la ciudad
        $urlGeo = 'https://api.geoapify.com/v1/geocode/search?' .
            http_build_query([
                'text' => $ciudad . ', México',
                'format' => 'json',
                'limit' => 1,
                'lang' => 'es',
                'apiKey' => GEOAPIFY_API_KEY
            ]);

        $ubicacion = consultarGeoapify($urlGeo);

        if (empty($ubicacion['results'])) {
            throw new Exception('No encontramos esa ciudad. Intenta con otro nombre.');
        }

        $lat = $ubicacion['results'][0]['lat'];
        $lon = $ubicacion['results'][0]['lon'];

        // 2. Buscar hoteles alrededor de esa ciudad
        $urlHoteles = 'https://api.geoapify.com/v2/places?' .
            http_build_query([
                'categories' => 'accommodation.hotel',
                'filter' => "circle:$lon,$lat,10000",
                'bias' => "proximity:$lon,$lat",
                'limit' => 20,
                'lang' => 'es',
                'apiKey' => GEOAPIFY_API_KEY
            ]);

        $resultado = consultarGeoapify($urlHoteles);
        $hoteles = $resultado['features'] ?? [];

    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buscar hoteles externos - AGIV Hotels</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f6fa;
            margin: 0;
            padding: 30px;
            color: #263247;
        }

        .contenedor {
            max-width: 950px;
            margin: auto;
        }

        h1 {
            text-align: center;
        }

        form {
            display: flex;
            gap: 10px;
            margin: 25px 0;
        }

        input {
            flex: 1;
            padding: 13px;
            border: 1px solid #ccc;
            border-radius: 8px;
        }

        button {
            padding: 13px 20px;
            border: none;
            border-radius: 8px;
            background: #315b91;
            color: white;
            cursor: pointer;
        }

        .hotel {
            background: white;
            padding: 18px;
            margin: 15px 0;
            border-radius: 10px;
            box-shadow: 0 2px 8px #00000012;
        }

        .hotel h3 {
            margin-top: 0;
            color: #315b91;
        }

        a {
            color: #315b91;
        }

        .error {
            background: #ffe5e5;
            padding: 12px;
            border-radius: 8px;
            color: #a00000;
        }

        .aviso {
            color: #666;
            font-size: 13px;
        }
    </style>
</head>

<body>
<div class="contenedor">

    <h1>Buscar hoteles</h1>
    <p>Consulta alojamientos registrados en Geoapify.</p>

    <form method="GET">
        <input
            type="text"
            name="ciudad"
            placeholder="Ejemplo: Lázaro Cárdenas"
            value="<?= htmlspecialchars($ciudad) ?>"
            required
        >
        <button type="submit">Buscar hoteles</button>
    </form>

    <?php if ($error): ?>
        <p class="error"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <?php if ($ciudad !== '' && !$error): ?>

        <h2>Resultados para <?= htmlspecialchars($ciudad) ?></h2>

        <?php if (empty($hoteles)): ?>
            <p>No se encontraron hoteles en esa zona.</p>
        <?php endif; ?>

        <?php foreach ($hoteles as $hotel): 
            $datos = $hotel['properties'] ?? [];
            $nombre = $datos['name'] ?? 'Hotel sin nombre registrado';
            $direccion = $datos['formatted'] ?? 'Dirección no disponible';
            $latHotel = $datos['lat'] ?? null;
            $lonHotel = $datos['lon'] ?? null;
        ?>

            <div class="hotel">
                <h3><?= htmlspecialchars($nombre) ?></h3>

                <p>
                    <strong>Dirección:</strong>
                    <?= htmlspecialchars($direccion) ?>
                </p>

                <?php if ($latHotel !== null && $lonHotel !== null): ?>
                    <a
                        href="https://www.google.com/maps?q=<?= urlencode($latHotel . ',' . $lonHotel) ?>"
                        target="_blank"
                        rel="noopener"
                    >
                        Ver ubicación en el mapa
                    </a>
                <?php endif; ?>
            </div>

        <?php endforeach; ?>

    <?php endif; ?>

    <p class="aviso">
        
        <a href="https://www.geoapify.com/" target="_blank" rel="noopener">
         
        </a>.
    </p>

    <a href="index.php">Volver al inicio</a>

</div>
</body>
</html>
