# Ticket 001 - Relevamiento de Requerimientos y Diseño de Base de Datos

## Descripción del negocio-sistema
El sistema está orientado a gestionar el flujo de trabajo integral de un taller de reparación de dispositivos electrónicos. El proceso inicia cuando el Recepcionista registra a un cliente y recibe su dispositivo. Al ingresar un equipo, se vincula al cliente y se detallan sus características, etiquetas (tags) y los accesorios físicos de ingreso para evitar reclamos.

El equipo y su orden de servicio atraviesan una línea de tiempo con estados definidos: Ingresado, En Presupuesto, En Reparación y Finalizado/Retirado. El sistema garantiza la integridad mediante roles de usuario, control de tiempos de edición y un registro de auditoría. A su vez, proveerá herramientas de notificación (WhatsApp) y un portal de seguimiento (Tracking) para que el cliente pueda consultar el estado de su reparación de forma autónoma.

## Lista de requerimientos funcionales
1. **Gestión de Accesos:** El sistema requiere usuario y contraseña. Los usuarios pueden cambiar su clave, pero no su nombre de usuario. Un administrador se encarga de crear al personal y asignar perfiles funcionales.
2. **Gestión de Clientes (Módulo 01):** Permite alta, consulta, modificación y eliminación de clientes. **Restricción:** Un cliente solo podrá eliminarse si no cuenta con ninguna orden de servicio activa o histórica.
3. **Gestión de Dispositivos (Módulo 02):** Registro de tipo de dispositivo, marca, modelo, número de serie, estado inicial y etiquetas. **Restricción:** El dispositivo no puede eliminarse; sin embargo, se permite su modificación en cualquier momento de manera exclusiva por un usuario con perfil Administrador.
4. **Órdenes de Servicio (Módulo 03):** Creación de órdenes donde el técnico registra accesorios, falla, diagnóstico, presupuesto y reparaciones. **Restricción:** Las órdenes no se eliminan, solo se actualizan. Los técnicos pueden visualizar las órdenes en la bandeja común y asignárselas.
5. **Integración de Avisos:** Generación de enlaces para notificar al cliente vía WhatsApp sobre presupuestos o cambios en el estado de su equipo.
6. **Consulta Pública (Tracking):** Interfaz externa donde el cliente puede consultar el estado de su equipo ingresando su número de documento en combinación con su número de orden.
7. **Alertas de Gestión:** Listado automático de equipos con más de 90 días de abandono en el taller.

## Lista de requerimientos no funcionales
1. **Auditoría de Base de Datos:** Seguimiento interno para registrar automáticamente operaciones de inserción, borrado y modificación de registros.
2. **Sistema de Log:** Registro en un archivo `sistema.log` con niveles `INFO` (eventos generales y sesiones), `DEBUG` (seguimiento de sentencias SQL) y `ERROR` (fallos críticos y excepciones).
3. **Manejo Centralizado de Excepciones:** Uso de una clase personalizada que eleve las excepciones hacia el punto de acceso único (`index.php`), evitando código redundante en la lógica de negocio.
4. **Escalabilidad y Diseño:** Estructura modular preparada para futuras funciones como la carga de imágenes. Interfaz responsiva desarrollada con HTML5 y un framework CSS, garantizando usabilidad en distintos dispositivos.

## Identificación de actores del sistema
* **Administrador:** Usuario de gestión total. Crea usuarios del personal, restablece contraseñas y asigna roles funcionales. Modifica datos sensibles de dispositivos si hay errores.
* **Recepcionista:** Personal administrativo que gestiona el alta de clientes y equipos, registra accesorios y se comunica con los clientes.
* **Técnico:** Profesional que realiza los diagnósticos, carga las reparaciones efectuadas y actualiza los estados de las órdenes de servicio.
* **Cliente:** Actor externo que utiliza el sistema de consulta pública para conocer la evolución de su servicio.

## Conclusiones del análisis
El relevamiento determina la necesidad de un sistema que centralice la comunicación entre el área de recepción y el personal técnico. La dinámica de trabajo se basará en el ingreso directo (por orden de llegada y fechas) eliminando la necesidad de gestionar turnos, lo que reduce la carga administrativa. Las restricciones aplicadas aseguran la veracidad del historial operativo, mientras que se dota de flexibilidad al administrador para corregir errores de tipeo. Finalmente, la inclusión de herramientas de autogestión para el cliente (Tracking seguro con DNI y Nro. Orden y WhatsApp) reduce significativamente las consultas a recepción.

## Justificación de Normalización (1FN, 2FN, 3FN)
* **Primera Forma Normal (1FN):**
Se garantiza que todos los atributos sean atómicos. Las etiquetas y los accesorios se separan en tablas independientes con relaciones de muchos a muchos, evitando el uso de campos con valores múltiples o listas de texto.

* **Segunda Forma Normal (2FN):**
Se cumple con la 1FN y se asegura que los atributos no clave dependan de la clave primaria. El catálogo de equipos se descompone en tablas de marcas y modelos, de modo que la información del fabricante no dependa del registro individual de cada equipo.

* **Tercera Forma Normal (3FN):**
Se eliminan las dependencias transitivas. En el registro de clientes, la información geográfica se normaliza mediante un identificador de localidad. Esto evita que datos como "Provincia" o "País" dependan del cliente, ya que estos dependen directamente de la localidad seleccionada.
