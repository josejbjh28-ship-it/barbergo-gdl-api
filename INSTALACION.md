# Guía de Instalación — BarberGO GDL Citas

Esta guía explica paso a paso cómo instalar y levantar el proyecto en una computadora nueva (Windows con **XAMPP**) para que funcione todo: la plataforma web, la base de datos, la API REST con Postman y las notificaciones/bot de WhatsApp.

---

## 1. Requisitos previos

Asegúrate de tener instalado en tu computadora:

1. **XAMPP** con **PHP 8.2 o superior** y **MySQL / MariaDB**  
   - Descarga: https://www.apachefriends.org/
   - Verifica en una terminal (PowerShell o CMD):
     ```powershell
     php -v
     ```
     *(Debe mostrar PHP 8.2.x o superior. Si no lo reconoce, agrega `C:\xampp\php` a las Variables de Entorno `PATH` de Windows).*
2. **Composer 2.x**  
   - Descarga: https://getcomposer.org/
   - Verifica:
     ```powershell
     composer -V
     ```
3. **Git** (si vas a clonar el repositorio)  
   - Descarga: https://git-scm.com/
4. **Postman** (opcional, para probar la API con `barbershop_saas_api_v1.postman_collection.json`).

---

## 2. Descargar / ubicar el proyecto

Coloca la carpeta del proyecto en tu directorio de XAMPP, por ejemplo:

```text
C:\xampp\htdocs\BarberGO_GDL_Citas
```

Abre una terminal (PowerShell) dentro de esa carpeta:

```powershell
cd C:\xampp\htdocs\BarberGO_GDL_Citas
```

---

## 3. Instalar dependencias de PHP (Laravel)

Ejecuta Composer para descargar la carpeta `vendor/`:

```powershell
composer install
```

---

## 4. Configurar el archivo `.env`

1. Crea tu archivo `.env` a partir de `.env.example`:
   ```powershell
   copy .env.example .env
   ```
2. Genera la clave de encriptación de Laravel:
   ```powershell
   php artisan key:generate
   ```
3. Abre `.env` y verifica que la configuración de base de datos coincida con tu XAMPP:
   ```env
   APP_URL=http://127.0.0.1:8000

   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=barbershop_saas
   DB_USERNAME=root
   DB_PASSWORD=
   ```
   *(En XAMPP por defecto el usuario es `root` y la contraseña va vacía).*

---

## 5. Crear la base de datos y cargar tablas + datos iniciales

1. Abre el **Panel de Control de XAMPP** y presiona **Start** en **MySQL** (y **Apache** si quieres usar phpMyAdmin).
2. Crea una base de datos llamada **`barbershop_saas`**:
   - Opción A (phpMyAdmin): abre `http://localhost/phpmyadmin` → **Nueva** → nombre `barbershop_saas` → **Crear**.
   - Opción B (terminal):
     ```powershell
     C:\xampp\mysql\bin\mysql.exe -u root -e "CREATE DATABASE IF NOT EXISTS barbershop_saas CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
     ```
3. Ejecuta las migraciones y los datos de prueba (*seeders*):
   ```powershell
   php artisan migrate:fresh --seed
   ```
   *(Si ya tienes datos guardados y no quieres borrarlos, usa solo `php artisan migrate`).*

---

## 6. Crear carpetas de subida de imágenes

Asegúrate de que existan las carpetas donde se guardan logos, fotos de perfil, galería y productos:

```powershell
New-Item -ItemType Directory -Force -Path public\uploads\logos, public\uploads\productos, public\uploads\galeria, public\uploads\perfiles
```

---

## 7. Levantar el servidor local

Ejecuta en la terminal dentro del proyecto:

```powershell
php artisan serve --host=127.0.0.1 --port=8000
```

Abre en tu navegador:
- **URL:** http://127.0.0.1:8000

### Cuentas de prueba iniciales
Todas usan la contraseña: **`password`**

| Rol | Correo |
| :--- | :--- |
| **Dueño del Software** | `dueno@softwarebarbers.com` |
| **Superadmin (Barbería BARB01)** | `superadmin@barb01.com` |
| **Barbero (BARB01)** | `barbero@barb01.com` |
| **Cliente (BARB01)** | `cliente@barb01.com` |

---

## 8. Probar la API con Postman

1. Abre **Postman**.
2. Haz clic en **Import** y selecciona el archivo `barbershop_saas_api_v1.postman_collection.json` que está en la raíz del proyecto.
3. Asegúrate de que el servidor esté corriendo en `http://127.0.0.1:8000`.
4. Ejecuta primero el endpoint de **Login** para obtener tu token Bearer de Sanctum y probar el resto de endpoints `/api/v1/...`.

---

## 9. Configurar WhatsApp (Evolution API) en local *(opcional)*

El proyecto se conecta a una instancia de **Evolution API** para enviar confirmaciones de citas, cancelaciones y responder mensajes automáticos por webhook.

1. Pide a tu compañero los valores reales de `WHATSAPP_API_URL` y `WHATSAPP_API_KEY` y colócalos en tu `.env`:
   ```env
   WHATSAPP_API_URL=https://tu-servidor-evolution.up.railway.app
   WHATSAPP_API_KEY=tu_api_key
   ```
2. Para recibir mensajes (webhook) en tu PC local, necesitas exponer `http://127.0.0.1:8000` con **Cloudflare Tunnel**:
   - Descarga `cloudflared.exe` para Windows desde: https://github.com/cloudflare/cloudflared/releases
   - Colócalo en la raíz del proyecto (ya está ignorado en `.gitignore`) y corre en **otra terminal**:
     ```powershell
     .\cloudflared.exe tunnel --url http://127.0.0.1:8000
     ```
   - Copia la URL pública que te genera (ej. `https://xxxx.trycloudflare.com`) y actualiza tu `.env`:
     ```env
     APP_URL=https://xxxx.trycloudflare.com
     WHATSAPP_WEBHOOK_URL=https://xxxx.trycloudflare.com/api/v1/webhook/whatsapp
     ```
   - Reinicia `php artisan serve` para que tome los cambios del `.env`.
   - Desde la página, entra como **Superadmin** o **Barbero** y escanea el **código QR de WhatsApp** para vincular la sesión (al generar el QR se registra automáticamente el webhook).

> **Nota sobre Google OAuth:** El botón *"Iniciar con Google"* solo funciona cuando configures `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET` y `GOOGLE_REDIRECT_URI` en `.env` (recomendado cuando ya esté en un hosting con dominio fijo). En local entra siempre con correo y contraseña.

---

## 10. Problemas comunes y solución rápida

- **Error `SQLSTATE[HY000] [2002]` (conexión denegada):**  
  MySQL está apagado. Abre XAMPP y presiona **Start** en **MySQL**.
- **Error `No application encryption key has been specified`:**  
  Ejecuta `php artisan key:generate`.
- **Los cambios en `.env` no se reflejan:**  
  Ejecuta `php artisan config:clear` y reinicia `php artisan serve` (`Ctrl + C` y vuelve a levantarlo).
- **Error `cURL error 28` al conectar con WhatsApp en Windows:**  
  Ya está corregido en `app/Services/WhatsAppService.php` forzando IPv4 (`force_ip_resolve => 'v4'`). Solo verifica que tengas conexión a internet.
- **No llegan notificaciones de citas/cancelaciones al barbero:**  
  Verifica que el barbero tenga su **teléfono** guardado en su perfil y que el WhatsApp de la barbería (o el WhatsApp personal de ese barbero) esté conectado (`status=open`).
