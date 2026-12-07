# Forja — Administración de gimnasios

Aplicación SaaS multi-gimnasio construida con Laravel 12 y MySQL. Cada registro crea un gimnasio y su cuenta propietaria. Los miembros, planes, rutinas y asistencias se almacenan ligados al gimnasio y las consultas se hacen desde la relación del gimnasio autenticado.

## Requisitos

- PHP 8.2 o posterior con `pdo_mysql`, `mbstring`, `openssl`, `fileinfo` y `zip`.
- Composer 2.
- MySQL 8 o MariaDB compatible (XAMPP incluye MySQL/MariaDB).

## Preparar en Windows con XAMPP

1. Inicia MySQL desde el panel de XAMPP.
2. En `forja/.env`, configura `DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_DATABASE=forja`, `DB_USERNAME=root` y la contraseña local de MySQL.
3. Crea la base de datos `forja` en phpMyAdmin o con `CREATE DATABASE forja CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;`.
4. Ejecuta en esta carpeta:

```powershell
composer install
php artisan migrate
php artisan serve
```

Abre `http://127.0.0.1:8000` y registra un gimnasio desde la pantalla inicial. Los pagos se muestran como periodo de prueba y todavía no se procesan.

## Primera versión

- Registro e inicio/cierre de sesión para dueños.
- Espacio independiente y datos segmentados por gimnasio.
- Después del registro, selección de suscripción Básico, Fitness o Empresarial, con pago mensual o anual y 15% de descuento anual.
- Límites de referencia: 5,000 miembros en Básico, 25,000 en Fitness y 100,000 en Empresarial.
- Precios de referencia en MXN: Básico $499/mes, Fitness $1,499/mes y Empresarial $4,999/mes; la opción anual cobra 12 mensualidades con 15% de descuento.
- Administración de miembros, planes de membresía y rutinas.
- Registro de asistencia; se rechaza el acceso si la membresía ya venció.
- Los planes almacenan período, precio y estado pendiente. Los cobros siguen simulados y no se procesa dinero.
- Huella, multi-sede, beneficios de amenidades y herramientas con IA se muestran como próximas integraciones; aún requieren implementación.

El aislamiento de aplicación se aplica en los controladores al resolver cada dato desde el gimnasio del usuario autenticado, y al validar que el plan o miembro relacionado también pertenezca a ese gimnasio. Antes de producción hay que agregar pruebas de autorización, flujos de recuperación y verificación de correo, invitaciones por rol, y un proveedor de pagos.
