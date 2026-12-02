<?php
// Credenciales configuradas como variables de entorno en Render.
define('BREVO_API_KEY', getenv('BREVO_API_KEY') ?: '');
define('BREVO_REMITENTE', getenv('BREVO_REMITENTE') ?: '');
define('BREVO_NOMBRE', getenv('BREVO_NOMBRE') ?: 'AGIV Hotels');
?>
