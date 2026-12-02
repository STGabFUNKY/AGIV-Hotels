<?php
// 1. INICIAR SESION (Para saber que usuario esta logueado)
session_start();

// Aqui se elimina el ID de prueba 1: cada persona debe entrar con su propia cuenta.
if (!isset($_SESSION['id_cliente'])) {
    header('Location: login.html');
    exit();
}
$id_usuario = (int)$_SESSION['id_cliente'];

// 2. CONEXION A LA BASE DE DATOS
require_once __DIR__ . '/config.php'; // Aqui se reutiliza la conexion PDO a Supabase.
$mensaje = "";

// 3. PROCESAR ACTUALIZACION SI EL USUARIO LE DA A "GUARDAR"
if (isset($_POST['actualizar'])) {
    $nombre = trim($_POST['nombre'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $telefono = trim($_POST['telefono'] ?? '');

    try {
        // Aqui solo se actualiza el registro del usuario que inicio sesion.
        $sql_update = 'UPDATE cliente SET nombre = :nombre, email = :email, telefono = :telefono WHERE id_cliente = :id_cliente';
        $stmt_update = $conexion->prepare($sql_update);
        $stmt_update->execute([
            ':nombre' => $nombre,
            ':email' => $email,
            ':telefono' => $telefono,
            ':id_cliente' => $id_usuario
        ]);
        $_SESSION['nombre'] = $nombre;
        $mensaje = "<p class='alerta exito'>¡Perfil actualizado correctamente!</p>";
    } catch (PDOException $e) {
        // Aqui se maneja, por ejemplo, un correo que ya pertenece a otra cuenta.
        error_log('AGIV Hotels - Error al actualizar perfil: ' . $e->getMessage());
        $mensaje = "<p class='alerta error'>No se pudo actualizar el perfil. Comprueba que el correo no esté registrado por otra cuenta.</p>";
    }
}

// 4. CONSULTAR LOS DATOS DEL CLIENTE DE LA SESION ACTUAL.
$stmt = $conexion->prepare('SELECT nombre, email, telefono FROM cliente WHERE id_cliente = :id_cliente');
$stmt->execute([':id_cliente' => $id_usuario]);
$user = $stmt->fetch();

// Si la cuenta ya no existe, se cierra la sesion en lugar de mostrar datos de otra persona.
if (!$user) {
    session_unset();
    session_destroy();
    header('Location: login.html');
    exit();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Mi Perfil - AGIV Hotels</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', sans-serif; }
        body { display: flex; background-color: #f4f6f9; }

        /* Menú Lateral */
        aside {
            width: 250px;
            height: 100vh;
            background: #222;
            color: white;
            padding: 20px;
            position: fixed;
            display: flex;
            flex-direction: column;
            gap: 20px;
        }
        aside h2 { color: #b01c44; font-size: 1.5rem; margin-bottom: 20px; }
        aside a { color: white; text-decoration: none; padding: 10px; border-radius: 5px; transition: 0.3s; }
        aside a:hover { background: #b01c44; padding-left: 20px; }

        /* Contenedor Principal */
        main { margin-left: 250px; width: calc(100% - 250px); padding: 50px; display: flex; justify-content: center; }
        
        .perfil-card {
            background: white;
            width: 100%;
            max-width: 600px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            padding: 40px;
            text-align: center;
        }
        .avatar-grande {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid #b01c44;
            margin-bottom: 20px;
        }
        .perfil-card h2 { color: #333; margin-bottom: 5px; }
        .perfil-card p.rol { color: #777; font-size: 0.9rem; margin-bottom: 30px; text-transform: uppercase; letter-spacing: 1px; }

        /* Formularios */
        .grupo-control { text-align: left; margin-bottom: 20px; }
        .grupo-control label { display: block; color: #555; font-weight: 600; margin-bottom: 8px; font-size: 0.9rem; }
        .grupo-control input {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #eaeaea;
            border-radius: 8px;
            outline: none;
            font-size: 1rem;
            transition: 0.3s;
        }
        .grupo-control input:focus { border-color: #b01c44; box-shadow: 0 0 8px rgba(176,28,68,0.1); }
        
        .btn-guardar {
            width: 100%;
            padding: 14px;
            background: #b01c44;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: bold;
            cursor: pointer;
            transition: 0.3s;
            margin-top: 10px;
        }
        .btn-guardar:hover { background: #8c1435; }

        /* Alertas */
        .alerta { padding: 15px; border-radius: 6px; margin-bottom: 20px; font-weight: 500; font-size: 0.9rem; }
        .exito { background: #e6f7ed; color: #1e7e34; border: 1px solid #c3e6cb; }
        .error { background: #fce8e6; color: #c53030; border: 1px solid #f5c6cb; }
    </style>
</head>
<body>

    <aside>
        <h2>AGIV <span>Hotels</span></h2>
        <a href="index.php">⬅ Regresar al Home</a>
        <a href="reserva.php">Hacer Reservación</a>
        <hr style="border: 0.5px solid #444;">
        <a href="logout.php" style="color: #ff3b3b;">Cerrar Sesión</a>
    </aside>

    <main>
        <div class="perfil-card">
            <img class="avatar-grande" src="https://cdn-icons-png.flaticon.com/512/9187/9187604.png" alt="User Avatar">
            
            <h2>Mi Cuenta AGIV</h2>
            <p class="rol">Huésped Preferente</p>

            <?php echo $mensaje; ?>

            <form action="perfil.php" method="POST">
                <div class="grupo-control">
                    <label>Nombre Completo</label>
                    <input type="text" name="nombre" value="<?php echo htmlspecialchars($user['nombre']); ?>" required>
                </div>

                <div class="grupo-control">
                    <label>Correo Electrónico</label>
                    <input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                </div>

                <div class="grupo-control">
                    <label>Teléfono de Contacto</label>
                    <input type="text" name="telefono" value="<?php echo htmlspecialchars($user['telefono']); ?>">
                </div>

                <button type="submit" name="actualizar" class="btn-guardar">Guardar Cambios</button>
            </form>
        </div>
    </main>

</body>
</html>