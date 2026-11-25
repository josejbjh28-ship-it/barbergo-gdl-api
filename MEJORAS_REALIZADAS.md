# MEJORAS Y AUDITORÍA INTEGRAL - ARC-FORT BARBER SHOP SAAS

Fecha de finalización: 25 de noviembre de 2026  
Framework: Laravel 12.69.2 (PHP 8.2.12 / MariaDB 10.4.32)  
Arquitectura: MVC + RESTful API v1 Multi-Inquilino (SaaS)

---

## 1. Vulnerabilidades de Seguridad Corregidas

1. **Eliminación del Backdoor / Bypass de Inicio de Sesión:**
   - *Hallazgo previo:* En `AuthController.php`, existía un método `googleLoginDemo` que permitía iniciar sesión como cualquier usuario proporcionando únicamente su correo electrónico sin validación de contraseña ni token OAuth.
   - *Solución:* Se deshabilitó y refactorizó completamente. Se implementó el flujo estándar y seguro de OAuth 2.0 mediante `Laravel Socialite` (`redirectToGoogle` y `handleGoogleCallback`). Si las variables `GOOGLE_CLIENT_ID` no están configuradas en `.env`, el sistema deniega el acceso de manera segura sin comprometer credenciales.

2. **Protección de Asignación Masiva (Mass Assignment):**
   - En el modelo `User`, se protegieron los atributos sensibles (`rol`, `barberia_id`) frente a manipulaciones desde formularios web o payloads JSON no autorizados.

3. **Autenticación Basada en Tokens con Laravel Sanctum:**
   - Se integró el trait `HasApiTokens` en el modelo `User`.
   - Se configuraron los endpoints de emisión y revocación de tokens personales para la API RESTful v1.

4. **Prevención de Inyecciones SQL y XSS:**
   - Todas las consultas de persistencia se estandarizaron utilizando Eloquent ORM y Query Builder con bindings parametrizados.
   - En las vistas Blade se mantiene el escape automático `{{ ... }}`.

---

## 2. Aislamiento Multi-Inquilino (Multi-Tenancy)

1. **Soporte Híbrido Web y API Sanctum en Scopes y Middleware:**
   - `TenantScope.php` y el trait `BelongsToTenant.php` fueron actualizados para detectar dinámicamente si la solicitud proviene de una sesión web o de un token Bearer (`Auth::guard('sanctum')->user()`).
   - `TenantAndRoleMiddleware.php` aplica ahora la misma regla de aislamiento tanto a las rutas web como a las rutas API bajo `/api/v1/*`.
   - Bloqueo inmediato de solicitudes si la barbería se encuentra con estado `suspendida` o si la fecha de suscripción ha expirado.

2. **Validación de Relaciones Cruzadas en Citas:**
   - Tanto en el controlador web `ClienteController.php` como en el controlador API `Api\CitaController.php`, se valida rigurosamente en el servidor que el barbero seleccionado y el servicio pertenezcan a la misma barbería que el cliente solicitante.

---

## 3. Lógica de Reservaciones y Concurrencia (Citas y Horarios)

1. **Eliminación de Condiciones de Carrera (Race Conditions):**
   - Se implementaron transacciones de base de datos (`DB::beginTransaction()`, `DB::commit()`, `DB::rollBack()`) combinadas con bloqueo pesimista `lockForUpdate()` en la fila de `HorarioDisponible`. Dos clientes no pueden reservar el mismo turno simultáneamente.

2. **Restricción de Reservas en Fechas/Horas Pasadas:**
   - Se agregó validación con `Carbon` (`isPast()`) para impedir reservas con fechas u horas anteriores al momento actual.

3. **Prevención de Traslapes de Horarios (Overlapping):**
   - Al registrar bloques de horarios de trabajo en `CitaController.php` y `Api\HorarioController.php`, se verifica que el nuevo intervalo `[hora_inicio, hora_fin]` no choque con ningún bloque ya existente para el mismo barbero en la misma fecha.

4. **Flujo de Estados y Liberación Automática de Horarios:**
   - Se amplió la máquina de estados de las citas: `pendiente` -> `confirmada` -> `en_proceso` -> `completada` o `cancelada`.
   - Si una cita es cancelada por el cliente o barbero, el horario asociado regresa automáticamente a `disponible = true`.
   - Las citas finalizadas (`completada` o `cancelada`) quedan bloqueadas contra ediciones posteriores.

5. **Cálculo Real de Calificaciones de Barberos:**
   - En `User.php`, el método `promedioCalificacion()` calcula el promedio real de reseñas en base de datos (`ROUND(AVG(calificacion), 1)`). Si el barbero no tiene reseñas, retorna `null` y la interfaz muestra `"Sin calificaciones"` en lugar de fingir un puntaje de 5 estrellas.

---

## 4. Persistencia Segura (Soft Deletes)

- Se creó y ejecutó la migración `2026_11_25_000001_add_soft_deletes_and_estado_to_citas.php`.
- Se añadieron columnas `deleted_at` y se integró el trait `SoftDeletes` en los modelos:
  - `Barberia`
  - `User`
  - `Servicio`
  - `Producto`
  - `Cita`
- De esta forma, si una barbería elimina un servicio o producto, o un barbero es dado de baja, no se rompe la integridad referencial ni el historial financiero de citas pasadas.

---

## 5. Dashboards con Métricas Reales

1. **Dashboard de Superadmin (Dueño de Barbería):**
   - **Ingresos Registrados:** Suma real de servicios de citas en estado `completada`.
   - **Ingresos Proyectados:** Suma de servicios de citas en estado `pendiente`, `confirmada` y `en_proceso`.
   - **Alertas de Inventario:** Desglose de productos con stock menor o igual a 5 unidades con badges de advertencia visual.
   - **Servicios Populares:** Conteo y ordenamiento por citas atendidas.
   - **CRUD Completo:** Modales e implementaciones para editar Barberos, Servicios y Productos sin recargar de forma destructiva.

2. **Dashboard de Dueño del Software:**
   - Total global de barberías activas y suspendidas.
   - Conteo consolidado de clientes registrados en la plataforma.
   - Monitoreo de citas totales del ecosistema SaaS.

---

## 6. Arquitectura API RESTful v1

Se construyó una API estructurada bajo `/api/v1` con 43 endpoints:

- **Autenticación:** `/api/v1/auth/login`, `/api/v1/auth/register`, `/api/v1/auth/logout`, `/api/v1/auth/me`.
- **Barberías:** CRUD completo, cambio de estado (activar/suspender) y vinculación de clientes por código.
- **Barberos:** Listado del inquilino, alta, detalle, actualización y baja lógica.
- **Servicios:** Listado, alta, detalle, actualización y baja lógica.
- **Productos:** Listado, alta, detalle, actualización de stock y baja lógica.
- **Horarios:** Consulta de disponibilidad y creación de bloques.
- **Citas:** Reservación transaccional con concurrencia, consulta, actualización de estados y cancelación.
- **Reseñas:** Publicación vinculada a barbero y consulta de opiniones.
- **Suscripciones:** Gestión global de mensualidades y estatus de cobro.
- **Códigos HTTP estándar:** 200 (OK), 201 (Created), 204 (No Content), 401 (Unauthenticated), 403 (Forbidden), 404 (Not Found), 409 (Conflict), 422 (Unprocessable Entity), 500 (Server Error).

---

## 7. Batería de Pruebas Automatizadas (PHPUnit)

Se diseñó e implementó una suite con 16 pruebas integrales en SQLite en memoria (`phpunit.xml`):

1. `Tests\Feature\AuthAndRolesTest`: Autenticación, hashing y redirecciones por rol.
2. `Tests\Feature\TenantIsolationTest`: Aislamiento estricto de datos entre barberías diferentes y bloqueo de establecimientos suspendidos.
3. `Tests\Feature\CitasAndHorariosTest`: Bloqueo de fechas pasadas, prevención de traslape y concurrencia.
4. `Tests\Feature\RestApiV1Test`: Verificación integral de endpoints RESTful v1, tokens Sanctum, códigos de respuesta HTTP y permisos RBAC.
5. `Tests\Unit\UserTest`: Cálculo real de calificaciones y roles.

**Resultado:** `OK (16 tests, 79 assertions)` sin errores ni fallos.
