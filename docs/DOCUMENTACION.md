# 📚 Documentación Integral del Sistema de Gestión de Biblioteca

> [!NOTE]
> Esta documentación sigue la metodología **Diátaxis** (desarrollada por Daniele Procida y recomendada para arquitectura de software moderna), estructurada en cuatro cuadrantes de conocimiento: **Tutoriales**, **Guías Prácticas**, **Referencia Técnica** y **Explicación Conceptual**, complementada con un registro formal de **Decisiones de Arquitectura (ADRs)** y pautas de **Docs-as-Code**.

---

```
                       ORIENTADO AL APRENDIZAJE
                                  ▲
                                  │
               TUTORIALES         │        EXPLICACIÓN
          (Paso a paso inicial)   │   (Conceptos y Arquitectura)
                                  │
    PRACTICAL ────────────────────┼──────────────────── THEORETICAL
    (Orientado a la acción)       │                    (Orientado al conocimiento)
                                  │
            GUÍAS PRÁCTICAS       │        REFERENCIA
           (Tareas concretas)     │   (Especificación y Datos)
                                  │
                                  ▼
                        ORIENTADO A LA TAREA
```

---

## 🧭 Índice General
1. [🎓 Cuadrante 1: Tutoriales (Tutorials / Getting Started)](#-cuadrante-1-tutoriales-tutorials)
2. [🛠️ Cuadrante 2: Guías Prácticas (How-to Guides)](#️-cuadrante-2-guías-prácticas-how-to-guides)
   - [2.1 ¿Cómo registrar un nuevo libro en el catálogo?](#guía-21-cómo-registrar-un-nuevo-libro-en-el-catálogo)
   - [2.2 ¿Cómo registrar un préstamo, renovarlo y procesar su devolución?](#guía-22-cómo-registrar-un-préstamo-renovarlo-y-procesar-su-devolución)
   - [2.3 ¿Cómo ejecutar la migración masiva de catálogos (Aguapay / ISO 2709)?](#guía-23-cómo-ejecutar-la-migración-masiva-de-catálogos-aguapay--iso-2709)
   - [2.4 ¿Cómo crear y administrar usuarios con roles diferenciados (RBAC)?](#guía-24-cómo-crear-y-administrar-usuarios-con-roles-diferenciados-rbac)
   - [2.5 ¿Cómo exportar y restaurar copias de seguridad de la base de datos? (Protocolo y Advertencias)](#guía-25-cómo-exportar-y-restaurar-copias-de-seguridad-de-la-base-de-datos)
   - [2.6 ¿Cómo editar Autores, Editoriales y Categorías sin eliminarlos?](#guía-26-cómo-editar-autores-editoriales-y-categorías-sin-eliminarlos)
   - [2.7 ¿Cómo alojar el sistema en servidor Nginx y acceder desde cualquier PC por WiFi?](#guía-27-cómo-alojar-el-sistema-en-servidor-nginx-y-acceder-desde-cualquier-pc-por-wifi)
   - [2.8 ¿Cómo realizar búsquedas instantáneas en tiempo real y filtrar el catálogo?](#guía-28-cómo-realizar-búsquedas-instantáneas-en-tiempo-real-y-filtrar-el-catálogo)
   - [2.9 Solución a Fallas y Problemas Comunes (Troubleshooting)](#guía-29-solución-a-fallas-y-problemas-comunes-troubleshooting)
3. [📖 Cuadrante 3: Referencia Técnica (Reference)](#-cuadrante-3-referencia-técnica-reference)
   - [3.1 Requisitos Funcionales y No Funcionales](#31-requisitos-funcionales-y-no-funcionales)
   - [3.2 Matriz de Trazabilidad de Requisitos](#32-matriz-de-trazabilidad-de-requisitos)
   - [3.3 Diccionario de Datos y Esquema de Base de Datos](#33-diccionario-de-datos-y-esquema-de-base-de-datos)
   - [3.4 Diagrama Entidad-Relación (DER)](#34-diagrama-entidad-relación-der)
   - [3.5 Especificación de Endpoints y Rutas HTTP](#35-especificación-de-endpoints-y-rutas-http)
4. [💡 Cuadrante 4: Explicación y Conceptos (Explanation)](#-cuadrante-4-explicación-y-conceptos-explanation)
   - [4.1 Arquitectura y Filosofía del Sistema](#41-arquitectura-y-filosofía-del-sistema)
   - [4.2 Reglas de Negocio del Dominio (RN)](#42-reglas-de-negocio-del-dominio-rn)
   - [4.3 Casos de Uso (CU) y Diagramas de Interacción](#43-casos-de-uso-cu-y-diagramas-de-interacción)
   - [4.4 Historial Detallado de Cambios](#44-historial-detallado-de-cambios)
5. [🏛️ Registros de Decisiones de Arquitectura (ADRs)](#️-registros-de-decisiones-de-arquitectura-adrs)
6. [🤖 Directrices para Agentes de IA y Contribuidores (AGENTS)](#-directrices-para-agentes-de-ia-y-contribuidores)

---

## 🎓 Cuadrante 1: Tutoriales (Tutorials)
*Orientado al aprendizaje. Guía paso a paso para que un desarrollador o usuario nuevo instale, inicialice y experimente el sistema por primera vez sin fricción.*

### Tutorial: Puesta en marcha del entorno local desde cero

Este tutorial te enseñará a configurar la base de datos, levantar el servidor web local y realizar tu primer inicio de sesión como Administrador en menos de 5 minutos.

#### Prerrequisitos
- Tener instalado **PHP 8.0 o superior** con la extensión `pdo_mysql` habilitada.
- Tener instalado **MySQL 8.0+** o **MariaDB 10.4+** (mediante XAMPP o standalone).

#### Paso 1: Clonar o ubicar el repositorio
Asegúrate de que la carpeta del proyecto se encuentre en el directorio raíz o en `c:\xampp\htdocs\`:
```powershell
# Verificar la presencia del código
Get-ChildItem -Path "c:\xampp\htdocs\x\Gestion-de-biblioteca-main\Gestion-de-biblioteca-main"
```

#### Paso 2: Crear e importar la base de datos
1. Inicia el servicio de MySQL en tu panel de control de XAMPP.
2. Abre tu cliente SQL o terminal y ejecuta:
```sql
CREATE DATABASE IF NOT EXISTS library_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```
3. Importa el archivo de esquema inicial [`database.sql`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/database.sql):
```bash
mysql -u root library_system < database.sql
```

#### Paso 3: Verificar la configuración de conexión
Abre [`config.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/config.php) y constata los parámetros:
```php
$host = 'localhost';
$db   = 'library_system';
$user = 'root';
$pass = ''; // Por defecto en XAMPP suele estar vacío
```

#### Paso 4: Iniciar el servidor local
Puedes acceder vía Apache (`http://localhost/x/Gestion-de-biblioteca-main/...`) o iniciar el servidor embebido de PHP en el puerto 8000:
```powershell
php -S localhost:8000 -t "c:\xampp\htdocs\x\Gestion-de-biblioteca-main\Gestion-de-biblioteca-main"
```

#### Paso 5: Primer inicio de sesión
1. Abre tu navegador en `http://localhost:8000/login.php`.
2. Ingresa las credenciales maestras:
   - **Correo Electrónico**: `admin@biblioteca.com`
   - **Contraseña**: `admin123`
3. Serás redirigido al [`dashboard.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/dashboard.php) donde podrás ver las estadísticas del catálogo y la hora de operación.

---

## 🛠️ Cuadrante 2: Guías Prácticas (How-to Guides)
*Orientadas a resolver problemas o tareas concretas de forma concisa y directa.*

### Guía 2.1: ¿Cómo registrar un nuevo libro en el catálogo?
> [!TIP]
> **Espacio reservado para captura de pantalla de la interfaz:**
> ![Formulario de Alta de Libros y Ejemplares](docs/img/captura_alta_libro.png)
> *(Captura recomendada: vista completa de `pages/add_book.php` mostrando los campos de título, autor, cantidad de ejemplares, signatura, ISBN editorial y autocompletado en tiempo real).*

1. Inicia sesión con rol **Administrador** o **Bibliotecario**.
2. Dirígete a la sección **Libros** o accede a [`pages/add_book.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/pages/add_book.php).
3. Completa los campos del formulario:
   - **Título\***: Nombre de la obra.
   - **Autor\***: Buscador en tiempo real. Escribe para autocompletar; si el autor no existe, se creará automáticamente al guardar.
   - **Cantidad de Ejemplares (Copias)\***: Permite ingresar múltiples copias de una misma obra (ideal para donaciones o compras de varios ejemplares iguales).
   - **N° de Inventario / ISBN\***: El sistema calcula y pre-completa automáticamente el siguiente número de inventario correlativo disponible respecto al último registrado en la base de datos (evitando colisiones o duplicados). Si se tipea un número, el validador en tiempo real comprueba si está libre o en uso.
   - **Signatura Topográfica (opcional)**: Código de clasificación según CDU y ubicación (ej. *001 SAG*, *806.0-3 REA*).
   - **ISBN Editorial (opcional)**: Código ISBN comercial internacional de la edición (ej. *84-08-01645-8*).
   - **Editorial**: Buscador en tiempo real. Si no existe, se creará automáticamente al guardar.
   - **Lugar de la Editorial**: Ciudad o país de publicación (ej. *Buenos Aires*, *Madrid*).
   - **Fecha de Publicación**: Fecha en que fue publicado el libro (bloquea fechas futuras).
   - **Materia / Categoría**: Buscador en tiempo real (ej. *Literatura*, *Historia*). Si no existe, se creará automáticamente al guardar.
   - **Notas (opcional)**: Notas internas de catalogación o estado del ejemplar.
   - **Observación (opcional)**: Observaciones complementarias sobre el libro.
   - **Estado Inicial**: `Disponible` por defecto.
4. Haz clic en **"Guardar Libro"** (o **"Guardar N Ejemplares"**).

### Guía 2.2: ¿Cómo registrar un préstamo, renovarlo y procesar su devolución?
> [!TIP]
> **Espacio reservado para captura de pantalla de la interfaz:**
> ![Módulo de Préstamos y Devoluciones](docs/img/captura_prestamos_libros.png)
> *(Captura recomendada: vista de `pages/issue_books.php` con el selector reactivo de libros, el selector de días de préstamo y la tabla de préstamos activos con turnos, cursos y botones de renovación/devolución).*

#### Para prestar un libro:
1. Accede a [`pages/issue_books.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/pages/issue_books.php).
2. En la sección **"Registrar Préstamo"**:
   - **Buscar y Agregar Libro**: Busca por título, autor, materia o número de inventario. Solo se listan libros con estado `Disponible`.
   - **Alumno/a (Lector)**: Nombre y apellido del estudiante o solicitante.
   - **Validación de Préstamos Activos**: El sistema verifica automáticamente si el lector ya posee un préstamo activo pendiente de devolución. De tenerlo, bloquea la operación informando qué libro adeuda, garantizando que deba devolverlo antes de retirar otro.
   - **Turno**: Selecciona entre `Mañana` o `Tarde`.
   - **Curso**: Ingresa el curso del alumno (ej. *3ro A*, *1º 2da*).
   - **Documento / DNI (opcional)**: Documento numérico del solicitante.
   - **Docente / Responsable**: Obligatorio si se retiran 2 o más ejemplares en el mismo acto.
   - **Plazo de Préstamo (Días)**: Configurable mediante selector numérico o botones rápidos (`1 día`, `2 días`, `7 días (1 semana - Defecto)`, `14 días`).
3. Presiona **"Registrar Préstamo"**. El sistema calculará la `fecha_devolucion_esperada` según los días elegidos, cambiará el estado del libro a `Prestado` y persistirá la transacción con auditoría completa.

#### Para renovar un préstamo:
1. En la tabla de **Libros Actualmente Prestados**, visualiza la columna **Vencimiento / Límite** (muestra la fecha límite, los días asignados y el estado: en término, vence hoy o vencido).
2. Haz clic en el botón azul **"Renovar (+Nd)"**.
3. El sistema abrirá un diálogo interactivo sugiriendo renovar por la misma cantidad de días originales (o permitiendo indicar un número distinto, ej. 1, 2, 7 o 14 días adicionales).
4. Al confirmar, se extiende la fecha límite y se actualiza el registro en auditoría.

#### Para registrar la devolución:
1. En [`pages/issue_books.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/pages/issue_books.php), localiza el ejemplar en la tabla de **Libros Actualmente Prestados**.
2. Haz clic en el botón verde **"Devolver"**.
3. El sistema registrará la acción de devolución con su `fecha_devolucion_real = NOW()` y restituirá el libro a estado `Disponible`.

#### Para consultar el Registro de Auditoría y Movimientos:
1. Haz clic en la pestaña **"Logs / Historial de Movimientos"**.
2. Utiliza el **Buscador en Tiempo Real** para filtrar al instante por título del libro, Nº de inventario, autor, lector, curso o bibliotecario.
3. Utiliza los **Filtros Rápidos por Acción**:
   - `Todos`
   - `Préstamos`
   - `Devoluciones`
   - `Libros Agregados` (`Alta Libro`: altas desde catalogación)
   - `Libros Editados` (`Edicion Libro`: modificaciones en ficha)
   - `Libros Eliminados` (`Baja Libro`: retiros del catálogo con preservación histórica)

### Guía 2.3: ¿Cómo ejecutar la migración masiva de catálogos (Aguapay / ISO 2709)?
1. Asegúrate de que el archivo ISO 2709 exportado desde Aguapay se encuentre en [`scripts_y_herramientas/scripts_migracion/aguapay.iso`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/scripts_y_herramientas/scripts_migracion/aguapay.iso).
2. Ejecuta el script de migración por consola:
```powershell
php "c:\xampp\htdocs\x\Gestion-de-biblioteca-main\Gestion-de-biblioteca-main\scripts_y_herramientas\scripts_migracion\migrate_aguapay.php"
```
3. El script normalizará autores, categorías, editoriales e insertará los registros bibliográficos aplicando transacciones seguras por lotes.

### Guía 2.4: ¿Cómo crear y administrar usuarios con roles diferenciados (RBAC)?
1. Ingresa a [`pages/users.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/pages/users.php) (requiere rol de `Administrador`).
2. En el formulario de alta, ingresa:
   - Nombre de usuario.
   - Correo electrónico (debe ser único y contener dominio y extensión TLD válidos, ej: `usuario@gmail.com`).
   - Contraseña inicial (será encriptada mediante `password_hash`).
   - Rol: `Administrador`, `Bibliotecario` o `Lector`.
3. Haz clic en **"Crear Usuario"**.

### Guía 2.5: ¿Cómo exportar y restaurar copias de seguridad de la base de datos?
> [!TIP]
> **Espacio reservado para captura de pantalla de la interfaz:**
> ![Panel de Respaldo y Restauración de Base de Datos](docs/img/captura_respaldo_bd.png)
> *(Captura recomendada: vista completa de `pages/db_tools.php` mostrando la tarjeta de exportación, la tarjeta de importación con selector de archivos y la lista de respaldos automáticos almacenados).*

> [!WARNING]
> **ADVERTENCIA CRÍTICA DE SEGURIDAD PREVIA A LA RESTAURACIÓN**:
> La restauración de una base de datos es una operación **destructiva e irreversible**. Al restaurar un archivo SQL, el motor ejecutará sentencias `DROP TABLE IF EXISTS` que **eliminarán por completo las tablas y registros actuales** (catálogo de libros, cuentas de usuarios, autores, clasificaciones temáticas y préstamos en curso) para sustituirlos por el contenido del archivo suministrado.
> 
> **Protocolo Preventivo Obligatorio:**
> 1. **Copia de Resguardo Previa**: Antes de proceder con cualquier restauración, genere y descargue siempre un respaldo del estado actual presionando **"Crear Respaldo Ahora"** o **"Descargar Volcado SQL Completo"**.
> 2. **Verificación de Origen**: Asegúrese de que el archivo `.sql` provenga de una fuente fidedigna y corresponda a la estructura del sistema de biblioteca (`library_system`).
> 3. **Aislamiento de Operaciones**: Notifique a las demás terminales de la biblioteca que suspendan temporalmente la carga de préstamos o devoluciones durante el proceso de restauración para evitar colisiones de concurrencia.

#### Procedimiento para Exportar (Descargar Respaldo):
1. Inicia sesión como **Administrador** y dirígete a la pestaña **Respaldo BD** en la barra lateral ([`pages/db_tools.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/pages/db_tools.php)).
2. En la sección **Exportar Base de Datos**, haz clic en **"Descargar Copia de Seguridad (.sql)"** (para descarga inmediata a tu equipo) o en **"Crear Respaldo Ahora"** (para almacenarlo en el servidor).
3. El sistema generará un volcado SQL estructurado (`backup_library_system_YYYY-MM-DD_HH-mm-ss.sql`) con todas las tablas, relaciones y datos de la biblioteca.

#### Procedimiento para Restaurar (Importar Respaldo):
1. En la tarjeta **Importar Datos / Restaurar Base de Datos**, haz clic en **"Seleccionar Archivo (.sql)"** y escoge el archivo correspondiente en tu computadora.
2. Marca obligatoriamente la casilla de confirmación de seguridad: *"Entiendo los riesgos y confirmo que deseo restaurar la base de datos"*.
3. Presiona el botón rojo **"Importar Datos / Restaurar Base de Datos"** y acepta la confirmación del navegador.
4. **Indicador de Carga y Bloqueo:** El sistema desplegará automáticamente un overlay modal con animación de carga (*spinner*) y el mensaje *"Importando y Restaurando Base de Datos... Por favor, espere"*, deshabilitando el botón de envío para impedir pulsaciones duplicadas mientras se procesa la información.
5. Al concluir, el sistema notificará el número total de sentencias SQL ejecutadas satisfactoriamente y actualizará los contadores de la biblioteca.

#### Protocolo de Contingencia: ¿Qué hacer ante un fallo durante la carga de un archivo SQL extenso?
Si al subir o procesar un archivo SQL de gran volumen (más de 10 MB o miles de registros) se presenta una interrupción, timeout o error:

1. **Fallo de Límite de Tamaño HTTP o Timeout (HTTP 413, HTTP 504 o recarga en blanco):**
   - **Causa**: PHP o el servidor web (Nginx/Apache) tienen directivas que restringen el tamaño de subida o cortan la conexión antes de terminar.
   - **Medida en Nginx**: Verificar en la configuración (`/etc/nginx/sites-available/default` o `deploy/nginx.conf`) la directiva `client_max_body_size 256M;` y reiniciar con `sudo systemctl restart nginx`.
   - **Medida en PHP**: En el archivo `php.ini` comprobar que los siguientes valores estén configurados:
     ```ini
     upload_max_filesize = 256M
     post_max_size = 256M
     memory_limit = 512M
     max_execution_time = 600
     ```
     Luego reiniciar PHP-FPM: `sudo systemctl restart php8.2-fpm`.
2. **Fallo de Paquete en MySQL / MariaDB (`Error #1153 - Got a packet bigger than 'max_allowed_packet'`):**
   - **Causa**: El volcado SQL incluye bloques de inserción masiva (`INSERT INTO ... VALUES (...)`) que exceden el búfer máximo de red de MySQL.
   - **Medida Inmediata (sin reiniciar base de datos)**: Conéctate a MySQL como root y ejecuta:
     ```sql
     SET GLOBAL max_allowed_packet = 134217728; -- Eleva a 128 MB
     ```
   - **Medida Permanente**: Edita el archivo `my.ini` (en XAMPP) o `/etc/mysql/mariadb.conf.d/50-server.cnf` (en Linux/Debian) y coloca bajo la sección `[mysqld]`:
     ```ini
     max_allowed_packet = 128M
     ```
3. **Fallo de Claves Foráneas (`Error #1451 - Cannot delete or update a parent row: foreign key constraint fails`):**
   - **Causa**: Ocurre principalmente si se intenta importar el archivo mediante clientes externos (como phpMyAdmin) que tienen activada la revisión estricta de claves foráneas entre `transactions` y `users`.
   - **Medida**: En nuestra herramienta web [`pages/db_tools.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/pages/db_tools.php), la instrucción `SET FOREIGN_KEY_CHECKS = 0;` se ejecuta en streaming automáticamente antes de procesar el archivo. Si utilizas phpMyAdmin, **desmarca la casilla "Habilite la revisión de las claves foráneas"** antes de ejecutar la consulta.
4. **Plan de Contingencia Alternativo por Consola (CLI - Inmune a Caídas de Red):**
   - Si la conexión del navegador es inestable o el archivo supera los límites web, ejecute la restauración directamente desde la terminal del sistema operativo:
     ```bash
     # En Servidor Linux / Debian:
     mysql -u root -p library_system < /var/www/Gestion-de-biblioteca/database/database_produccion.sql

     # En Windows (PowerShell con XAMPP):
     c:\xampp\mysql\bin\mysql.exe -u root library_system < "c:\xampp\htdocs\x\Gestion-de-biblioteca\database\database.sql"
     ```
5. **Comprobación de Integridad Post-Restauración:**
   - Acceda al Catálogo de Libros ([`pages/books.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/pages/books.php)) y al Dashboard para constatar que el recuento de títulos, autores y usuarios coincida con el esperado.

### Guía 2.6: ¿Cómo editar Autores, Editoriales y Categorías sin eliminarlos?
1. Dirígete a la sección correspondiente en el menú lateral:
   - **Autores** ([`pages/authors.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/pages/authors.php))
   - **Editoriales** ([`pages/publishers.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/pages/publishers.php))
   - **Categorías / Materias** ([`pages/categories.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/pages/categories.php))
2. En la tabla de registros (o utilizando el buscador en tiempo real), localiza el registro deseado y presiona el botón naranja **"Editar"**.
3. El formulario lateral izquierdo cambiará automáticamente a modo de edición, mostrando el ID y el nombre actual.
4. Corrige el texto en el campo de nombre y presiona **"Actualizar"** (o **"Cancelar"** para descartar).
5. El sistema actualizará el registro inmediatamente y mantendrá la vinculación íntegra con todos los libros existentes.

### Guía 2.7: ¿Cómo alojar el sistema en servidor Nginx y acceder desde cualquier PC por WiFi?
1. **En el servidor Linux (Ubuntu/Debian)**:
   - Clona o copia el repositorio a tu servidor.
   - Ejecuta el script de despliegue automatizado:
   ```bash
   sudo bash deploy/deploy_nginx.sh
   ```
   - El script instalará Nginx, MySQL, PHP-FPM, configurará la base de datos, los permisos, el firewall y ajustará automáticamente los límites de Nginx (`client_max_body_size 256M`, `fastcgi_buffers`) y PHP-FPM (`upload_max_filesize = 256M`, `post_max_size = 256M`, `max_input_vars = 10000`) para soportar importaciones de respaldos SQL pesados sin errores de parámetros ni desconexiones.
2. **Obtener la dirección IP local del servidor en la red WiFi**:
   - En el servidor ejecuta: `hostname -I | awk '{print $1}'` (ejemplo de IP obtenida: `192.168.1.150`).
3. **Acceder desde cualquier computadora, notebook o tablet en la misma red WiFi**:
   - Abre el navegador web (Google Chrome, Firefox, Microsoft Edge, Safari) en cualquier equipo conectado a la misma red WiFi.
   - Escribe en la barra de direcciones:
   ```
   http://192.168.1.150/
   ```
   - ¡Listo! Podrás iniciar sesión con las credenciales de administrador (`admin@biblioteca.com` / `admin123`) y operar la biblioteca de manera simultánea desde varias estaciones de trabajo.

### Guía 2.8: ¿Cómo realizar búsquedas instantáneas en tiempo real y filtrar el catálogo?
*Instructivo paso a paso para el usuario final (Bibliotecarios, Docentes, Alumnos y Administradores).*

> [!TIP]
> **Espacio reservado para captura de pantalla de la interfaz:**
> ![Buscador y Filtros de Catálogo](docs/img/captura_buscador_catalogo.png)
> *(Captura recomendada: barra superior de búsqueda de `pages/books.php` con los selectores "Buscar por:", "Estado:" y la caja de texto en tiempo real).*

El catálogo bibliográfico cuenta con un motor de búsqueda reactivo de respuesta ultrarrápida (latencia inferior a 200 ms) que actualiza los resultados de forma automática mientras el usuario escribe, sin necesidad de presionar la tecla Enter ni recargar la página.

#### Paso 1: Acceder al Catálogo de Libros
- En la barra de navegación lateral izquierda, haz clic en **"Gestionar Libros"** o **"Libros"** ([`pages/books.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/pages/books.php)).

#### Paso 2: Seleccionar el Criterio de Búsqueda
En el menú desplegable **"Buscar por:"**, puedes acotar la búsqueda a un campo específico o realizar un rastreo global:
- **Todos los campos** *(Recomendado para búsquedas rápidas)*: Escanea simultáneamente coincidencias en título, autor, signatura topográfica, ISBN editorial y notas.
- **Título**: Busca exclusivamente por palabras contenidas en el título de la obra.
- **Autor**: Localiza ejemplares por apellido o nombre del autor.
- **Signatura / Ubicación**: Localiza por la clasificación topográfica (sistema CDU y ubicación física en estante, ej. `001 SAG`, `806.0-3 REA`).
- **ISBN Editorial**: Busca por el código ISBN comercial internacional de la edición (ej. `84-08-01645-8`).
- **N° de Inventario**: Localiza por el número patrimonial correlativo único del ejemplar registrado en la biblioteca (ej. `005928`).

#### Paso 3: Filtrar por Estado de Circulación
A la derecha del criterio, utiliza el selector **"Estado:"** para filtrar según la situación del libro:
- **Todos**: Muestra el catálogo completo independientemente de su estado.
- **Disponible**: Filtra únicamente los ejemplares que se encuentran físicamente en la biblioteca y están listos para ser leídos o prestados.
- **Prestado**: Lista exclusivamente los libros que actualmente han sido otorgados en préstamo a estudiantes o docentes.
- **Extraviado**: Muestra ejemplares dados de baja o en proceso de reposición.

#### Paso 4: Escribir el Término de Búsqueda (Tiempo Real)
1. Haz clic en la caja de texto **"Escribe para buscar..."**.
2. Escribe una o varias palabras clave (ej: *"física"*, *"García Márquez"*, *"001 SAG"*).
3. **Comportamiento Reactivo (*Debounce*):** No es necesario presionar ningún botón. El sistema espera 200 milisegundos desde la última tecla presionada y envía una consulta asíncrona por detrás. La tabla de libros se actualizará instantáneamente con los primeros 25 resultados que coincidan.

> [!TIP]
> **Espacio reservado para captura de pantalla de resultados:**
> ![Resultados de Búsqueda y Paginación Instantánea](docs/img/captura_resultados_busqueda.png)
> *(Captura recomendada: tabla de resultados con celdas de Signatura, Título, Materia, Autor, Estado badge y paginación inferior).*

#### Paso 5: Interpretar la Tabla de Resultados y Acciones
- **Inventario / ISBN**: N° patrimonial correlativo y código ISBN de la edición.
- **Signatura**: Ubicación topográfica en la estantería física de la biblioteca.
- **Título / Materia**: Nombre completo de la obra y su clasificación temática (hacer clic en el título abre la Ficha Técnica Rápida del ejemplar).
- **Autor**: Autor principal del ejemplar.
- **Estado**: Etiqueta visual indicativa (`Disponible` en verde, `Prestado` en amarillo/naranja, `Extraviado` en rojo).
- **Acciones (solo Bibliotecarios y Administradores)**:
  - Botón azul **"Editar"**: Modifica los metadatos del libro en [`pages/edit_book.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/pages/edit_book.php).
  - Botón rojo **"Borrar"**: Elimina el libro del catálogo tras confirmación. *(Nota: Si el libro está prestado, el botón se bloquea automáticamente para proteger la integridad del préstamo).*

#### Paso 6: Paginación y Restablecimiento
- En la zona inferior de la tabla se indica el recuento total de libros coincidentes y los controles de paginación (`« Anterior` / `Siguiente »`).
- Para volver a ver todo el catálogo, simplemente borra el texto de la caja de búsqueda o haz clic en el logotipo de la biblioteca.

---

### Guía 2.9: Solución a Fallas y Problemas Comunes (Troubleshooting)
*Guía de diagnóstico y resolución rápida para usuarios finales y administradores del sistema.*

#### 1. Falla de Permisos al Generar Respaldo en Servidor Linux/Debian
- **Síntoma / Mensaje de Error:**
  `Error al generar respaldo: No se pudo abrir el archivo de destino para escritura.`
- **Causa Raíz:** En servidores Linux, el proceso web (Nginx / PHP-FPM) corre bajo el usuario del sistema `www-data`. Si la carpeta `backups/` fue clonada o creada por el usuario `debian`, `www-data` no tiene permisos para crear o escribir archivos `.sql`.
- **Solución Rápida:** Conéctate por SSH al servidor y ejecuta:
  ```bash
  sudo mkdir -p /var/www/Gestion-de-biblioteca/backups
  sudo chown -R www-data:www-data /var/www/Gestion-de-biblioteca/backups
  sudo chmod -R 777 /var/www/Gestion-de-biblioteca/backups
  ```

#### 2. Falla en `git pull` por Modificación Local en `config.php`
- **Síntoma / Mensaje de Error:**
  `error: Los cambios locales de los siguientes archivos serán sobrescritos al fusionar: config.php`
  `Por favor, confirma tus cambios o aguárdalos antes de fusionar. Abortando.`
- **Causa Raíz:** En el servidor Debian se personalizaron credenciales de MySQL (usuario o contraseña) en `config.php`. Git protege los cambios locales impidiendo que la nueva versión del repositorio los sobreescriba.
- **Solución Rápida:** Guarda tus cambios temporalmente en el baúl de Git, descarga la última versión y vuelve a aplicar tu configuración local:
  ```bash
  cd /var/www/Gestion-de-biblioteca
  git stash
  git pull origin main
  git stash pop
  ```

#### 3. Error `#1451` al Importar Base de Datos en phpMyAdmin
- **Síntoma / Mensaje de Error:**
  `#1451 - No puede deletar una línea padre: falla de clave extranjera constraint`
  `DROP TABLE IF EXISTS users;`
- **Causa Raíz:** La tabla de transacciones de préstamos (`transactions`) posee una clave foránea referenciando a `users`. Si se ejecuta la sentencia de borrado con la validación de claves foráneas activa, MySQL bloquea el comando para evitar dejar registros huérfanos.
- **Solución Rápida:**
  - **En phpMyAdmin**: Antes de presionar **"Continuar"**, desmarca la casilla **"Habilite la revisión de las claves foráneas"** (ubicada justo arriba del botón Continuar).
  - **Desde la Aplicación**: Utiliza directamente el módulo [`pages/db_tools.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/pages/db_tools.php), el cual ejecuta automáticamente `SET FOREIGN_KEY_CHECKS = 0;` en el flujo de importación.

#### 4. Error `#1153` por Tamaño de Paquete en MySQL (`max_allowed_packet`)
- **Síntoma / Mensaje de Error:**
  `MySQL ha dicho: #1153 - Obtenido un paquete mayor que 'max_allowed_packet'`
- **Causa Raíz:** El archivo `.sql` contiene sentencias `INSERT` compuestas con cientos de registros que sobrepasan el tamaño del búfer configurado por defecto en MySQL (16 MB).
- **Solución Rápida:**
  - Abre la consola de MySQL o phpMyAdmin y ejecuta:
    ```sql
    SET GLOBAL max_allowed_packet = 134217728; -- Configura 128 MB
    ```
  - Para persistirlo de forma definitiva, coloca en tu archivo `my.ini` (XAMPP) o `my.cnf` (Linux) bajo `[mysqld]`: `max_allowed_packet = 128M`.

#### 5. ¿Por qué no puedo eliminar un libro del catálogo?
- **Síntoma / Mensaje de Error:**
  `No se puede eliminar el libro '...' porque actualmente se encuentra prestado a un alumno o lector. Primero debes registrar su devolución en el módulo de Préstamos.`
- **Causa Raíz:** Aplicación estricta de la regla de negocio **RN-09**. El sistema prohíbe taxativamente la eliminación física de cualquier libro que tenga un préstamo abierto o mantenga el estado `'Prestado'`.
- **Solución:**
  1. Dirígete al módulo de **Préstamos** ([`pages/issue_books.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/pages/issue_books.php)).
  2. Localiza el ejemplar en la tabla de **Libros Actualmente Prestados**.
  3. Haz clic en el botón verde **"Devolver"**.
  4. Una vez restituido a estado `'Disponible'`, regresa al catálogo y podrás eliminarlo normalmente si así se requiere.

#### 6. Iconos Aparecen como Rectángulos Vacíos `[]` en Computadoras Antiguas
- **Síntoma:** En equipos con Windows 7, Windows 8 o navegadores antiguos en la biblioteca, los botones mostraban rectángulos en lugar de iconos.
- **Causa Raíz:** Las versiones heredadas del sistema operativo carecen de soporte nativo para la tipografía de emojis modernos de Unicode.
- **Solución Implementada:** El sistema eliminó la dependencia de emojis gráficos y utiliza botones semánticos universales en CSS y texto plano (`Editar`, `Borrar`, `Devolver`, `Renovar`), garantizando compatibilidad retroactiva completa sin degradación visual.

#### 7. El Buscador no Muestra Resultados o no Responde al Escribir
- **Síntoma:** Al escribir en la caja de búsqueda, la tabla queda congelada o no refleja cambios recientes.
- **Causa Raíz:** Memoria caché estática acumulada en el navegador web local.
- **Solución:** Presiona la combinación de teclas **`Ctrl + F5`** (en Windows/Linux) o **`Cmd + Shift + R`** (en macOS) para forzar la recarga limpia de los scripts JavaScript y hojas de estilo.

---

## 📖 Cuadrante 3: Referencia Técnica (Reference)
*Especificaciones técnicas formales, diccionarios de datos, requisitos y contratos de la API.*

### 3.1 Requisitos Funcionales y No Funcionales

#### Requisitos Funcionales (RF)
* **RF-01 (Autenticación y Control de Accesos - RBAC)**: El sistema debe autenticar a los usuarios mediante credenciales encriptadas y restringir el acceso a los módulos operativos de acuerdo con el rol asignado (`Administrador`, `Bibliotecario`, `Lector`).
* **RF-02 (Gestión del Catálogo Bibliográfico Extendido)**: El sistema debe proporcionar operaciones CRUD para libros, incluyendo número de inventario/ISBN, título, autor, categoría/materia, editorial, lugar de editorial, fecha de publicación, estantería/signatura, notas internas y observaciones (diseñado con una interfaz ágil y sin sobrecarga de imágenes de portada para máxima velocidad en terminales escolares).
* **RF-03 (Búsqueda en Tiempo Real y Paginación Asíncrona)**: El sistema debe permitir búsquedas multicriterio instantáneas mediante AJAX (título, autor, inventario, categoría, editorial, lugar editorial) con paginación optimizada a 25 registros por página.
* **RF-04 (Gestión del Ciclo de Préstamos y Devoluciones con Turno y Curso)**: El sistema debe emitir préstamos a ejemplares disponibles registrando alumno/a, documento, turno escolar (`Mañana`, `Tarde`, `Noche`) y curso (ej. "3ro A"), y permitir la devolución con 1 clic registrando la fecha/hora real de restitución.
* **RF-05 (Tablero de Control e Indicadores en Vivo)**: El sistema debe presentar un panel informativo consolidado en tiempo real con recuento de inventario, estado de préstamos y el estado operativo del establecimiento (Abierto/Cerrado) basado en horarios configurados.
* **RF-06 (Módulo de Respaldo, Restauración y Automatización Mensual)**: Los administradores deben poder descargar un volcado SQL estructurado completo (`.sql`), restaurar la base de datos por flujo streaming y contar con respaldos mensuales automáticos con rotación FIFO (retención de hasta 10 copias más recientes).
* **RF-07 (Acceso Multiestación en Red Local WiFi vía Nginx)**: El sistema debe estar configurado para servirse mediante Nginx y PHP-FPM, permitiendo acceso simultáneo desde cualquier equipo conectado a la misma red WiFi mediante la IP del servidor.

#### Requisitos No Funcionales (RNF)
* **RNF-01 (Rendimiento y Tiempo de Respuesta)**: Las consultas de búsqueda y paginación sobre catálogos de más de 7.500 registros deben responder en menos de **300 ms** utilizando cláusulas SQL `LIMIT / OFFSET` e índices relacionales.
* **RNF-02 (Seguridad y Resistencia a Inyecciones SQL)**: Las contraseñas deben cifrarse con el algoritmo **bcrypt** (`password_hash`). La capa de acceso a datos debe operar mediante **PDO** con sentencias preparadas nativas y emulación desactivada (`ATTR_EMULATE_PREPARES => false`).
* **RNF-03 (Compatibilidad y Cero Dependencias Pesadas)**: La interfaz debe construirse en **CSS Vainilla** y JavaScript estándar (**Vanilla JS / XMLHttpRequest / Fetch**), permitiendo su funcionamiento en navegadores modernos y estaciones de trabajo heredadas sin frameworks pesados.
* **RNF-04 (Organización Modular y Mantenibilidad)**: El código fuente debe estar estructurado en directorios semánticos desacoplados (`pages/`, `api/`, `includes/`, `database/`, `deploy/`, `docs/`, `uploads/`).

---

### 3.2 Matriz de Trazabilidad de Requisitos

| ID Requisito | Descripción | Regla de Negocio | Caso de Uso | Componentes y Archivos | Tabla(s) BD | Estado |
| :---: | :--- | :---: | :---: | :--- | :--- | :---: |
| **RF-01** | Autenticación y RBAC | RN-02, RN-05 | CU-01 | [`login.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/login.php), [`auth.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/auth.php), [`includes/header.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/includes/header.php) | `users` | Operativo |
| **RF-02** | CRUD de Catálogo Extendido | RN-04 | CU-03 | [`pages/add_book.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/pages/add_book.php), [`pages/edit_book.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/pages/edit_book.php), [`pages/delete_book.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/pages/delete_book.php) | `books`, `authors`, `categories`, `publishers` | Operativo |
| **RF-03** | Búsqueda AJAX y Paginación | N/A | CU-02 | [`pages/books.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/pages/books.php), [`api/search_ajax.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/api/search_ajax.php) | `books`, `authors`, `categories`, `publishers` | Operativo |
| **RF-04** | Préstamos, Turnos y Cursos | RN-01, RN-03 | CU-04, CU-05 | [`pages/issue_books.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/pages/issue_books.php), [`api/search_books_json.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/api/search_books_json.php) | `books`, `transactions`, `users` | Operativo |
| **RF-05** | Dashboard e Indicadores | N/A | N/A | [`pages/dashboard.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/pages/dashboard.php) | `books`, `authors`, `categories`, `events_schedule` | Operativo |
| **RF-06** | Exportar / Importar y Backup Mensual | RN-02 | CU-06 | [`pages/db_tools.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/pages/db_tools.php), [`api/export_db.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/api/export_db.php), [`includes/backup_manager.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/includes/backup_manager.php), [`scripts/cron_backup.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/scripts/cron_backup.php) | Todas las tablas | Operativo |
| **RF-07** | Red Local WiFi con Nginx | N/A | N/A | [`deploy/nginx.conf`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/deploy/nginx.conf), [`deploy/deploy_nginx.sh`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/deploy/deploy_nginx.sh) | N/A | Operativo |
| **RNF-01** | Rendimiento < 300 ms | N/A | CU-02 | [`api/search_ajax.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/api/search_ajax.php) | Todas las tablas | Operativo |
| **RNF-02** | Cifrado y Sentencias Preparadas | RN-05 | CU-01 | [`config.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/config.php), [`auth.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/auth.php), [`pages/users.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/pages/users.php) | `users` | Operativo |
| **RNF-03** | Portabilidad y Cero Dependencias | N/A | CU-02, CU-04 | [`style.css`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/style.css), Vanilla JS | N/A | Operativo |
| **RNF-04** | Estructura Modular Limpia | N/A | N/A | `pages/`, `api/`, `includes/`, `database/`, `deploy/` | N/A | Operativo |

---

### 3.3 Diccionario de Datos y Esquema de Base de Datos

#### Tabla: `users`
Almacena las cuentas de acceso del personal y lectores.
- `id` (INT, PK, AUTO_INCREMENT): Identificador único del usuario.
- `nombre` (VARCHAR(100), NOT NULL): Nombre del usuario para presentación.
- `email` (VARCHAR(100), NOT NULL, UNIQUE): Correo electrónico y clave de inicio de sesión.
- `password` (VARCHAR(255), NOT NULL): Hash Bcrypt de la contraseña.
- `rol` (ENUM('Administrador', 'Bibliotecario', 'Lector'), NOT NULL, DEFAULT 'Lector'): Nivel de privilegios RBAC.
- `created_at` (TIMESTAMP, DEFAULT CURRENT_TIMESTAMP): Marca temporal de creación.

#### Tabla: `books`
Almacena el catálogo de títulos y ejemplares bibliográficos.
- `id` (INT, PK, AUTO_INCREMENT): Identificador del registro.
- `titulo` (VARCHAR(255), NOT NULL): Título principal del libro.
- `isbn` (VARCHAR(50), NULL): Número de inventario interno del ejemplar.
- `signatura` (VARCHAR(100), NULL): **[NUEVO]** Signatura topográfica (ubicación en estantería según CDU / autor).
- `isbn_editorial` (VARCHAR(50), NULL): **[NUEVO]** Código ISBN comercial internacional de la editorial.
- `author_id` (INT, FK -> authors.id, NULL): Autor asociado (`ON DELETE SET NULL`).
- `publisher_id` (INT, FK -> publishers.id, NULL): Casa editorial (`ON DELETE SET NULL`).
- `lugar_editorial` (VARCHAR(255), NULL): **[NUEVO]** Lugar/ciudad de la editorial (ej. Buenos Aires).
- `fecha_publicacion` (DATE, NULL): **[NUEVO]** Fecha en que fue publicado el libro (restringida a hoy o pasado).
- `category_id` (INT, FK -> categories.id, NULL): Clasificación temática o Materia (`ON DELETE SET NULL`).
- `rack_id` (INT, FK -> racks.id, NULL): Estante o ubicación física (`ON DELETE SET NULL`).
- `imagen` (VARCHAR(255), NULL): Columna de compatibilidad histórica (en desuso en favor de interfaz ligera sin portadas).
- `notas` (TEXT, NULL): **[NUEVO]** Notas internas del ejemplar (opcional).
- `observacion` (TEXT, NULL): **[NUEVO]** Observaciones adicionales sobre el libro.
- `estado` (ENUM('Disponible', 'Prestado', 'Extraviado'), DEFAULT 'Disponible'): Estado de circulación.
- `created_at` (TIMESTAMP, DEFAULT CURRENT_TIMESTAMP): Fecha de registro en catálogo.

#### Tabla: `transactions`
Registro de movimientos transaccionales de préstamos y devoluciones.
- `id` (INT, PK, AUTO_INCREMENT): Identificador de la transacción.
- `book_id` (INT, FK -> books.id, CASCADE): Libro involucrado.
- `user_id` (INT, FK -> users.id, SET NULL, NULL): Lector registrado (si aplica).
- `lector_nombre` (VARCHAR(255), NULL): Nombre y apellido del alumno/a o solicitante.
- `lector_documento` (VARCHAR(50), NULL): DNI/Cédula del solicitante.
- `turno` (ENUM('Mañana', 'Tarde', 'Noche'), NULL): **[NUEVO]** Turno escolar del alumno.
- `curso` (VARCHAR(50), NULL): **[NUEVO]** Curso del alumno (ej. "3ro A", "1º 2da").
- `librarian_id` (INT, FK -> users.id, CASCADE): Funcionario que emitió o recibió el libro.
- `accion` (ENUM('Prestamo', 'Devolucion', 'Ingreso'), NOT NULL): Tipo de movimiento.
- `fecha_hora` (TIMESTAMP, DEFAULT CURRENT_TIMESTAMP): Momento exacto de la operación.
- `fecha_devolucion_esperada` (DATE, NULL): Fecha límite comprometida de devolución.
- `fecha_devolucion_real` (DATETIME, NULL): **[NUEVO]** Momento exacto en que se devuelve el ejemplar.

#### Tablas de Catálogo Auxiliar:
- **`authors`**: `id` (PK), `name` (VARCHAR(255), NOT NULL), `created_at`.
- **`categories`**: `id` (PK), `name` (VARCHAR(255), NOT NULL), `created_at`.
- **`publishers`**: `id` (PK), `name` (VARCHAR(255), NOT NULL), `created_at`.
- **`racks`**: `id` (PK), `name` (VARCHAR(255), NOT NULL).
- **`events_schedule`**: `id` (PK), `tipo` (ENUM), `titulo` (VARCHAR(255)), `descripcion` (TEXT), `fecha_inicio`, `fecha_fin`.

---

### 3.4 Diagrama Entidad-Relación (DER)

El diagrama visual de relaciones se encuentra almacenado de forma desacoplada en [`docs/der_sistema.png`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/docs/der_sistema.png):

![Diagrama Entidad Relación](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/docs/der_sistema.png)

```mermaid
erDiagram
    AUTHORS ||--o{ BOOKS : "escribe (0..N)"
    CATEGORIES ||--o{ BOOKS : "clasifica (0..N)"
    PUBLISHERS ||--o{ BOOKS : "publica (0..N)"
    RACKS ||--o{ BOOKS : "ubica (0..N)"
    BOOKS ||--o{ TRANSACTIONS : "participa_en (0..N)"
    USERS ||--o{ TRANSACTIONS : "gestiona_como_librarian (0..N)"
    USERS ||--o{ TRANSACTIONS : "solicita_como_lector (0..N)"

    BOOKS {
        int id PK
        string titulo
        string isbn
        int author_id FK
        int publisher_id FK
        string lugar_editorial
        date fecha_publicacion
        int category_id FK
        int rack_id FK
        string imagen
        text notas
        text observacion
        string estado
    }
    TRANSACTIONS {
        int id PK
        int book_id FK
        int user_id FK
        string lector_nombre
        string lector_documento
        string turno
        string curso
        int librarian_id FK
        string accion
        timestamp fecha_hora
        date fecha_devolucion_esperada
        datetime fecha_devolucion_real
    }
    USERS {
        int id PK
        string nombre
        string email UK
        string password
        string rol
    }
```

---

### 3.5 Especificación de Endpoints y Rutas HTTP

| Ruta | Método | Parámetros | Formato de Retorno | Descripción |
| :--- | :---: | :--- | :---: | :--- |
| [`/api/search_ajax.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/api/search_ajax.php) | `GET` | `search` (string), `filter` (string), `page` (int) | `text/html` (fragmento) | Devuelve las filas de la tabla de libros filtradas por título, autor, inventario o lugar editorial y la paginación. |
| [`/api/search_books_json.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/api/search_books_json.php) | `GET` | `q` (string) | `application/json` | Devuelve libros coincidentes por título, autor, categoría y número de inventario/ID (con conteo de copias disponibles y estado actual para retroalimentación en préstamos). |
| [`/api/search_entities_json.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/api/search_entities_json.php) | `GET` | `type` (`authors`, `publishers`, `categories`), `q` (string) | `application/json` | Devuelve sugerencias de entidades coincidentes para campos interactivos. |
| [`/api/export_db.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/api/export_db.php) | `GET` | Ninguno (Requiere Admin) | `application/sql` (archivo adjunto) | Genera y descarga un volcado SQL streaming completo de la base de datos `library_system`. |
| [`/pages/db_tools.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/pages/db_tools.php) | `POST` | `sql_file` (file), `confirm_restore` (flag) | Redirección 302 con Flash Message | Importa y ejecuta un archivo `.sql` de restauración con deshabilitación de claves foráneas. |
| [`/pages/issue_books.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/pages/issue_books.php) | `POST` | `issue_book`, `book_id`, `lector_nombre`, `turno`, `curso`, `lector_documento` | Redirección 302 | Registra el préstamo de un libro con turno, curso y fecha límite de 1 semana. |
| [`/pages/issue_books.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/pages/issue_books.php) | `GET` | `renew_book` (int, ID del libro) | Redirección 302 | Extiende la fecha límite de devolución del préstamo por 1 semana (7 días adicionales). |
| [`/pages/issue_books.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/pages/issue_books.php) | `GET` | `return_book` (int, ID del libro) | Redirección 302 | Procesa la devolución registrando `fecha_devolucion_real = NOW()` y restituye estado `Disponible`. |

---

## 💡 Cuadrante 4: Explicación y Conceptos (Explanation)
*Orientado a la comprensión de alto nivel, justificación de arquitectura y visión del dominio.*

### 4.1 Arquitectura y Filosofía del Sistema

El diseño del sistema responde a una premisa de **eficiencia máxima con dependencia cero**:
1. **PHP 8 Nativo con PDO**: Se priorizó el desarrollo sin frameworks externos (como Laravel o Symfony) para garantizar que el aplicativo pueda ejecutarse en cualquier servidor LAMP/WAMP básico, servidores locales institucionales o computadoras de bajo rendimiento sin requerir herramientas complejas como Composer o Node en tiempo de ejecución.
2. **Desacoplamiento asíncrono liviano**: En lugar de recargar páginas completas con miles de libros, el catálogo utiliza un mecanismo de búsqueda reactiva con *debounce* de 200 ms. Al escribir, se consultan exclusivamente 25 registros por petición, reduciendo drásticamente el consumo de memoria en el servidor.
3. **Docs-as-Code**: Toda la documentación vive dentro del mismo repositorio y versionada junto al código, garantizando que los diagramas, requisitos y guías evolucionen al unísono con el desarrollo.

---

### 4.2 Reglas de Negocio del Dominio (RN)

1. **RN-01 (Unicidad y Disponibilidad de Ejemplar)**: Un libro sólo puede registrarse en préstamo si su estado actual en la base de datos es exactamente `'Disponible'`. No es posible prestar libros en estado `'Prestado'` ni `'Extraviado'`.
2. **RN-02 (Control de Permisos por Rol - RBAC)**:
   - **Lector**: Acceso exclusivo a consulta de catálogo y búsquedas (modo lectura).
   - **Bibliotecario**: Puede crear, editar y consultar libros, autores, categorías y editoriales.
   - **Administrador**: Posee control total sobre el sistema, incluyendo la gestión de usuarios y la administración de préstamos/devoluciones.
3. **RN-03 (Trazabilidad e Inmutabilidad de Transacciones)**: Toda acción que altere el estado de un libro genera un registro inmutable en la tabla `transactions`, registrando el libro, el lector (nombre/documento), el bibliotecario/administrador responsable que ejecutó la operación y la fecha/hora exacta.
4. **RN-04 (Protección de Integridad en Autores y Desvinculación Suave en Clasificaciones)**:
   - **Autores**: Quedan estrictamente protegidos contra eliminación si poseen libros asociados en el catálogo. El sistema consulta las obras vinculadas, muestra los títulos asociados y cancela la operación, exigiendo reasignar o eliminar los libros previamente. Solo se permite eliminar un autor si su conteo de libros asociados es estrictamente cero.
   - **Categorías, Editoriales y Estantes**: Conservan la desvinculación suave (`ON DELETE SET NULL`) en base de datos para evitar la pérdida accidental de registros de catálogo.
5. **RN-05 (Unicidad de Identidad de Usuario)**: Cada usuario registrado debe poseer un correo electrónico (`email`) único dentro del sistema. No se permite la duplicación de cuentas.
6. **RN-06 (Validación Estricta de Formato de Documento / DNI)**: El documento de identidad ingresado en los préstamos es saneado y validado para aceptar exclusivamente entre 7 y 8 dígitos numéricos (patrón `/^[0-9]{7,8}$/`), previniendo caracteres extraños, espacios o longitudes desproporcionadas tanto en el cliente como en la transacción del servidor.
7. **RN-07 (Validación Estricta de Usuarios y Credenciales)**: El nombre de usuario solo acepta caracteres alfabéticos, espacios y acentos (longitud entre 3 y 60 caracteres), impidiendo símbolos especiales como `@, #, $, %, etc.`; el correo electrónico debe cumplir formato RFC con dominio y TLD válido (máx. 80 caracteres), incorporando validación de dominio con detección de errores tipográficos en proveedores comunes (bloqueo y sugerencia de corrección para errores como `@gma.com` -> `@gmail.com`, `@hotm.com` -> `@hotmail.com`, `@outlok.com` -> `@outlook.com`) y verificación de registros de correo en dominios personalizados; y la contraseña debe poseer una longitud segura entre 6 y 30 caracteres.
8. **RN-08 (Validación Cronológica de Publicación)**: La fecha de publicación de un libro no puede ser posterior a la fecha actual (`CURRENT_DATE`), bloqueando fechas futuras tanto en la interfaz de usuario como en el procesamiento del servidor para preservar la coherencia bibliográfica.
9. **RN-09 (Bloqueo Estricto de Eliminación de Ejemplares en Préstamo Activo)**:
   - **Contexto y Regla**: Ningún libro que se encuentre en circulación activa puede ser eliminado física ni lógicamente de la base de datos mientras no haya sido restituido a las instalaciones de la biblioteca.
   - **Mecanismo de Doble Barrera**:
     - *Barrera en Interfaz (Frontend)*: En la vista de catálogo ([`pages/books.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/pages/books.php)) y en los resultados dinámicos ([`api/search_ajax.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/api/search_ajax.php)), si un ejemplar tiene estado `'Prestado'`, el botón "Borrar" se presenta visualmente atenuado (`opacity: 0.65; cursor: not-allowed;`) y neutraliza el evento de eliminación, disparando una notificación inmediata: *"No se puede eliminar el libro porque actualmente se encuentra prestado. Primero debes registrar su devolución en el módulo de Préstamos."*
     - *Barrera en Servidor (Backend)*: Si un usuario intenta forzar la acción mediante acceso directo a [`pages/delete_book.php?id=X`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/pages/delete_book.php), el script comprueba obligatoriamente dos factores: (1) si el estado del libro es `'Prestado'`, o (2) si existe en la tabla `transactions` un préstamo activo (`accion = 'Prestamo' AND fecha_devolucion_real IS NULL`). Si cualquiera de las dos condiciones se verifica, el controlador cancela la operación de forma atómica, no remueve la imagen del disco ni altera la base de datos, y redirige a la vista de libros desplegando un banner de advertencia (`$_SESSION['error_msg']`).
   - **Trazabilidad y Auditoría**: Esta regla garantiza que el historial forense de transacciones no quede huérfano y que ningún lector figure como depositario de un ejemplar inexistente en el catálogo.

---

### 4.3 Casos de Uso (CU) y Diagramas de Interacción

```mermaid
flowchart TD
    subgraph Actores
        L[Lector]
        B[Bibliotecario]
        A[Administrador]
    end

    subgraph CasosDeUso [Casos de Uso Principales]
        CU1([CU-01: Iniciar Sesión])
        CU2([CU-02: Búsqueda AJAX en Vivo])
        CU3([CU-03: Alta/Edición de Libros])
        CU4([CU-04: Registrar Préstamo])
        CU5([CU-05: Procesar Devolución])
        CU6([CU-06: Exportar/Restaurar BD])
    end

    L --> CU1
    L --> CU2

    B --> CU1
    B --> CU2
    B --> CU3

    A --> CU1
    A --> CU2
    A --> CU3
    A --> CU4
    A --> CU5
    A --> CU6
```

#### Especificación Detallada:
* **CU-01: Iniciar Sesión (Autenticación)**
  - *Actores*: Lector, Bibliotecario, Administrador.
  - *Precondición*: Cuenta existente en la base de datos.
  - *Flujo*: El usuario envía correo y contraseña a [`login.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/login.php). El servidor valida el hash vía `password_verify()`. Si coincide, almacena los datos en la sesión PHP y redirige a [`pages/dashboard.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/pages/dashboard.php).

* **CU-02: Búsqueda y Filtrado en Tiempo Real**
  - *Actores*: Todos los roles.
  - *Precondición*: Sesión válida.
  - *Flujo*: En [`pages/books.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/pages/books.php), el usuario teclea en el buscador. El script cliente espera 200 ms y solicita [`api/search_ajax.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/api/search_ajax.php). El servidor consulta con `LIKE` indexado y devuelve el HTML de los 25 resultados que reemplaza la tabla al instante.

* **CU-03: Registrar/Editar Libro en el Catálogo**
  - *Actores*: Bibliotecario, Administrador.
  - *Precondición*: Permisos de edición.
  - *Flujo*: A través de [`pages/add_book.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/pages/add_book.php) o [`pages/edit_book.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/pages/edit_book.php), el usuario suministra título, autor, editorial, lugar de la editorial, fecha de publicación, categoría, notas u observaciones, persistiendo la ficha en `books`.

* **CU-04: Registrar Préstamo de Libro con Turno y Curso**
  - *Actores*: Administrador.
  - *Precondición*: Libro con estado `'Disponible'`.
  - *Flujo*: En [`pages/issue_books.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/pages/issue_books.php), se busca el libro disponible mediante `search_books_json.php`, se ingresan los datos del alumno/a, el turno escolar (`Mañana`, `Tarde`, `Noche`), el curso y documento opcional. En una transacción atómica, se inserta la fila en `transactions` y se actualiza el libro a `'Prestado'`.

* **CU-05: Registrar Devolución de Libro**
  - *Actores*: Administrador.
  - *Precondición*: Libro con estado `'Prestado'`.
  - *Flujo*: En [`pages/issue_books.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/pages/issue_books.php), se presiona "Devolver". Se inserta una transacción de acción `'Devolucion'`, se registra `fecha_devolucion_real = NOW()` y se restituye el libro al estado `'Disponible'`.

* **CU-06: Exportar y Restaurar Base de Datos**
  - *Actores*: Administrador.
  - *Precondición*: Rol Administrador autenticado.
  - *Flujo*: En [`pages/db_tools.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/pages/db_tools.php), el usuario puede descargar el volcado SQL completo vía [`api/export_db.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/api/export_db.php) o subir un archivo `.sql` para restaurar tablas e información con desactivación temporal de claves foráneas.

---

### 4.4 Historial Detallado de Cambios

| Fase / Fecha | Archivo / Componente | Justificación y Cambio Implementado |
| :--- | :--- | :--- |
| **Inicialización DB** | [`database/database.sql`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/database/database.sql) | Se reestructuró el DDL para asegurar claves foráneas, restricciones de integridad y usuario inicial. |
| **Seguridad PDO** | [`config.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/config.php) | Se forzó `ATTR_EMULATE_PREPARES => false` y manejo de excepciones estructuradas para abortar en caso de caída de base de datos sin exponer credenciales. |
| **Migración Aguapay** | [`scripts_migracion/migrate_aguapay.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/scripts_migracion/migrate_aguapay.php) | Corrección de rutas relativas con `dirname(__DIR__)` y transacciones por lotes para importar 7.756 libros, 1.118 autores, 394 categorías y 288 editoriales sin desbordar memoria. |
| **Motor Asíncrono** | [`api/search_ajax.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/api/search_ajax.php) | Sustitución del filtrado síncrono monolítico por un renderizador de fragmentos HTML con debounce en el cliente. |
| **Selector de Préstamos** | [`api/search_books_json.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/api/search_books_json.php) | Creación de endpoint JSON ligero con límite de 20 sugerencias con autor e inventario para el selector en tiempo real. |
| **Transacciones Atómicas** | [`pages/issue_books.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/pages/issue_books.php) | Implementación de bloques `$pdo->beginTransaction()` / `$pdo->commit()` para garantizar consistencia entre el cambio de estado del libro y el log de auditoría. |
| **Validación DNI Préstamos** | [`pages/issue_books.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/pages/issue_books.php) | Restricción estricta de dígitos numéricos con sanitización y validación regex en servidor. |
| **Protección de Autores** | [`pages/authors.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/pages/authors.php), [`api/search_ajax.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/api/search_ajax.php) | Bloqueo activo de eliminación si el autor tiene libros asociados, listando los títulos involucrados y abortando el borrado para evitar desvinculaciones destructivas. |
| **Buscadores Asíncronos** | [`pages/add_book.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/pages/add_book.php), [`pages/edit_book.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/pages/edit_book.php), [`api/search_entities_json.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/api/search_entities_json.php) | Autocompletado AJAX con debounce (250 ms) para autores, editoriales y categorías. |
| **Reestructuración Modular v2** | `pages/`, `api/`, `database/`, `deploy/`, `docs/` | Se reorganizó la raíz desparramada en subdirectorios semánticos limpios, actualizando todas las dependencias `require_once`, redirecciones `header()`, rutas AJAX y enlaces del sidebar. |
| **Campos Extendidos en Libros** | [`database/migrations/001_add_book_fields.sql`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/database/migrations/001_add_book_fields.sql), [`pages/add_book.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/pages/add_book.php), [`pages/edit_book.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/pages/edit_book.php), [`pages/books.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/pages/books.php), [`api/search_ajax.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/api/search_ajax.php) | Incorporación de `lugar_editorial`, `fecha_publicacion`, `notas` y `observacion` en el esquema, formularios y vistas de catálogo con búsqueda en tiempo real. |
| **Campos de Turno y Curso en Préstamos** | [`database/migrations/002_add_loan_fields.sql`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/database/migrations/002_add_loan_fields.sql), [`pages/issue_books.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/pages/issue_books.php) | Incorporación de campos `turno` (Mañana/Tarde/Noche), `curso` y `fecha_devolucion_real`. Reestructuración de la tabla de préstamos activos mostrando Nº de Inventario, Fecha, Título, Autor, Alumno/a, Turno, Curso y Devolución con 1 clic. |
| **Módulo Respaldo y Restauración BD** | [`pages/db_tools.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/pages/db_tools.php), [`api/export_db.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/api/export_db.php), [`includes/sidebar.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/includes/sidebar.php) | Nueva pestaña exclusiva para Administradores con exportación streaming SQL pura sin dependencias y motor de restauración con control de claves foráneas y confirmación de seguridad. |
| **Servidor Nginx y Acceso Red Local WiFi** | [`deploy/nginx.conf`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/deploy/nginx.conf), [`deploy/deploy_nginx.sh`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/deploy/deploy_nginx.sh) | Configuración de servidor Nginx con PHP-FPM y firewall UFW abierto en puerto 80 para permitir acceso concurrente desde cualquier PC o dispositivo conectado al mismo WiFi. |
| **Validaciones y Buscador Préstamos** | [`pages/users.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/pages/users.php), [`api/search_books_json.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/api/search_books_json.php), [`pages/issue_books.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/pages/issue_books.php), [`pages/add_book.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/pages/add_book.php), [`pages/edit_book.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/pages/edit_book.php) | Restricción de caracteres y longitudes en usuarios (nombre alfabético 3-60 car., email estricto máx 80 car. con detector y asistente de typos para Gmail/Hotmail/Outlook/Yahoo y verificación de dominio, contraseña 6-30 car.); mejora multidimensional del buscador de préstamos por título, autor, categoría y número de inventario con retroalimentación clara de ejemplares no disponibles (extraviados/prestados); y restricción de fecha de publicación a pasado o presente (bloqueo de fechas futuras) en backend y frontend. |
| **Signatura Topográfica, ISBN y Materias** | [`database/migrations/003_add_signatura_and_isbn.sql`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/database/migrations/003_add_signatura_and_isbn.sql), [`config.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/config.php), [`pages/books.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/pages/books.php), [`pages/issue_books.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/pages/issue_books.php), [`pages/categories.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/pages/categories.php), [`includes/sidebar.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/includes/sidebar.php), [`pages/add_book.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/pages/add_book.php), [`pages/edit_book.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/pages/edit_book.php), [`api/search_ajax.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/api/search_ajax.php), [`api/search_books_json.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/api/search_books_json.php) | Incorporación de columnas dedicadas `signatura` (topográfica) e `isbn_editorial` con índices en `books`, migración automática autorreparable en `config.php` extrayendo datos existentes desde `observacion`, visualización de celdas y filtros dedicados en catálogos y préstamos, y adaptación de nomenclatura institucional a "Materia" en toda la interfaz. |
| **Respaldo Automatizado, Permisos y Bloqueo de Borrado de Libros Prestados** | [`pages/db_tools.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/pages/db_tools.php), [`includes/backup_manager.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/includes/backup_manager.php), [`pages/books.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/pages/books.php), [`pages/delete_book.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/pages/delete_book.php), [`api/search_ajax.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/api/search_ajax.php) | Incorporación de overlay modal con spinner animado durante importación y restauración de BD; verificación de permisos de escritura para la carpeta `backups/` con alerta de diagnóstico para Linux/Debian; y bloqueo explícito tanto en interfaz como en backend para impedir la eliminación accidental de libros en préstamo activo con mensajes descriptivos. |

---

## 🏛️ Registros de Decisiones de Arquitectura (ADRs)
*Formato estandarizado de registro de decisiones técnicas (Architecture Decision Records).*

### ADR-001: Desactivación de Emulación de Consultas Preparadas en PDO
- **Estado**: Aceptado.
- **Contexto**: Las versiones previas de PDO en PHP emulan por defecto las sentencias preparadas en el cliente, lo que en configuraciones antiguas de charset puede dejar vectores vulnerables a inyecciones SQL.
- **Decisión**: Configurar explícitamente `PDO::ATTR_EMULATE_PREPARES => false` en [`config.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/config.php).
- **Consecuencias**: Las consultas son compiladas directamente por el motor MySQL/MariaDB, garantizando máxima seguridad contra inyecciones y mejor tipado nativo.

### ADR-002: Búsqueda Parcial vía Fragmentos HTML en lugar de SPA
- **Estado**: Aceptado.
- **Contexto**: Se requería una búsqueda reactiva ultrarrápida sin incorporar dependencias de compilación como React, Vue o Node.
- **Decisión**: Utilizar `XMLHttpRequest` con debounce para solicitar fragmentos renderizados desde [`api/search_ajax.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/api/search_ajax.php) e inyectarlos directamente en el DOM.
- **Consecuencias**: Cero tiempo de compilación o empaquetado, compatibilidad con cualquier navegador y latencias de respuesta menores a 100 ms.

### ADR-003: Inmutabilidad en el Registro de Movimientos de Préstamo
- **Estado**: Aceptado.
- **Contexto**: Se necesitaba auditar fielmente quién tuvo un ejemplar y qué bibliotecario autorizó la salida y recepción.
- **Decisión**: La tabla `transactions` sólo recibe operaciones `INSERT` (tipo `'Prestamo'` o `'Devolucion'`). Nunca se eliminan ni modifican registros pasados.
- **Consecuencias**: Registro histórico inmutable y trazabilidad forense completa del catálogo.

### ADR-004: Protección Activa de Autores y Desvinculación Suave Selectiva
- **Estado**: Aceptado (actualizado).
- **Contexto**: Anteriormente, la eliminación de un autor desvinculaba silenciosamente todos sus libros poniéndolos en `author_id = NULL`. Para una biblioteca con miles de libros, esto causaba pérdida involuntaria de autoría en el catálogo.
- **Decisión**: Implementar una validación en capa de aplicación antes de borrar: si el autor tiene uno o más libros, el sistema aborta la eliminación y expone los títulos asociados. Solo se autoriza la eliminación de autores sin libros asignados. Para categorías y editoriales se preserva el comportamiento de `ON DELETE SET NULL`.
- **Consecuencias**: Consistencia referencial garantizada y prevención activa de pérdida accidental de datos bibliográficos.

### ADR-005: Buscadores Asíncronos JSON para Relaciones de Libros (Escalabilidad de Catálogo)
- **Estado**: Aceptado.
- **Contexto**: El formulario de alta y edición cargaba miles de opciones en etiquetas `<select>` HTML directamente desde la base de datos, ralentizando el renderizado y saturando el navegador.
- **Decisión**: Crear el endpoint [`api/search_entities_json.php`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/api/search_entities_json.php) con búsqueda asíncrona, límite de 20 sugerencias y debounce en cliente para autores, editoriales y categorías.
- **Consecuencias**: Cero impacto en el tiempo de carga inicial de las vistas de edición y soporte garantizado para catálogos con decenas de miles de entidades.

### ADR-006: Reorganización Modular del Árbol de Directorios
- **Estado**: Aceptado.
- **Contexto**: Todos los scripts PHP residían desordenados en el directorio raíz (`/`), dificultando el mantenimiento, aumentando el riesgo de accesos no autorizados a scripts auxiliares y complicando el despliegue limpio.
- **Decisión**: Reestructurar el proyecto en subcarpetas especializadas:
  - `pages/`: Vistas de usuario y páginas del sistema.
  - `api/`: Endpoints asíncronos JSON y fragmentos AJAX.
  - `database/`: Esquema inicial y migraciones numeradas (`001_...sql`, `002_...sql`).
  - `deploy/`: Scripts de aprovisionamiento automatizado y configuración Nginx.
  - `docs/`: Documentación técnica Diátaxis y diagramas.
  - En la raíz únicamente permanecen `index.php`, `config.php`, `login.php`, `logout.php`, `auth.php` y `style.css`.
- **Consecuencias**: Código limpio, navegación intuitiva y compatibilidad directa con directivas de seguridad web (`location ~ /(database|deploy|docs)/ { deny all; }`).

### ADR-007: Respaldo y Restauración SQL Autónomo mediante Streaming PDO
- **Estado**: Aceptado.
- **Contexto**: El uso de utilidades externas como `mysqldump` suele fallar en servidores compartidos, entornos Windows o contenedores donde el binario no está incluido en la variable de entorno `$PATH`.
- **Decisión**: Diseñar un motor de exportación en PHP puro utilizando cursores PDO e iteración por lotes de 100 registros, transmitido por streaming directamente a los encabezados HTTP (`attachment`), acompañado de un parser seguro de sentencias SQL para la restauración.
- **Consecuencias**: Funciona sin dependencias externas en cualquier servidor (XAMPP, Apache, Nginx o Linux VPS), con consumo controlado de memoria y portabilidad universal.

### ADR-008: Arquitectura Nginx + PHP-FPM para Acceso Concurrente Multiestación en Red Local WiFi
- **Estado**: Aceptado.
- **Contexto**: La institución educativa dispone de un servidor local conectado a la red WiFi y requiere que cualquier computadora del establecimiento pueda acceder simultáneamente al sistema de biblioteca.
- **Decisión**: Configurar un Virtual Host Nginx con `server_name _`, procesador FastCGI `php-fpm`, timeouts extendidos para operaciones de base de datos y apertura del puerto 80 mediante script automatizado `deploy/deploy_nginx.sh`.
- **Consecuencias**: La biblioteca es accesible desde cualquier navegador en la red local simplemente ingresando a `http://<IP-DEL-SERVIDOR>/`, permitiendo a varios bibliotecarios y alumnos operar al mismo tiempo con alta concurrencia y bajo consumo de recursos.

---

## 🤖 Directrices para Agentes de IA y Contribuidores
*Pautas de Docs-as-Code para que asistentes inteligentes y nuevos desarrolladores interactúen con el repositorio.*

1. **Convención de Rutas**: Todas las referencias a archivos en la documentación deben emplear enlaces absolutos Markdown (`file:///c:/xampp/...`) con el nombre base legible.
2. **Consultas a Base de Datos**: Nunca concatenar variables de usuario directamente en cláusulas SQL. Emplear exclusivamente `$pdo->prepare()` y `$stmt->execute()`.
3. **Manejo de Errores**: Todo proceso transaccional que involucre más de una tabla debe encapsularse en un bloque `try/catch` con `$pdo->beginTransaction()` y verificar `$pdo->inTransaction()` antes de ejecutar `$pdo->rollBack()`.
4. **Sincronización de Documentación**: Toda modificación funcional a las reglas de negocio, endpoints o esquemas debe reflejarse inmediatamente en [`docs/DOCUMENTACION.md`](file:///c:/xampp/htdocs/x/Gestion-de-biblioteca-main/Gestion-de-biblioteca-main/docs/DOCUMENTACION.md).
