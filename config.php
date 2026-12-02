<?php
/* AGIV Hotels - conexión PostgreSQL para Render o entorno local. */

$host = getenv('SUPABASE_HOST') ?: '';
$port = getenv('SUPABASE_PORT') ?: '5432';
$dbname = getenv('SUPABASE_DATABASE') ?: 'postgres';
$user = getenv('SUPABASE_USER') ?: '';
$password = getenv('SUPABASE_PASSWORD') ?: '';

if ($host === '' || $user === '' || $password === '') {
    error_log('AGIV Hotels: faltan variables de entorno de Supabase.');
    http_response_code(500);
    die('No se pudo conectar con la base de datos. Revisa la configuración del servicio.');
}

try {
    $conexion = new PDO(
        "pgsql:host={$host};port={$port};dbname={$dbname};sslmode=require",
        $user,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
} catch (PDOException $e) {
    error_log('AGIV Hotels - Error de conexión con Supabase: ' . $e->getMessage());
    http_response_code(500);
    die('No fue posible conectar con la base de datos. Revisa la configuración del servicio.');
}
?>
