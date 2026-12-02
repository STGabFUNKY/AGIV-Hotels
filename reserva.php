<?php
session_start();
require_once __DIR__ . '/config.php'; // Aqui se conecta a la base PostgreSQL de Supabase.

// Se conserva el ID de habitacion 1 porque asi estaba configurado en tu proyecto original.
// Cuando agregues un selector de habitaciones, este valor podra venir del formulario o de la URL.
$id_hab = 1;

// Aqui se consultan las fechas confirmadas de la habitacion usando parametros PDO.
$stmt = $conexion->prepare("SELECT fecha_check_in, fecha_check_out
                            FROM reservacion
                            WHERE id_habitacion = :id_habitacion
                              AND estado = 'confirmada'
                            ORDER BY fecha_check_in ASC");
$stmt->execute([':id_habitacion' => $id_hab]);
$ocupadas = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Reservar - AGIV Hotels</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    
    <style>
/* --- TUS ESTILOS ORIGINALES --- */
.form-container {
    max-width: 500px;
    margin: 2rem auto;
    padding: 2rem;
    background-color: #ffffff;
    border-radius: 16px;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
}

.form-container h2 {
    text-align: center;
    margin-bottom: 1.5rem;
    color: #2c3e50;
    font-weight: 600;
    font-size: 1.8rem;
    border-bottom: 2px solid #ecf0f1;
    padding-bottom: 0.75rem;
}

.form-container label {
    display: block;
    margin-top: 1rem;
    margin-bottom: 0.3rem;
    font-weight: 500;
    color: #34495e;
    font-size: 0.95rem;
}

.form-container input {
    width: 100%;
    padding: 0.75rem 1rem;
    border: 1px solid #dcdde1;
    border-radius: 8px;
    font-size: 1rem;
    transition: border-color 0.3s, box-shadow 0.3s;
    box-sizing: border-box;
    background-color: #fafafa;
}

.form-container input:focus {
    border-color: #3498db;
    outline: none;
    box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.2);
    background-color: #ffffff;
}

/* --- ESTILO DEL NUEVO PANEL DE OCUPACIÓN --- */
.monitoring-panel {
    margin-top: 2rem;
    padding: 1rem;
    background-color: #2c3e50; /* Color oscuro para contrastar */
    border-radius: 12px;
    color: #ecf0f1;
}

.monitoring-panel h3 {
    font-size: 1rem;
    margin-bottom: 10px;
    color: #fff;
    border-left: 3px solid #b01c44;
    padding-left: 10px;
}

.reserva-item {
    font-size: 0.85rem;
    padding: 5px 0;
    border-bottom: 1px solid #3e4f5f;
    display: flex;
    justify-content: space-between;
}

.reserva-item:last-child { border-bottom: none; }

.tag-ocupado {
    color: #ff4d4d;
    font-weight: bold;
    text-transform: uppercase;
    font-size: 0.7rem;
}

/* --- RESTO DE TUS ESTILOS --- */
.form-container button {
    display: block;
    width: 100%;
    margin-top: 1.5rem;
    padding: 0.9rem;
    background-color: #b01c44;
    color: white;
    border: none;
    border-radius: 8px;
    font-size: 1.1rem;
    font-weight: 600;
    cursor: pointer;
    transition: background-color 0.3s, transform 0.1s;
}

.form-container button:hover { background-color: #c20000; }

.img{
    width: 100%;
    min-height: 110vh; /* Ajustado para que quepa el panel nuevo */
    background: url('https://images.pexels.com/photos/36489548/pexels-photo-36489548.jpeg') no-repeat center center/cover;
}
    </style>
</head>
<body>
<div class="img">
    <br><br>
    <section class="form-container">
        <h2>Reservar Habitación</h2>
        <form action="confirmar_reserva.php" method="POST">
            <input type="hidden" name="id_habitacion" value="<?= $id_hab ?>">
            
            <label>Fecha de Check-in:</label>
            <input type="date" name="fecha_check_in" required min="<?= date('Y-m-d') ?>">

            <label>Fecha de Check-out:</label>
            <input type="date" name="fecha_check_out" required min="<?= date('Y-m-d') ?>">
            
            <button type="submit">Confirmar Reservación</button>
        </form>

        <div class="monitoring-panel">
            <h3>📅 Fechas Ocupadas</h3>
            <?php if (count($ocupadas) > 0): ?>
                <?php foreach ($ocupadas as $row): ?>
                    <div class="reserva-item">
                        <span><?= $row['fecha_check_in'] ?> al <?= $row['fecha_check_out'] ?></span>
                        <span class="tag-ocupado">No disponible</span>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p style="font-size: 0.8rem; color: #27ae60;">Esta habitación está libre en todas las fechas.</p>
            <?php endif; ?>
        </div>

        <div style="text-align: center; margin-top: 15px;">
            <a href="index.php" style="color: #7f8c8d; text-decoration: none; font-size: 0.9rem;">Regresar a página principal</a>
        </div>
    </section>
</div>

</body>
</html>