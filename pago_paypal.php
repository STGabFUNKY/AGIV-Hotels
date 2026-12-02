
<?php
require_once 'paypal_config.php';
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Pago PayPal - AGIV Hotels</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f6fa;
            margin: 0;
            padding: 30px;
            color: #263247;
        }

        .contenedor {
            max-width: 480px;
            margin: 50px auto;
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 3px 15px #00000015;
        }

        h1 {
            text-align: center;
        }

        .precio {
            text-align: center;
            font-size: 30px;
            font-weight: bold;
            color: #315b91;
            margin: 25px 0;
        }

        #resultado {
            margin-top: 20px;
            text-align: center;
            font-weight: bold;
        }

        a {
            color: #315b91;
        }
    </style>

</head>

<body>

<div class="contenedor">

    <h1>AGIV Hotels</h1>

    <p style="text-align:center">
        Pago de demostración mediante PayPal
    </p>

    <div class="precio">$100.00 MXN</div>

    <div id="paypal-button-container"></div>

    <div id="resultado"></div>

    <p style="text-align:center; margin-top:25px">
        <a href="index.php">Volver al inicio</a>
    </p>

</div>

<script src="https://www.paypal.com/sdk/js?client-id=<?= htmlspecialchars(PAYPAL_CLIENT_ID, ENT_QUOTES, 'UTF-8') ?>&currency=MXN&intent=capture"></script>

<script>

paypal.Buttons({

    createOrder: async function() {

        const respuesta = await fetch('paypal_crear_orden.php', {
            method: 'POST'
        });

        const datos = await respuesta.json();

        if (!respuesta.ok || !datos.id) {
            throw new Error(datos.error || 'No se pudo crear la orden.');
        }

        return datos.id;
    },

    onApprove: async function(data) {

        document.getElementById('resultado').innerText =
            'Procesando pago...';

        const respuesta = await fetch('paypal_capturar_orden.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                orderID: data.orderID
            })
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok) {
            throw new Error(resultado.error || 'No se pudo completar el pago.');
        }

        if (resultado.status === 'COMPLETED') {

            document.getElementById('resultado').innerHTML =
                '¡Pago de prueba completado correctamente!<br><br>' +
                'ID de transacción: ' +
                resultado.purchase_units[0].payments.captures[0].id;

        } else {

            document.getElementById('resultado').innerText =
                'El pago no se completó. Estado: ' + resultado.status;
        }
    },

    onCancel: function() {

        document.getElementById('resultado').innerText =
            'El pago fue cancelado.';
    },

    onError: function(error) {

        console.error(error);

        document.getElementById('resultado').innerText =
            'Ocurrió un error al conectar con PayPal.';
    }

}).render('#paypal-button-container');

</script>

</body>
</html>
