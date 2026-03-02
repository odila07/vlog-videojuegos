# Vlog - Videojuegos (instrucciones para desarrollo local)

Este README explica cómo configurar y ejecutar el proyecto localmente y contiene un ejemplo de archivo `.env` para las credenciales sensibles.

Requisitos
- XAMPP (Apache + MySQL) o equivalente con PHP 8.x
- Composer (https://getcomposer.org/)

Instalación y ejecución
1. Clona o copia este repositorio dentro de la carpeta `htdocs` de XAMPP, por ejemplo:

   C:\xampp\htdocs\vlog-videojuegos

2. Instala dependencias de PHP con Composer desde la raíz del proyecto:

```bash
composer install
```

3. Importa la base de datos (opcional si no vas a usar funcionalidades que la requieran):
- Abre `phpMyAdmin` (http://localhost/phpmyadmin) y crea una base de datos (ej: `vlog`).
- Importa el archivo `data/vlog_videojueos_los_frikis.sql` desde la interfaz de phpMyAdmin.

4. Crea el archivo `.env` en la raíz del proyecto (no lo subas al repositorio). Puedes basarte en el ejemplo siguiente.

Ejemplo de `.env`
```
# Base de datos
DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=vlog
DB_USER=root
DB_PASS=

# SMTP (Gmail ejemplo)
SMTP_HOST=smtp.gmail.com
SMTP_PORT=587
SMTP_USER=tu-email@gmail.com
SMTP_PASS=LA_APP_PASSWORD_GENERADA
SMTP_SECURE=tls

# Opcional
APP_ENV=local
BASE_URL=http://localhost/vlog-videojuegos
```

Generar App Password (Gmail)
1. Activa la Verificación en dos pasos (2FA) en tu cuenta Google: https://myaccount.google.com/security
2. Ve a "Contraseñas de aplicaciones" y genera una contraseña para "Correo" / "Otro" (p. ej. `vlog-phpmailer`).
3. Copia la contraseña de 16 caracteres en `SMTP_PASS` en el `.env`.

Ejecutar localmente
1. Inicia Apache y MySQL desde el panel de XAMPP.
2. Abre el navegador en: `http://localhost/vlog-videojuegos/`.

Notas de seguridad
- Nunca subas `.env` al repositorio. Este proyecto incluye `.gitignore` que ya ignora `.env`.
- Si ya subiste `.env`, elimínalo del repo y del historial:

```bash
git rm --cached .env
git commit -m "Remove .env from repo"
git push
# Para eliminar del historial usa herramientas como BFG o git-filter-repo (opcional/avanzado)
```

Depuración de envío de correo
- Si tienes problemas con Gmail, asegúrate de usar la App Password y que `SMTP_USER` y `SMTP_PASS` estén en `.env`.
- Comprueba que `vendor/autoload.php` está presente después de `composer install`.

Contacto
- Si quieres que añada instrucciones específicas (por ejemplo, variables exactas que use la clase `Conexion`), indícame qué valores espera y adapto el `.env` de ejemplo.
