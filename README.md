Sistema de planificacion de actividades de la red de bibliotecas de Yaracuy

Este sistema tiene como objetivo facilitar tanto la produccion de cronogramas como la gestion de solicitudes de visita de actividades culturales en
las bibliotecas de la region

Lenguajes y Herramientas: HTML,CSS,Javascript,PHP,SQL,PHPmyAdmin
Arquitectura MVC
Controlador
Modelo y vista

Requisitos para los reportes PDF:
- PHP 5.6.14 o superior; la arquitectura de 32 bits es compatible.
- Extensiones PHP `dom`, `iconv` y `mbstring` habilitadas para Dompdf.
- `composer.json` configura PHP 5.6.14 como plataforma y fija `php-font-lib` 0.5.4, compatible con esa versión.

Advertencia: PHP 5.6 y Dompdf 0.8.3 están fuera de soporte. Composer reporta vulnerabilidades conocidas en Dompdf y php-svg-lib; esta compatibilidad no hace seguro el stack para producción. Se recomienda actualizar a una versión soportada de PHP y Dompdf.

El botón **Exportar Excel** de actividades descarga un archivo `.xlsx` con el formato de la planilla de agenda cultural (encabezado azul, CODIGO LINK, lista desplegable de ESTATUS; columnas definidas en `columnasAgendaExcel()` de `reportes/funciones_excel.php`). Los demás botones **Exportar Excel** descargan archivos CSV con codificación UTF-8 y separador punto y coma, compatibles con Excel en Windows y sin dependencias adicionales. Están disponibles en los maestros, actividades, solicitudes y usuarios; respetan las búsquedas y permisos de cada pantalla.

Para asignar cada espacio cultural a una parroquia, respalda la base de datos y ejecuta una sola vez `db/migrations/20261116_add_parish_to_cultural_spaces.sql` sobre una base existente. La migración usa la parroquia de la actividad más reciente asociada a cada espacio; los espacios sin actividades deben asignarse desde el maestro **Espacios culturales**.

Para habilitar artistas y espacios culturales en solicitudes de una base de datos existente, ejecuta `db/migrations/20261128_create_artista.sql`, luego `db/migrations/20261128_add_artista_to_actividad.sql` y finalmente `db/migrations/20261128_add_ubicacion_artista_to_solicitud.sql`. Los nuevos volcados incluyen las relaciones con actividades y solicitudes. Al elegir un espacio cultural en una solicitud, el responsable debe pertenecer a una biblioteca del mismo municipio.

`version.php` muestra la versión y arquitectura de PHP atendidas por el servidor web. Elimínalo del servidor público después de comprobar la instalación.

### Rol Coordinador

Para habilitar el rol Coordinador en una base de datos existente, ejecuta `db/migrations/20261110_add_coordinator_role.sql`. Un administrador puede asignarlo desde la configuración de usuarios. El Coordinador conserva los permisos de Usuario y puede gestionar empleados y cuentas de usuario vinculadas a su biblioteca, actualizar los datos de esa biblioteca y editar las actividades y solicitudes de esa biblioteca. Solo un administrador puede asignar o cambiar roles; el Coordinador no puede registrar ni eliminar bibliotecas ni acceder a otras funciones exclusivas del Administrador.
