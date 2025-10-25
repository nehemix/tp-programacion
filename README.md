
=================================================
          README - PROYECTO TP-PROGRAMACION
=================================================

-------------------------------------------------
 DESCRIPCIÓN DEL PROYECTO
-------------------------------------------------

Este proyecto es un **Sistema de Login y Gestión de Usuarios** desarrollado como Trabajo Práctico (TP).

**Funcionalidades Principales:**
* **Registro de Usuarios:** Permite a nuevos usuarios crear una cuenta en el sistema insertando los datos requeridos.
* **Acceso:** Permite el ingreso al sistema mediante credenciales validadas.
* **Perfil de Administrador:** Un usuario con perfil de administrador puede realizar las siguientes tareas de gestión:
    * Visualizar los **registros de acceso (logs)** de todos los usuarios.
    * **Bloquear** cuentas de usuario.
    * **Eliminar** cuentas de usuario.
-------------------------------------------------
 REQUISITOS PREVIOS
-------------------------------------------------

* XAMPP (con Apache y MySQL)
* Un navegador web moderno (Chrome, Firefox, Edge).
* Software para descompresión de archivos (WinRAR, WinZip o similar).

-------------------------------------------------
 INSTALACIÓN DEL PROYECTO
-------------------------------------------------

Este proceso moverá los archivos del proyecto al directorio de trabajo de Apache.

1.  **Descarga y Descompresión:**
    * Descargue el archivo comprimido denominado **"tp-programacion.zip"** (o similar).
    * Navegue a la carpeta donde se descargó el archivo.
    * Haga clic derecho sobre el archivo y seleccione la opción para extraer ficheros (e.g., "Extraer ficheros..." en WinRAR).

2.  **Ubicación del Proyecto:**
    * En la ventana de selección de ubicación, elija la ruta raíz del servidor web local de XAMPP.
    * Seleccione o introduzca la siguiente ruta:
        `C:\xampp\htdocs`
    * Confirme la operación para que la carpeta **tp-programacion** quede ubicada dentro de `htdocs`.

-------------------------------------------------
 LEVANTAMIENTO DEL SERVIDOR LOCAL (XAMPP)
-------------------------------------------------

Es necesario iniciar los servicios de Apache y MySQL para que el sistema pueda ejecutarse y acceder a la base de datos.

1.  **Iniciar Panel de Control:**
    * Abra el **Panel de Control de XAMPP**.

2.  **Iniciar Módulos:**
    * Ubique los módulos **Apache** y **MySQL** en la columna "Module".
    * Haga clic en el botón **"Start"** correspondiente a cada uno de ellos.
    * *Nota: Ambos módulos deben mostrarse en color verde, indicando que están corriendo correctamente.*

-------------------------------------------------
 ACCESO AL SISTEMA
-------------------------------------------------

Una vez que el servidor está activo, el sistema puede ser accedido a través del navegador web.

1.  **Abrir Navegador:**
    * Abra su navegador web preferido.
2.  **Acceder al Login:**
    * En la barra de direcciones (URL), inserte la siguiente dirección para acceder a la pantalla de login del sistema:
        `http://localhost/tp-programacion/view/login/login.php`

El sistema ya está listo para ser utilizado.

**CREACIÓN DE NUEVOS USUARIOS:**
El sistema también permite la creación de nuevos usuarios directamente desde la interfaz de login, introduciendo los datos requeridos. Estos usuarios tendrán permisos estándar (no de administrador).
