<?php
session_start();
require_once __DIR__ . '/config.php'; // Aqui se reutiliza la conexion PostgreSQL de Supabase.

// Verificacion de seguridad con Cloudflare Turnstile
require_once __DIR__ . '/turnstile.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verificarTurnstile()) {
        die('Verificacion de seguridad fallida. Regresa al formulario e intenta nuevamente.');
    }
}

// Variables para el diseño original.
$mensaje = "";
$sub_mensaje = "";
$exito = false;
$color_leonardo = "#b01c44";

// Aqui se procesa el formulario de registro enviado desde registro.html.
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // Se conserva la validacion original de Terminos y Condiciones.
    if (!isset($_POST['terminos'])) {
        $mensaje = "Registro incompleto";
        $sub_mensaje = "Es obligatorio aceptar los Términos y Condiciones y la Política de Privacidad para poder registrarte.";
        $exito = false;
    } else {
        $nom = trim($_POST['nombre'] ?? '');
        $ape = trim($_POST['apellidos'] ?? '');
        $mail = trim($_POST['email'] ?? '');
        $tel = trim($_POST['telefono'] ?? '');
        $pass = $_POST['password'] ?? '';

        // Aqui password_hash conserva el mismo tipo de hash que ya usa tu sistema.
        $pass_encriptada = password_hash($pass, PASSWORD_DEFAULT);

        try {
            // Aqui PDO usa parametros para insertar el cliente de forma segura en PostgreSQL.
            $sql = 'INSERT INTO cliente (nombre, apellidos, email, telefono, "contraseña_hash")
                    VALUES (:nombre, :apellidos, :email, :telefono, :hash)';
            $stmt = $conexion->prepare($sql);
            $stmt->execute([
                ':nombre' => $nom,
                ':apellidos' => $ape,
                ':email' => $mail,
                ':telefono' => $tel,
                ':hash' => $pass_encriptada
            ]);

            $mensaje = "¡Bienvenido a la familia, " . htmlspecialchars($nom, ENT_QUOTES, 'UTF-8') . "!";
            $sub_mensaje = "Tu cuenta ha sido creada exitosamente. Ya puedes disfrutar de nuestras exclusivas estancias.";
            $exito = true;
        } catch (PDOException $e) {
            // Aqui se registra el error real en el log, pero no se muestran detalles internos al usuario.
            error_log('AGIV Hotels - Error al registrar cliente: ' . $e->getMessage());
            $mensaje = "Hubo un problema al registrarte";
            $sub_mensaje = "Es posible que el correo ya esté registrado o haya un error en el sistema.";
            $exito = false;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Registro | AGIV Hotels</title>
    <style>
        body { font-family: 'Segoe UI', sans-serif; background: #f0f2f5; display: flex; align-items: center; justify-content: center; height: 100vh; margin: 0; }
        .card { background: white; padding: 50px; border-radius: 15px; box-shadow: 0 15px 35px rgba(0,0,0,0.1); text-align: center; max-width: 450px; width: 90%; border-top: 5px solid <?= $color_leonardo ?>; }
        .icon { font-size: 60px; margin-bottom: 20px; color: <?= $exito ? '#27ae60' : '#e74c3c' ?>; }
        h2 { color: #333; margin-top: 0; font-family: 'Georgia', serif; }
        p { color: #666; line-height: 1.5; margin-bottom: 30px; }
        .btn { background: <?= $color_leonardo ?>; color: white; text-decoration: none; padding: 12px 30px; border-radius: 25px; font-weight: bold; transition: 0.3s; display: inline-block; }
        .btn:hover { background: #8e1637; transform: translateY(-2px); }
        .btn-secondary { background: #f0f2f5; color: #333; margin-top: 10px; font-size: 0.9em; }
    </style>
</head>
<body>

<div class="card">
    <div class="icon"><?= $exito ? '✅' : '❌' ?></div>
    <h2><?= $mensaje ?></h2>
    <p><?= $sub_mensaje ?></p>
    
    <?php if ($exito): ?>
        <a href="login.html" class="btn">Iniciar Sesión Ahora</a>
    <?php else: ?>
        <a href="registro.html" class="btn">Intentar de nuevo</a>
    <?php endif; ?>
    
    <br><br>
    <a href="index.php" class="btn btn-secondary" style="text-decoration:none;">Volver al Inicio</a>
</div>

</body>
</html>