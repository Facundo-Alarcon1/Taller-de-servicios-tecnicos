# Consideraciones - Ticket 002

## 1. Operaciones CRUD y Capa DAO
Se implementaron las clases estáticas para las operaciones CRUD correspondientes a las tablas de negocio (Clientes, Usuarios, Dispositivos y Ordenes de Servicio), tal como se solicitó. 
Se decidió aplicar buenas prácticas de programación Orientada a Objetos nombrando a las clases DAO en formato PascalCase y singular (ej: `DaoCliente`, `DaoUsuario`), para mantener coherencia con las clases del Modelo de entidad.

## 2. Conexión a Base de Datos y Seguridad
Se creó la clase estática `Conexion` utilizando MySQLi en modo procedimental. Además, se incorporó un método estático `escapar()` para limpiar los datos antes de ejecutar las sentencias SQL, previniendo así ataques de Inyección SQL.

## 3. Usuario Administrador y Privilegios
Se configuró el usuario de base de datos `tfi_utn` con la clave `pringles26` y permisos exclusivos de SELECT, INSERT, UPDATE y DELETE sobre la base `taller_reparaciones`.
Adicionalmente, se insertó desde el script SQL el usuario administrador inicial del sistema (username: `admin`, password: `0123`), hasheando su contraseña mediante `password_hash()` de PHP para garantizar la seguridad