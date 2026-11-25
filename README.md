# ARC-FORT Barber Shop SaaS

Plataforma web de gestión de barberías bajo un modelo SaaS multi-inquilino (*multi-tenant*), desarrollada con **Laravel 12**, **PHP 8.2+**, **MySQL / MariaDB** y arquitectura **RESTful API v1**.

---

## 1. Características Principales

- **Arquitectura Multi-Inquilino (Multi-Tenancy):** Aislamiento estricto de base de datos a nivel de aplicación mediante `TenantScope`, `BelongsToTenant` y códigos de invitación únicos por barbería.
- **Control de Acceso Basado en Roles (RBAC):**
  1. **Dueño del Software (`dueno_software`):** Gestión global de barberías, control de suscripciones y métricas del sistema.
  2. **Propietario de Barbería (`superadmin`):** Gestión de barberos, servicios, inventario de productos y finanzas.
  3. **Barbero (`admin`):** Gestión de citas, horarios laborales, portafolio y reseñas.
  4. **Cliente (`cliente`):** Búsqueda de barberías, reservación de citas en tiempo real, catálogo de productos y calificación de servicios.
- **Sistema de Citas Robusto:**
  - Prevención de concurrencia y sobre-reservas mediante transacciones ACID y `lockForUpdate()`.
  - Validación de horarios sin traslapes (*overlapping*).
  - Bloqueo automático de fechas y horarios pasados.
  - Liberación inmediata de horarios al cancelar citas.
- **RESTful API v1 Completa:** Autenticación con tokens personales mediante Laravel Sanctum, versionado en `/api/v1/`, códigos de estado HTTP estandarizados y formato JSON uniforme.
- **Persistencia Segura con Soft Deletes:** Integridad referencial protegida para evitar pérdidas en historiales de citas e ingresos.
- **Métricas Reales en Tableros:** Cálculo en vivo de ingresos reales vs proyectados, citas por estado y alertas de inventario bajo.

---

## 2. Requisitos del Sistema

- **PHP:** 8.2 o superior (con extensiones `pdo_mysql`, `sqlite3`, `mbstring`, `openssl`, `bcmath`, `curl`).
- **Gestor de Base de Datos:** MySQL 8.0+ o MariaDB 10.4+ (puerto 3306).
- **Composer:** 2.x
- **Node.js & NPM:** Node 18+ (opcional para compilar assets con Vite).

---

## 3. Instalación y Despliegue Local

### Paso 1: Clonar o ubicar el proyecto
Asegúrate de encontrarte en el directorio del proyecto (por ejemplo `C:\xampp\htdocs\barbershop_saas_arc_fort`).

### Paso 2: Configuración del Entorno (.env)
Si no existe el archivo `.env`, cópialo desde `.env.example`:
```bash
cp .env.example .env
php artisan key:generate
```

Verifica la conexión a tu servidor MySQL:
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=barbershop_saas
DB_USERNAME=root
DB_PASSWORD=
```

### Paso 3: Migraciones de Base de Datos
Ejecuta las migraciones sin comandos destructivos:
```bash
php artisan migrate
```

### Paso 4: Iniciar el Servidor de Desarrollo
```bash
php artisan serve
```
La aplicación web estará disponible en: [http://127.0.0.1:8000](http://127.0.0.1:8000)

---

## 4. Credenciales de Demostración para Pruebas

| Rol | Correo Electrónico | Contraseña | Barbería Asignada |
| :--- | :--- | :--- | :--- |
| **Dueño del Software** | `dueno@barbershop.com` | `password123` | Plataforma Global |
| **Propietario / Superadmin** | `admin@barbershop.com` | `password123` | Barbería Demo |
| **Barbero** | `barbero@barbershop.com` | `password123` | Barbería Demo |
| **Cliente** | `cliente@barbershop.com` | `password123` | Barbería Demo |

---

## 5. RESTful API v1 y Postman

El proyecto incluye la colección lista para importar en Postman:
- Archivo: `barbershop_saas_api_v1.postman_collection.json`

### Importación y Uso en Postman:
1. Abre Postman y haz clic en **Import**.
2. Selecciona el archivo `barbershop_saas_api_v1.postman_collection.json`.
3. Ejecuta la petición **1. Autenticación -> Login Superadmin (Obtener Token)**. El token Bearer se guardará automáticamente en las variables de la colección (`{{token}}`).
4. Prueba cualquiera de los 43 endpoints organizados por carpetas.

### Resumen de Endpoints Principales:

| Método | Endpoint | Descripción | Acceso |
| :--- | :--- | :--- | :--- |
| `GET` | `/api/v1/health` | Estado del servicio API | Público |
| `POST` | `/api/v1/auth/login` | Inicio de sesión y entrega de token Sanctum | Público |
| `POST` | `/api/v1/auth/register` | Registro de cliente con código de barbería | Público |
| `GET` | `/api/v1/auth/me` | Datos del usuario autenticado | Bearer Token |
| `GET` | `/api/v1/barberias` | Listado de barberías | Dueño / Admin |
| `POST` | `/api/v1/barberias/vincular` | Vincular cliente a barbería mediante código | Cliente |
| `GET` | `/api/v1/servicios` | Listado de servicios del establecimiento | Autenticado |
| `POST` | `/api/v1/servicios` | Crear nuevo servicio | Superadmin |
| `PUT` | `/api/v1/servicios/{id}` | Modificar servicio existente | Superadmin |
| `DELETE` | `/api/v1/servicios/{id}` | Baja lógica del servicio (Soft Delete) | Superadmin |
| `GET` | `/api/v1/horarios` | Consulta de disponibilidad por barbero | Autenticado |
| `POST` | `/api/v1/citas` | Reservación transaccional con bloqueo pesimista | Cliente |
| `PATCH` | `/api/v1/citas/{id}/estado` | Actualización de estado (`confirmada`, `en_proceso`, etc.) | Barbero / Admin |
| `POST` | `/api/v1/citas/{id}/cancelar` | Cancelación y liberación de horario | Cliente / Barbero |
| `GET` | `/api/v1/productos` | Catálogo de productos e inventario | Autenticado |
| `POST` | `/api/v1/resenas` | Calificación de barbero tras cita | Cliente |

---

## 6. Pruebas Automatizadas

El proyecto cuenta con una suite de pruebas en PHPUnit configurada sobre una base de datos SQLite en memoria para no alterar los datos de desarrollo ni producción.

Para ejecutar la batería de pruebas:
```bash
php vendor/phpunit/phpunit/phpunit
```

Salida esperada:
```text
OK (16 tests, 79 assertions)
```

---

## 7. Estructura del Código

- `app/Http/Controllers/Api/`: Controladores dedicados exclusivamente a la API RESTful v1.
- `app/Http/Middleware/TenantAndRoleMiddleware.php`: Control de acceso por roles y verificación de aislamiento multi-inquilino.
- `app/Models/Scopes/TenantScope.php`: Alcance global de Eloquent para aislar consultas por `barberia_id`.
- `app/Traits/BelongsToTenant.php`: Trait para asignación y filtrado automático de modelos pertenecientes a una barbería.
- `tests/Feature/`: Pruebas de integración de autenticación, aislamiento multi-inquilino, citas y API RESTful.
