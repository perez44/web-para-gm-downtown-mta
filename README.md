# 🎮 Panel Web - Sistema de Gestión Roleplay

Panel web administrativo y de usuario para servidores de roleplay Multi Theft Auto (MTA). Sistema completo de autenticación, gestión de usuarios, facciones, vehículos e items.

![Version](https://img.shields.io/badge/version-2.0-blue)
![PHP](https://img.shields.io/badge/PHP-7.4+-purple)
![MySQL](https://img.shields.io/badge/MySQL-5.7+-orange)
![License](https://img.shields.io/badge/license-MIT-green)

---

## 📋 Características Principales

- ✅ **Sistema de Autenticación Seguro** - Login con verificación de sesión y tokens
- 👥 **Gestión de Usuarios** - Administración completa de cuentas de usuario
- 🏢 **Sistema de Facciones** - Gestión de organizaciones y rangos
- 🚗 **Gestión de Vehículos** - Control de vehículos del servidor
- 📦 **Sistema de Items** - Inventario y gestión de objetos
- 💰 **Sistema de Multas** - Registro y gestión de multas
- 📧 **Recuperación de Cuenta** - Sistema de recuperación por email con PHPMailer
- 📊 **Panel Dashboard** - Interfaz moderna y responsiva
- 🔒 **Licencias** - Sistema de gestión de licencias
- 📰 **Publicaciones de Facciones** - Sistema de noticias y anuncios
- 📝 **Logs de Administración** - Registro de acciones administrativas

---

## 🛠️ Requisitos Previos

Antes de instalar el panel web, asegúrate de tener:

- **XAMPP** (o servidor web similar)
  - Apache 2.4+
  - PHP 7.4 o superior
  - MySQL 5.7 / MariaDB 10.4+
- **Extensiones PHP requeridas:**
  - mysqli
  - session
  - json
  - openssl
  - mbstring
- **Navegador web moderno** (Chrome, Firefox, Edge)

---

## 📥 Instalación

### 1. Clonar/Descargar el proyecto

Coloca los archivos en tu carpeta de XAMPP:

```bash
C:\xampp\htdocs\web\
```

### 2. Instalar PHPMailer

**Nota:** PHPMailer no está incluido en el repositorio debido a las limitaciones de GitHub (más de 100 archivos).

#### 2.1 Método 1: Usando Composer (Recomendado)

Abre una terminal en la carpeta del proyecto y ejecuta:

```bash
cd C:\xampp\htdocs\web
composer require phpmailer/phpmailer
```

#### 2.2 Método 2: Descarga Manual

Si no tienes Composer instalado:

1. Descarga PHPMailer desde: https://github.com/PHPMailer/PHPMailer/releases
2. Extrae el contenido en la carpeta `PHPMailer/`
3. Asegúrate de que la estructura sea:
   ```
   PHPMailer/
   └── src/
       ├── PHPMailer.php
       ├── SMTP.php
       ├── Exception.php
       └── ...
   ```

#### 2.3 Instalar Composer (si no lo tienes)

Para Windows:
1. Descarga Composer desde: https://getcomposer.org/download/
2. Ejecuta el instalador `Composer-Setup.exe`
3. Sigue las instrucciones del instalador
4. Reinicia tu terminal/CMD

Para verificar la instalación:
```bash
composer --version
```

### 3. Configurar la Base de Datos

#### 3.1 Crear la base de datos

Abre phpMyAdmin (http://localhost/phpmyadmin) y crea una nueva base de datos:

```sql
CREATE DATABASE server2 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

#### 3.2 Importar la estructura

Importa el archivo SQL principal:

- Navega a la carpeta `db/`
- Importa el archivo `server.sql` en phpMyAdmin
- Importa opcionalmente los otros archivos SQL según necesites:
  - `login.sql` - Tablas adicionales de login
  - `migration_faction_publications.sql` - Sistema de publicaciones
  - `migration_user_emails.sql` - Sistema de emails

### 4. Configurar Conexión a la Base de Datos

Edita el archivo de configuración de la base de datos en:

```
login/auxiliar.php
```

Busca y modifica las credenciales de la base de datos:

```php
$servidor = "localhost";
$usuario = "root";
$clave = "";
$basededatos = "server2";
```

### 5. Configurar PHPMailer (Opcional)

Si deseas usar el sistema de recuperación de cuenta por email:

#### 5.1 Editar configuración de correo

Abre el archivo:

```
login/config/mail_config.php
```

Configura tus credenciales SMTP:

```php
$mail->Host = 'smtp.gmail.com';
$mail->SMTPAuth = true;
$mail->Username = 'tu-email@gmail.com';
$mail->Password = 'tu-contraseña-de-aplicación';
$mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
$mail->Port = 587;
```

#### 5.2 Para Gmail, genera una contraseña de aplicación:
1. Ve a tu cuenta de Google
2. Seguridad → Verificación en dos pasos
3. Contraseñas de aplicaciones
4. Genera una contraseña para "Correo"

---

## 🚀 Inicio Rápido

### 1. Iniciar XAMPP

- Abre el panel de control de XAMPP
- Inicia **Apache** y **MySQL**

### 2. Acceder al Panel Web

Abre tu navegador y ve a:

```
http://localhost/web/login/
```

### 3. Configuración Inicial

La primera vez, accede a:

```
http://localhost/web/login/setup.php
```

Esto te guiará para verificar la configuración del servidor.

### 4. Iniciar Sesión

- Las credenciales de acceso deben corresponder con los usuarios registrados en la base de datos del servidor MTA
- El sistema valida contra la tabla `wcf1_user`

---

## 📁 Estructura del Proyecto

```
web/
├── login/                          # Panel principal
│   ├── index.php                   # Página de login
│   ├── dashboard.php               # Panel principal
│   ├── setup.php                   # Configuración inicial
│   ├── characters.php              # Gestión de personajes
│   ├── factions.php                # Gestión de facciones
│   ├── vehicles.php                # Gestión de vehículos
│   ├── items.php                   # Gestión de items
│   ├── fines.php                   # Sistema de multas
│   ├── licenses.php                # Gestión de licencias
│   ├── publications.php            # Publicaciones de facciones
│   │
│   ├── admin_users.php             # Admin: Usuarios
│   ├── admin_factions.php          # Admin: Facciones
│   ├── admin_vehicles.php          # Admin: Vehículos
│   ├── admin_items.php             # Admin: Items
│   ├── admin_groups.php            # Admin: Grupos
│   ├── admin_logs.php              # Admin: Logs
│   │
│   ├── api/                        # API REST
│   │   ├── get_characters.php
│   │   ├── get_faction_details_v2.php
│   │   ├── get_vehicles.php
│   │   ├── get_items.php
│   │   ├── cambiar_contrasena.php
│   │   ├── cambiar_email.php
│   │   ├── recuperar_cuenta_email.php
│   │   └── ...
│   │
│   ├── config/                     # Configuraciones
│   │   └── mail_config.php         # Config. de email
│   │
│   ├── includes/                   # Clases auxiliares
│   │   └── MailHelper.php
│   │
│   ├── css/                        # Estilos
│   │   ├── style.css
│   │   ├── dashboard.css
│   │   └── animations.css
│   │
│   ├── js/                         # JavaScript
│   │   ├── dashboard.js
│   │   └── emailjs-config.js
│   │
│   └── logs/                       # Logs del sistema
│
├── db/                             # Base de datos
│   ├── server.sql                  # Estructura principal
│   ├── login.sql
│   └── ...
│
├── PHPMailer/                      # Librería de correo
│   └── src/
│
└── README.md                       # Este archivo
```

---

## 💻 Uso del Panel

### Para Usuarios

1. **Login**
   - Ingresa tu usuario y contraseña del servidor MTA
   - El sistema validará tus credenciales

2. **Dashboard**
   - Visualiza tus personajes
   - Consulta tus vehículos e items
   - Revisa tus multas y licencias

3. **Gestión de Personajes**
   - Ve detalles de tus personajes
   - Consulta estadísticas

4. **Facciones**
   - Si perteneces a una facción, gestiona miembros y rangos
   - Publica anuncios de facción

5. **Recuperación de Cuenta**
   - Usa tu serial de MTA para recuperar acceso
   - Recibe código de verificación por email

### Para Administradores

Accede a las secciones administrativas:

- **admin_users.php** - Gestión completa de usuarios
- **admin_factions.php** - Administrar facciones
- **admin_vehicles.php** - Control de vehículos
- **admin_items.php** - Gestión de items
- **admin_groups.php** - Administrar grupos
- **admin_logs.php** - Revisar logs del sistema

---

## 🔧 Configuración Avanzada

### Seguridad

El sistema implementa:
- Tokens de sesión
- Sanitización de entradas
- Protección contra SQL Injection
- Sesiones seguras con configuraciones personalizadas

### Personalización

Puedes personalizar:
- **Estilos:** Modifica archivos en `login/css/`
- **Logo/Imágenes:** Coloca tus imágenes en `login/img/`
- **Colores:** Edita las variables CSS en `style.css`

---

## 🐛 Solución de Problemas

### Error de conexión a la base de datos

- Verifica que MySQL esté activo en XAMPP
- Revisa las credenciales en `auxiliar.php`
- Asegúrate de que la base de datos `server2` exista

### No puedo iniciar sesión

- Verifica que el usuario exista en la tabla `wcf1_user`
- La contraseña debe estar hasheada correctamente en la BD
- Revisa los logs en `login/logs/`

### Error al enviar emails

- Verifica la configuración en `mail_config.php`
- Comprueba que las credenciales SMTP sean correctas
- Si usas Gmail, activa "Acceso de aplicaciones menos seguras" o usa contraseña de aplicación

### Páginas en blanco

- Activa el reporte de errores en PHP:
  ```php
  ini_set('display_errors', 1);
  error_reporting(E_ALL);
  ```
- Revisa los logs de Apache en `C:\xampp\apache\logs\error.log`

---

## 📚 API REST

El panel incluye una API REST para integración con el servidor MTA:

### Endpoints principales:

- `GET /api/get_characters.php` - Obtener personajes de un usuario
- `GET /api/get_faction_details_v2.php` - Detalles de facción
- `GET /api/get_vehicles.php` - Vehículos de un personaje
- `GET /api/get_items.php` - Items del servidor
- `POST /api/cambiar_contrasena.php` - Cambiar contraseña
- `POST /api/cambiar_email.php` - Actualizar email
- `POST /api/recuperar_cuenta_email.php` - Recuperar cuenta

Todos los endpoints requieren autenticación o parámetros específicos.

---

## 🔄 Actualizaciones

### Migraciones de Base de Datos

En la carpeta `db/` encontrarás scripts de migración:

- `migration_faction_publications.sql` - Añade sistema de publicaciones
- `migration_user_emails.sql` - Añade soporte de emails a usuarios

Ejecuta estos scripts cuando actualices el sistema.

---

## 📝 Notas Importantes

- Este panel está diseñado para trabajar con servidores **Multi Theft Auto (MTA)**
- Las credenciales de usuario son las mismas del servidor de juego
- Se recomienda usar HTTPS en producción para mayor seguridad
- Realiza backups periódicos de la base de datos
- Mantén PHP y MySQL actualizados

---

## 🤝 Contribuciones

Si deseas contribuir al proyecto:
1. Haz un fork del repositorio
2. Crea una rama para tu feature (`git checkout -b feature/nueva-funcionalidad`)
3. Commit tus cambios (`git commit -m 'Añadir nueva funcionalidad'`)
4. Push a la rama (`git push origin feature/nueva-funcionalidad`)
5. Abre un Pull Request

---

## 📄 Licencia

Este proyecto está bajo la Licencia MIT. Puedes usarlo, modificarlo y distribuirlo libremente.

---

## 📞 Soporte

Si encuentras algún bug o necesitas ayuda:
- Abre un issue en el repositorio
- Revisa la documentación en este README
- Consulta los logs del sistema

---

## 🎯 Créditos

<div align="center">

### 🏆 GARAMTA

**Desarrollado por GARAMTA**

[![Discord](https://img.shields.io/badge/Discord-5865F2?style=for-the-badge&logo=discord&logoColor=white)](https://discord.gg) 

**Discord:** `fsocietygara`

---


</div>
