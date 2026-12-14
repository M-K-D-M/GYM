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

## Portal para miembros

El directorio público está en **/negocios**. El miembro elige su gimnasio para iniciar sesión; el servidor comprueba que su cuenta pertenece a ese tenant. Para crear cuenta, el dueño registra primero al miembro y, desde **Miembros**, pulsa **Dar acceso**. Comparte el gimnasio y el código de un solo uso que aparece en pantalla. El miembro usa el código para vincular su cuenta a ese registro; cada código solo se puede usar una vez.

El portal del miembro muestra vigencia y nombre de membresía, asistencias, servicios, próximas citas, puntos y avisos. Por defecto suma un punto por visita; el gimnasio puede ajustar la cantidad, el umbral y el texto del beneficio en **Mi negocio**. El panel calcula los beneficios acumulados a partir de las asistencias. Las reservas se confirman al guardarlas, se validan contra los horarios del gimnasio y la disponibilidad del entrenador; los pagos se realizan directamente en el gimnasio. El miembro puede cancelar una cita futura y el dueño puede renovar la membresía.

Para enviar notificaciones push, el miembro debe pulsar **Activar avisos** en su portal y aceptar el permiso. Se envían confirmaciones y cancelaciones de citas; el dueño también puede emitir promociones desde **Notificaciones**. Los recordatorios se programan para aproximadamente 24 horas antes. El archivo `ejecutar auto.bat` inicia el planificador local junto con Laravel; si ejecutas los comandos manualmente, deja corriendo `php artisan schedule:work` en otra terminal.

## Notificaciones push con Firebase

El historial de avisos permanece en MySQL. Firebase Cloud Messaging envía avisos de pago pendiente al crear una cita y de membresía próxima a vencer cuando se abre el panel. Para recibirlos con la app cerrada, el navegador debe haber registrado el dispositivo y el servidor Laravel debe seguir encendido y ser accesible por HTTPS desde Internet. `localhost` sirve solo para probar en el mismo equipo.

1. Crea un proyecto Firebase, agrega una aplicación **Web** y copia su configuración en `public/firebase-config.js`; incluye la clave pública VAPID que se genera en Firebase Console, en **Configuración del proyecto → Cloud Messaging → Web Push certificates**.
2. En Google Cloud/Firebase, habilita Firebase Cloud Messaging API y crea una cuenta de servicio con permiso para enviar mensajes FCM. Descarga su JSON y guárdalo en `storage/app/firebase-service-account.json`. Ese archivo está excluido de Git: no lo publiques ni lo compartas.
3. En `.env`, completa `FIREBASE_PROJECT_ID`. Si guardaste el JSON en otra ruta, indica esa ruta en `FIREBASE_CREDENTIALS`.
4. Ejecuta `php artisan config:clear` y `php artisan migrate`; reinicia Laravel y vuelve a cargar el panel.
5. En el panel, pulsa **Activar notificaciones push** y acepta el permiso. Para comprobar un aviso real, registra una cita: Forja la guarda con pago pendiente y envía el aviso a los dispositivos registrados.

Cada navegador/dispositivo se registra por separado. Usa **Desactivar en este dispositivo** para quitarlo. La configuración pública de Firebase puede estar en JavaScript cliente, pero la cuenta de servicio y su clave privada deben quedarse en `storage/` o en el gestor de secretos del servidor. La recepción mediante Firebase Web Messaging se orienta a los navegadores compatibles; para notificaciones en iPhone/Safari como PWA se requiere adaptar la recepción a Web Push estándar.

## Primera versión

- Registro e inicio/cierre de sesión para dueños.
- Directorio de negocios para que los miembros encuentren y seleccionen su gimnasio; acceso cliente validado contra el tenant seleccionado.
- Portal PWA para clientes con cuenta ligada mediante código de un solo uso.
- Espacio independiente y datos segmentados por gimnasio.
- Después del registro, selección de suscripción Básico, Fitness o Empresarial, con pago mensual o anual y 15% de descuento anual.
- Límites de referencia: 5,000 miembros en Básico, 25,000 en Fitness y 100,000 en Empresarial.
- Precios de referencia en MXN: Básico $499/mes, Fitness $1,499/mes y Empresarial $4,999/mes; la opción anual cobra 12 mensualidades con 15% de descuento.
- Administración de miembros, planes de membresía y rutinas.
- Registro de asistencia; se rechaza el acceso si la membresía ya venció.
- Los planes almacenan período, precio y estado pendiente. Los cobros siguen simulados y no se procesa dinero.
- Huella, multi-sede, beneficios de amenidades y herramientas con IA se muestran como próximas integraciones; aún requieren implementación.

El aislamiento de aplicación se aplica en los controladores al resolver cada dato desde el gimnasio del usuario autenticado, y al validar que el plan o miembro relacionado también pertenezca a ese gimnasio. Antes de producción hay que agregar pruebas de autorización, flujos de recuperación y verificación de correo, invitaciones por rol, y un proveedor de pagos.
