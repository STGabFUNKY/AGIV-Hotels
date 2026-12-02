<?php
require_once __DIR__ . '/turnstile.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verificarTurnstile()) {
        die('Verificacion de seguridad fallida. Regresa al formulario e intenta nuevamente.');
    }
}

session_start();
require_once __DIR__ . '/config.php'; // Aqui se conecta PHP con PostgreSQL en Supabase.

// Variables de control del mensaje original.
$mensaje = "";
$sub_mensaje = "";
$exito = false;
$color_leonardo = "#b01c44";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $mail = trim($_POST['email'] ?? '');
    $pass_input = $_POST['password'] ?? '';

    // Aqui se busca al usuario por correo mediante una consulta preparada de PDO.
    $stmt = $conexion->prepare('SELECT id_cliente, nombre, "contraseña_hash" FROM cliente WHERE email = :email');
    $stmt->execute([':email' => $mail]);
    $usuario = $stmt->fetch();

    if ($usuario) {
        // Aqui password_verify comprueba los hashes bcrypt que ya estaban guardados en MySQL.
        if (password_verify($pass_input, $usuario['contraseña_hash'])) {
            // Aqui se renueva el identificador de sesion despues de iniciar correctamente.
            session_regenerate_id(true);
            $_SESSION['id_cliente'] = (int)$usuario['id_cliente'];
            $_SESSION['nombre'] = $usuario['nombre'];

            $mensaje = "¡Hola de nuevo, " . htmlspecialchars($usuario['nombre'], ENT_QUOTES, 'UTF-8') . "!";
            $sub_mensaje = "Estamos preparando tu sesión. Serás redirigido en un momento...";
            $exito = true;
            header("Refresh: 3; URL=index.php");
        } else {
            $mensaje = "Acceso denegado";
            $sub_mensaje = "La contraseña que ingresaste no es correcta.";
        }
    } else {
        $mensaje = "Usuario no encontrado";
        $sub_mensaje = "Este correo electrónico no está registrado en nuestro sistema.";
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Acceso Clientes | AGIV Hotels</title>
    <style>
        body { font-family: 'Segoe UI', sans-serif; background: #222; display: flex; align-items: center; justify-content: center; height: 100vh; margin: 0; }
        .card { background: white; padding: 40px; border-radius: 12px; box-shadow: 0 15px 35px rgba(0,0,0,0.5); text-align: center; max-width: 400px; width: 90%; }
        .icon { font-size: 50px; margin-bottom: 20px; color: <?= $exito ? '#27ae60' : '#b01c44' ?>; }
        h2 { color: #333; margin: 0; font-family: 'Georgia', serif; }
        p { color: #666; margin: 15px 0 25px; font-size: 0.95em; }
        .loader { 
            border: 4px solid #f3f3f3; border-top: 4px solid <?= $color_leonardo ?>; 
            border-radius: 50%; width: 30px; height: 30px; animation: spin 1s linear infinite; 
            display: <?= $exito ? 'inline-block' : 'none' ?>; margin-top: 10px;
        }
        @keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
        .btn { background: <?= $color_leonardo ?>; color: white; text-decoration: none; padding: 12px 25px; border-radius: 5px; font-weight: bold; }
    </style>
</head>
<body>

<div class="card">
    <div class="icon"><?= $exito ? '🔓' : '🔒' ?></div>
    <h2><?= $mensaje ?></h2>
    <p><?= $sub_mensaje ?></p>
    
    <?php if ($exito): ?>
        <div class="loader"></div>
    <?php else: ?>
        <a href="login.html" class="btn">Reintentar</a>
    <?php endif; ?>
</div>

</body>
</html>