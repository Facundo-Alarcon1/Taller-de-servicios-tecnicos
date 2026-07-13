# Sistema de Gestión de Soporte Técnico (Taller de Electrónica)

Este es un sistema web diseñado para gestionar las órdenes de reparación, clientes y el estado de los equipos en un taller de electrónica.

## Tecnologías

- **Backend:** PHP puro (POO, Arquitectura MVC con patrón DAO).
- **Frontend:** HTML5, JavaScript (Vanilla JS), Tailwind CSS.
- **Base de Datos:** MySQL / MariaDB.

## ⚙️ Instalación y Configuración

1. **Clonar el repositorio** dentro de la carpeta pública de tu servidor local (ej. `htdocs` en XAMPP):
   ```bash
   git clone <URL_DEL_REPOSITORIO>
   ```
2. **Base de Datos:**
   - Crea una base de datos en tu servidor MySQL (ej. `taller_reparaciones`).
   - Importa el archivo SQL proporcionado en `sql/ticket_001.sql`.
3. **Configurar Credenciales:**
   - Copia o renombra el archivo `.env.example` y llámalo `.env`.
   - Edita el archivo `.env` colocando tu usuario, contraseña y nombre de la base de datos:
     ```env
     DB_HOST=localhost
     DB_USER=tu_usuario_mysql
     DB_PASS=tu_contraseña_mysql
     DB_NAME=taller_reparaciones
     ```
4. **Ejecutar:** Accede al sistema desde tu navegador. (ej. `http://localhost/repo/public/`).

## 📂 Documentación

En la carpeta `docs/` podrás encontrar los diagramas de entidad-relación y el documento del trabajo final integrador.
