<?php
session_start();
// Si no esta logueado, se redirige al login como en el proyecto original.
if (!isset($_SESSION['id_cliente'])) {
    header("Location: login.html");
    exit();
}

require_once __DIR__ . '/config.php'; // Aqui se reutiliza la conexion PDO a Supabase.
$id_cliente = (int)$_SESSION['id_cliente'];

// Aqui se consultan solamente los hoteles guardados como favoritos por este cliente.
$query = "SELECT h.*, f.id_favorito
          FROM favorito f
          INNER JOIN hotel h ON f.id_hotel = h.id_hotel
          WHERE f.id_cliente = :id_cliente
          ORDER BY f.fecha_agregado DESC";
$stmt = $conexion->prepare($query);
$stmt->execute([':id_cliente' => $id_cliente]);
$resultado = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Mis Favoritos - AGIV Hotels</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { display: flex; background-color: #f9f9f9; }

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

        /* Icono de Perfil en la esquina */
        .perfil-esquina {
            position: absolute;
            top: 20px;
            right: 30px;
            z-index: 100;
            display: flex;
            align-items: center;
            gap: 10px;
            background: rgba(0, 0, 0, 0.5);
            padding: 8px 15px;
            border-radius: 20px;
            text-decoration: none;
            transition: 0.3s;
        }
        .perfil-esquina:hover { background: #b01c44; }
        .perfil-esquina span { color: white; font-weight: bold; font-size: 0.9rem; }
        .perfil-esquina img { width: 32px; height: 32px; border-radius: 50%; object-fit: cover; border: 2px solid white; }

        /* Contenido Principal */
        main { margin-left: 250px; width: calc(100% - 250px); padding: 40px; }
        
        .titulo-seccion {
            margin-top: 20px;
            border-bottom: 2px solid #eaeaea;
            padding-bottom: 15px;
            color: #333;
        }

        /* Cuadrícula de Destinos */
        .grid-destinos {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 25px;
            margin-top: 30px;
        }
        .card { background: white; border-radius: 8px; overflow: hidden; box-shadow: 0 4px 8px rgba(0,0,0,0.1); position: relative; display: flex; flex-direction: column; }
        .card img { width: 100%; height: 200px; object-fit: cover; }
        .card-info { padding: 15px; flex-grow: 1; display: flex; flex-direction: column; justify-content: space-between; }
        .card-info h4 { text-transform: uppercase; color: #333; font-size: 1.1rem; }
        .card-info .desc { color: #666; font-size: 0.9rem; margin: 8px 0; font-style: italic; }
        .card-info .cat { color: #ffa500; font-weight: bold; margin-bottom: 5px; }
        .card-info .contacto { color: #777; font-size: 0.8rem; margin-top: 5px; }

        /* Botón romper el corazón */
        .btn-fav {
            position: absolute;
            top: 15px;
            right: 15px;
            background: rgba(255, 255, 255, 0.9);
            border: none;
            border-radius: 50%;
            width: 35px;
            height: 35px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            text-decoration: none;
            box-shadow: 0 2px 5px rgba(0,0,0,0.2);
            transition: 0.3s;
        }
        .btn-fav:hover { transform: scale(1.1); background: white; }
    </style>
</head>
<body>

    <aside>
        <h2>AGIV <span>Hotels</span></h2>
        <a href="index.php">Inicio</a>
        <a href="mis_favoritos.php" style="background: #b01c44;">❤️ Mis Favoritos</a>
        <a href="reserva.php">Hacer Reservación</a>
        <hr style="border: 0.5px solid #444;">
        <a href="perfil.php">Mi Perfil</a>
        <a href="logout.php" style="color: #ff6b6b;">Cerrar Sesión</a>
    </aside>

    <a href="perfil.php" class="perfil-esquina">
        <span>Mi Perfil</span>
        <img src="https://cdn-icons-png.flaticon.com/512/9187/9187604.png" alt="Avatar">
    </a>

    <main>
        <h2 class="titulo-seccion">❤️ Tu Lista de Favoritos</h2>
        <p style="color: #777; margin-top: 5px;">Aquí tienes los hoteles que guardaste para tus próximos viajes.</p>

        <div class="grid-destinos">
            <?php
            // Aqui PDO devuelve las filas como un arreglo para conservar el mismo diseño de tarjetas.
            if (count($resultado) > 0) {
                foreach ($resultado as $hotel) {
                    // Imágenes estables basadas en el ID, igual que en tu codigo original.
                    $img_id = 271618 + ($hotel['id_hotel'] * 3);
                    $imagen_hotel = "https://images.pexels.com/photos/{$img_id}/pexels-photo-{$img_id}.jpeg";
                    if($hotel['id_hotel'] % 3 == 0) $imagen_hotel = "https://images.pexels.com/photos/271624/pexels-photo-271624.jpeg";
                    if($hotel['id_hotel'] % 3 == 1) $imagen_hotel = "https://images.pexels.com/photos/1755288/pexels-photo-1755288.jpeg";
            ?>
                    <div class="card">
                        <a href="agregar_favorito.php?id_hotel=<?php echo $hotel['id_hotel']; ?>&accion=quitar" class="btn-fav" title="Quitar de favoritos">❤️</a>
                        
                        <img src="<?php echo $imagen_hotel; ?>" alt="<?php echo htmlspecialchars($hotel['nombre']); ?>">
                        <div class="card-info">
                            <div>
                                <h4><?php echo htmlspecialchars($hotel['nombre']); ?></h4>
                                <p class="cat"><?php echo str_repeat("★", (int)($hotel['categoria'] ?? 0)); ?></p>
                                <p class="desc">"<?php echo htmlspecialchars($hotel['descripcion'] ?? ''); ?>"</p>
                            </div>
                            <div>
                                <p class="contacto">📍 <?php echo htmlspecialchars($hotel['direccion'] ?? ''); ?></p>
                                <p class="contacto">📞 <?php echo htmlspecialchars($hotel['telefono'] ?? ''); ?></p>
                            </div>
                        </div>
                    </div>
            <?php
                }
            } else {
                echo "<div style='grid-column: span 3; text-align: center; padding: 60px; color: #999;'>
                        <p style='font-size: 3rem; margin-bottom: 10px;'>🤍</p>
                        <p>Aún no tienes hoteles en tu lista de favoritos.</p>
                        <a href='index.php' style='display:inline-block; margin-top:15px; color:#b01c44; text-decoration:none; font-weight:bold;'>Explorar hoteles ahora</a>
                      </div>";
            }
            ?>
        </div>
    </main>

</body>
</html>