<?php
session_start();
// Si no hay sesión iniciada, lo mandamos al login al tiro.
if (!isset($_SESSION['id_cliente'])) {
    header("Location: login.html");
    exit();
}

require_once __DIR__ . '/config.php'; // Aqui se conecta con PostgreSQL en Supabase.

$id_cliente = (int)$_SESSION['id_cliente'];
$id_hotel = isset($_GET['id_hotel']) ? (int)$_GET['id_hotel'] : 0;
$accion = isset($_GET['accion']) ? $_GET['accion'] : '';

if ($id_hotel > 0) {
    if ($accion === 'agregar') {
        // Aqui ON CONFLICT reemplaza el INSERT IGNORE de MySQL y evita duplicar favoritos.
        $sql = "INSERT INTO favorito (id_cliente, id_hotel)
                VALUES (:id_cliente, :id_hotel)
                ON CONFLICT (id_cliente, id_hotel) DO NOTHING";
        $stmt = $conexion->prepare($sql);
        $stmt->execute([':id_cliente' => $id_cliente, ':id_hotel' => $id_hotel]);
    } elseif ($accion === 'quitar') {
        // Aqui se elimina solamente el favorito que pertenece al usuario de la sesion.
        $stmt = $conexion->prepare("DELETE FROM favorito WHERE id_cliente = :id_cliente AND id_hotel = :id_hotel");
        $stmt->execute([':id_cliente' => $id_cliente, ':id_hotel' => $id_hotel]);
    }
}

// Redireccionar de vuelta a la pagina desde donde dio clic.
$destino = $_SERVER['HTTP_REFERER'] ?? 'index.php';
// Aqui se evita redirigir a una URL externa proporcionada desde el navegador.
if (parse_url($destino, PHP_URL_HOST) !== null && parse_url($destino, PHP_URL_HOST) !== ($_SERVER['HTTP_HOST'] ?? '')) {
    $destino = 'index.php';
}
header('Location: ' . $destino);
exit();
?>
