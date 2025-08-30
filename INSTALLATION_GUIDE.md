# 📋 GUÍA DE INSTALACIÓN PASO A PASO - SaaS Boilerplate

## 📁 Paso 1: Copiar el proyecto

1. Copia toda la carpeta `saas-boilerplate` a tu nueva ubicación
2. Asegúrate de tener la siguiente estructura:
```
tu-nueva-carpeta/
├── backend/
├── SaaS-Boilerplate-API.postman_collection.json
└── INSTALLATION_GUIDE.md (este archivo)
```

## 🔧 Paso 2: Requisitos previos

Verifica que tienes instalado:
- ✅ **PHP 8.1+** - Verifica con: `php -v`
- ✅ **MySQL 8.0+** - Verifica con: `mysql --version`
- ✅ **Composer** - Verifica con: `composer --version`

## 💾 Paso 3: Configurar base de datos

1. **Crear la base de datos:**
```bash
# Abre MySQL
mysql -u root -p

# Crea la base de datos
CREATE DATABASE saas_boilerplate;
exit;
```

2. **Importar el esquema:**
```bash
cd backend
mysql -u root -p saas_boilerplate < database/schema.sql
```

Esto creará:
- Tabla `users` con usuarios de prueba
- Tabla `user_sessions` para el sistema híbrido JWT+DB
- Tabla `credit_transactions` para el sistema de créditos
- Tabla `rate_limits` para control de rate limiting

## ⚙️ Paso 4: Configurar el backend

1. **Navega a la carpeta backend:**
```bash
cd backend
```

2. **Instalar dependencias PHP:**
```bash
composer install
```

3. **Crear archivo de configuración:**
```bash
# Windows
copy .env.example .env

# Linux/Mac
cp .env.example .env
```

4. **Editar el archivo `.env`** con tu editor favorito:
```env
# CONFIGURACIÓN MÍNIMA REQUERIDA:

# Base de datos
DB_HOST=localhost
DB_NAME=saas_boilerplate
DB_USER=root
DB_PASS=tu_password_mysql
DB_PORT=3306

# API Key (cambia esto por algo seguro)
API_KEY=tu_clave_api_secreta_123456

# JWT Secret (32 caracteres mínimo)
JWT_SECRET=tu_clave_jwt_super_secreta_32_chars_minimo

# Frontend URL
FRONTEND_URL=http://localhost:5173

# Opcional: Solo una sesión por usuario
SINGLE_SESSION=false
```

## 🚀 Paso 5: Iniciar el servidor

```bash
# Desde la carpeta backend/
php -S localhost:8000
```

Deberías ver:
```
[fecha] PHP 8.x.x Development Server (http://localhost:8000) started
```

## 🧪 Paso 6: Verificar que funciona

1. **Prueba el health check:**
   - Abre tu navegador
   - Ve a: `http://localhost:8000/health`
   - Deberías ver:
   ```json
   {
     "status": 200,
     "message": "SaaS Boilerplate API is running",
     "timestamp": "2025-01-23T...",
     "version": "1.0.0"
   }
   ```

## 📮 Paso 7: Configurar Postman

1. **Importar la collection:**
   - Abre Postman
   - Click en "Import"
   - Selecciona el archivo `SaaS-Boilerplate-API.postman_collection.json`

2. **Configurar variables:**
   - En Postman, ve a la collection importada
   - Click en los 3 puntos → "Edit"
   - Pestaña "Variables"
   - Actualiza:
     - `BASE_URL`: `http://localhost:8000`
     - `API_KEY`: El mismo valor que pusiste en `.env`

## ✅ Paso 8: Testing de endpoints

### 1. **Test de Register (crear usuario):**
- En Postman: `1. Authentication` → `Register User`
- Modifica el email a uno único
- Send
- Deberías obtener status 200

### 2. **Test de Login:**
- En Postman: `1. Authentication` → `Login User`
- Usa el email y password que registraste
- Send
- Deberías obtener un JWT token
- El token se guarda automáticamente en la variable `JWT_TOKEN`

### 3. **Test de endpoint autenticado:**
- En Postman: `2. User Management` → `Update Profile`
- Send
- Si el token es válido, funcionará

### 4. **Test de Logout:**
- En Postman: `2. User Management` → `Logout`
- Send
- El token será revocado en la DB

## 🔍 Usuarios de prueba

La base de datos incluye usuarios de prueba:

**Admin:**
- Email: `admin@saas-boilerplate.com`
- Password: `admin123`

**Usuario normal:**
- Email: `test@example.com`
- Password: `test123`

## ❓ Troubleshooting

### Error: "Connection refused" en DB
```bash
# Verifica que MySQL está corriendo
# Windows:
net start MySQL80

# Linux/Mac:
sudo service mysql start
```

### Error: "Class not found"
```bash
# Asegúrate de haber instalado las dependencias
cd backend
composer install
```

### Error: "No token provided"
- Verifica que el header `Auth` contiene tu API_KEY
- En endpoints autenticados, verifica que el header `Token` contiene el JWT

### Error al hacer login
- Verifica que el usuario existe en DB
- Verifica que la contraseña es correcta
- Si creaste el usuario manualmente, asegúrate de que el password está hasheado con bcrypt

## 📊 Verificación final

Si todo está correcto, deberías poder:
1. ✅ Ver el health check en navegador
2. ✅ Registrar un nuevo usuario
3. ✅ Hacer login y obtener JWT
4. ✅ Usar endpoints autenticados con el token
5. ✅ Hacer logout real (revoca el token)

## 🎉 ¡Listo!

Tu boilerplate SaaS está funcionando. Ahora puedes:
- Añadir tus propios modelos en `models/`
- Crear nuevos endpoints en `routes/services/`
- Usar el QueryBuilder para operaciones de DB
- Implementar tu lógica de negocio

¿Necesitas ayuda? Los archivos importantes son:
- `backend/README.md` - Documentación técnica
- `backend/models/UserModel.php` - Ejemplo de modelo
- `backend/traits/database/QueryBuilder.php` - Sistema de queries