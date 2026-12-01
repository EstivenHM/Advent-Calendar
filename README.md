# 🎄 Calendario de Adviento (PHP + MySQL)

Aplicación web privada de Calendario de Adviento de 24 días con acceso por PIN de 4 dígitos, panel administrativo para subir foto y descripción por día, modo prueba para el administrador, animación de ruptura del envoltorio con modal y nieve decorativa sutil.

Diseñada sin Composer, sin Node y sin procesos de compilación para publicarse directo en **InfinityFree**, **Hostinger** o **XAMPP**.

---

## Instalación rápida en XAMPP (local)

1. Inicia **Apache** y **MySQL** en el panel de XAMPP.
2. Abre `http://localhost/phpmyadmin`, crea una base de datos llamada `advent_calendar` (cotejamiento `utf8mb4_unicode_ci`).
3. En la pestaña **Importar**, ejecuta primero `sql/schema.sql` y después `sql/seed.sql`.
4. Verifica las credenciales en `includes/config.php` (por defecto usa `localhost`, `advent_calendar`, usuario `root`, sin contraseña).
5. Abre `http://localhost/Advent-Calendar/` en tu navegador: te llevará a `setup.php` para definir el nombre y los PINs de 4 dígitos de ella y tuyo (admin). Una vez guardados, `setup.php` se bloquea automáticamente.

---

## Publicación en InfinityFree o Hostinger

1. **Crear base de datos MySQL** en el panel de tu hosting y anotar host, nombre de BD, usuario y contraseña.
   - **InfinityFree:** el host tiene el formato `sqlXXX.infinityfree.com` (**no** `localhost`).
   - **Hostinger:** normalmente `localhost`.
2. **Importar SQL** en phpMyAdmin del hosting: primero `sql/schema.sql`, luego `sql/seed.sql`.
3. **Configurar `includes/config.php`**: copia `includes/config.sample.php` a `includes/config.php`, pon tus credenciales reales y cambia `'app_env' => 'production'`.
4. **Subir archivos** por FTP (FileZilla) o Administrador de archivos a `htdocs/` (InfinityFree) o `public_html/` (Hostinger).
5. **Permisos**: confirma que `uploads/` tenga permisos `755` y escritura para PHP.
6. **HTTPS**: activa el certificado SSL gratuito en tu hosting y descomenta las 3 líneas de redirección HTTPS en `.htaccess`.
7. **Crear PINs**: entra a `https://tu-dominio.com/setup.php`, define los dos PINs y verifica que al recargar responde `403`. (Opcionalmente puedes eliminar `setup.php` después).
8. **Cargar contenido**: inicia sesión con tu PIN de admin, sube foto y mensaje de los días, y prueba las animaciones con **🎁 Probar calendario**.

---

## Estructura del proyecto

- `index.php` — Pantalla de acceso por PIN de 4 dígitos.
- `setup.php` — Asistente inicial de un solo uso para crear los PINs.
- `calendar.php` — Calendario navideño de 24 regalos (ella y modo prueba admin).
- `admin/index.php` — Menú administrativo con los 24 días y control de abrir/cerrar regalos.
- `admin/edit.php` — Editor de foto (con redimensionado automático en navegador), título y descripción.
- `admin/settings.php` — Fecha de inicio, zona horaria, opción de días pasados, nombre y cambio de PINs.
- `api/` — Endpoints JSON (`login.php`, `days.php`, `open.php`, `admin_save_day.php`, `admin_toggle.php`).
- `includes/` — Configuración, PDO, autenticación/CSRF/rate limit y lógica de fechas en servidor.
- `sql/` — `schema.sql` y `seed.sql`.
