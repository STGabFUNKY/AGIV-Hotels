# AGIV Hotels - publicación en Render

Esta versión conserva la aplicación PHP y utiliza Docker con Apache. La base de datos sigue alojada en el proyecto Supabase existente: **no ejecutes `supabase_migracion.sql` otra vez** si ya importaste las tablas.

## 1. Subir a GitHub

1. Descomprime esta carpeta `AGIV_Hotels_Render`.
2. Crea un repositorio en GitHub.
3. Sube el contenido de esta carpeta (el `Dockerfile` debe quedar en la raíz del repositorio, junto a `index.php`).
4. No subas archivos `.env` ni publiques credenciales. El `.gitignore` ya excluye `.env`.

## 2. Crear el servicio en Render

1. En Render, selecciona **New + > Web Service**.
2. Conecta GitHub y selecciona el repositorio.
3. En Runtime/Environment selecciona **Docker**.
4. Deja Dockerfile Path como `./Dockerfile` y Docker Context Directory como `.`.
5. Selecciona el plan que corresponda. El plan gratuito puede suspender el servicio tras inactividad y tardar en despertar.
6. Crea el servicio.

El contenedor escucha en el puerto `10000`. La ruta de comprobación opcional es `/health.php`.

## 3. Variables de entorno

En Render abre el servicio > **Environment** > **Add Environment Variable**. Agrega estas variables usando los valores que ya tienes en tus configuraciones actuales o en los paneles de cada proveedor:

- `SUPABASE_HOST`: host de Supabase **Session Pooler** que ya utiliza tu `config.php` actual.
- `SUPABASE_PORT`: `5432`.
- `SUPABASE_DATABASE`: `postgres`.
- `SUPABASE_USER`: usuario de Session Pooler que ya utiliza tu configuración actual.
- `SUPABASE_PASSWORD`: la contraseña actual de PostgreSQL.
- `BREVO_API_KEY`: valor actual de `BREVO_API_KEY`.
- `BREVO_REMITENTE`: correo remitente verificado actual.
- `BREVO_NOMBRE`: `AGIV Hotels`.
- `GEOAPIFY_API_KEY`: clave actual de Geoapify.
- `PAYPAL_CLIENT_ID`: Client ID actual de PayPal Sandbox.
- `PAYPAL_SECRET`: Secret actual de PayPal Sandbox.
- `PAYPAL_API`: `https://api-m.sandbox.paypal.com`.
- `TURNSTILE_SECRET_KEY`: Secret Key actual de Cloudflare Turnstile.

No agregues las claves dentro de GitHub. No cambies ni vuelvas a importar las tablas de Supabase.

## 4. Cloudflare Turnstile

Los formularios conservan el Site Key público actual en `login.html` y `registro.html`. En Cloudflare Turnstile, agrega el dominio público de Render (por ejemplo, `agiv-hotels.onrender.com`) a los hostnames permitidos del widget. No incluyas `https://` ni rutas.

## 5. PayPal Sandbox

Se conserva el endpoint de Sandbox. Para probar pagos, utiliza las cuentas de prueba de PayPal; no introduzcas datos de tarjetas reales.

## 6. Comprobación

Cuando Render termine el despliegue:

1. Abre la URL `onrender.com` que aparece en el panel.
2. Comprueba que cargue el catálogo.
3. Prueba registro e inicio de sesión.
4. Prueba favoritos y reservaciones.
5. Comprueba las integraciones externas solo después de configurar sus variables y el hostname de Turnstile.

Si falla, consulta **Render > Logs** y comparte el mensaje de error sin publicar contraseñas ni claves.

## Notas

- Render aloja PHP + Apache; Supabase sigue alojando PostgreSQL.
- Los archivos escritos en el disco del contenedor pueden perderse al reiniciar o desplegar. Guarda datos persistentes en Supabase.
- El servicio gratuito puede entrar en suspensión por inactividad.
- `health.php` solo comprueba que Apache/PHP responden; no verifica las credenciales de Supabase.
