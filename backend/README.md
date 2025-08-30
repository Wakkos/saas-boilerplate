# SaaS Boilerplate Backend

Backend API para SaaS Boilerplate - Sistema básico de gestión de usuarios con autenticación JWT.

## 🚀 Instalación Rápida

### 1. Dependencias
```bash
# Instalar dependencias PHP
composer install
```

### 2. Configuración
```bash
# Copiar archivo de configuración
cp .env.example .env

# Editar .env con tu configuración de base de datos
```

### 3. Base de Datos
```bash
# Crear base de datos
mysql -u root -p -e "CREATE DATABASE your_project_name CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# Importar schema completo (users + subscriptions)
mysql -u root -p your_project_name < db/complete_schema.sql
```

### 4. Servidor de Desarrollo
```bash
# Iniciar servidor PHP
php -S localhost:8000
```

## 📋 Configuración .env

```env
# Base de datos
DB_HOST=localhost
DB_NAME=saas_boilerplate
DB_USER=root
DB_PASS=tu_password

# API y JWT
API_KEY=tu_clave_api_secreta
JWT_SECRET=tu_clave_jwt_de_32_caracteres

# Frontend
FRONTEND_URL=http://localhost:5173
```

## 🧪 Testing con Postman

1. **Importar collection**: `../SaaS-Boilerplate-API.postman_collection.json`
2. **Configurar variables**:
   - `BASE_URL`: http://localhost:8000
   - `API_KEY`: Tu clave desde .env
3. **Probar endpoints**:
   - Health Check: `GET /health`
   - Register: `POST /users?register=true`
   - Login: `POST /users?login=true`

## 📊 Endpoints Disponibles

### Públicos
- `GET /health` - Health check de la API

### Autenticación (requiere Auth header)
- `POST /users?register=true` - Registrar usuario
- `POST /users?login=true` - Login usuario

### Campos de registro:
```json
{
  "name_user": "Nombre",
  "lastname_user": "Apellido",
  "email_user": "email@example.com", 
  "password_user": "password123",
  "role_user": "user"
}
```

### Campos de login:
```json
{
  "email_user": "email@example.com",
  "password_user": "password123"
}
```

## 🔒 Sistema de Autenticación Híbrido JWT+DB

Este boilerplate usa un **sistema híbrido** que combina lo mejor de JWT y sesiones en DB:

### Ventajas:
- ✅ **Performance**: User ID y datos básicos en JWT (sin queries)
- ✅ **Control total**: Podemos revocar tokens instantáneamente
- ✅ **Logout real**: Invalida token en DB
- ✅ **Seguridad**: Tokens hasheados en DB, JWT firmado
- ✅ **Tracking**: Última actividad, dispositivos, IP

### Funcionamiento:
1. **Login**: Genera JWT con datos del usuario + guarda hash en DB
2. **Validación**: Decodifica JWT (rápido) + 1 query para verificar no revocado
3. **Logout**: Marca token como revocado en DB
4. **Inmutabilidad**: Si cambias role/email, debes renovar token

### Configuración:
```env
SINGLE_SESSION=true  # Solo 1 sesión activa por usuario (opcional)
```

## 🔧 Usuarios de Prueba

Base de datos incluye usuarios de prueba:

**Admin:**
- Email: admin@saas-boilerplate.com
- Password: admin123

**Usuario:**
- Email: test@example.com  
- Password: test123

## 🏗️ Estructura

```
backend/
├── index.php              # Entry point
├── controllers/            # Controllers MVC
├── models/                 # Models MVC
│   ├── BaseModel.php      # Modelo base con QueryBuilder
│   ├── UserModel.php      # Ejemplo de modelo específico
│   ├── get.model.php      # Compatibilidad con sistema anterior
│   └── post.model.php     # Compatibilidad con sistema anterior
├── routes/                 # Routes & services
├── traits/                 # Shared functionality
│   └── database/
│       └── QueryBuilder.php # Sistema híbrido de queries
├── database/               # DB schema
├── composer.json           # Dependencies
└── .env.example           # Config template
```

## 🗄️ Sistema Híbrido de Base de Datos

Este boilerplate usa un **sistema híbrido** para queries a DB: métodos simples para CRUD básico + queries directas para casos complejos.

### QueryBuilder - Métodos Disponibles:

```php
// CRUD Básico (80% de casos)
$user = BaseModel::findOne('users', ['email' => 'test@example.com']);
$users = BaseModel::findAll('users', ['active' => 1], ['limit' => 10]);
$result = BaseModel::insert('users', $data);
$result = BaseModel::update('users', $data, ['id' => 1]);
$result = BaseModel::delete('users', ['id' => 1]);
$count = BaseModel::count('users', ['role' => 'admin']);

// Query directa para casos complejos (20% de casos)
$result = BaseModel::query(
    "SELECT u.*, COUNT(s.id) as sessions 
     FROM users u 
     LEFT JOIN sessions s ON s.user_id = u.id 
     WHERE u.role = :role 
     GROUP BY u.id",
    ['role' => 'admin'],
    true  // fetchAll
);
```

### Ejemplo de Modelo Específico:

```php
// models/UserModel.php
class UserModel extends BaseModel {
    // Caso simple: usa QueryBuilder
    public static function findByEmail($email) {
        return self::findOne('users', ['email_user' => $email]);
    }
    
    // Caso complejo: query directa
    public static function getUserWithStats($id) {
        return self::query(
            "SELECT u.*, COUNT(s.id) as sessions 
             FROM users u 
             LEFT JOIN sessions s ON s.user_id = u.id 
             WHERE u.id = :id",
            ['id' => $id]
        );
    }
}
```

### Ventajas del Sistema Híbrido:
- ✅ **Simple para lo simple**: CRUD en 1 línea
- ✅ **Flexible para lo complejo**: SQL directo cuando necesitas JOINs
- ✅ **Seguro**: Prepared statements siempre
- ✅ **Retrocompatible**: GetModel y PostModel siguen funcionando

## 💳 Sistema de Suscripciones Stripe

### Webhook Events Manejados

El webhook endpoint (`POST /stripe?webhook`) procesa los siguientes eventos de Stripe:

#### 1. `checkout.session.completed`
**Propósito**: Activar suscripción después de pago exitoso
**Acciones**:
- Crea registro en `user_subscriptions`
- Actualiza `subscription_status` del usuario
- Establece período de facturación y trial
- Vincula usuario con customer ID de Stripe

#### 2. `customer.subscription.created`
**Propósito**: Nueva suscripción creada
**Acciones**:
- Actualiza registro de suscripción
- Sincroniza plan y estado con Stripe
- Configura fechas de período actual

#### 3. `customer.subscription.updated`
**Propósito**: Cambios en suscripción (upgrade, downgrade, renovación)
**Acciones**:
- Actualiza plan activo y precios
- Modifica fechas de período de facturación
- Sincroniza estado de cancelación (`cancel_at_period_end`)

#### 4. `customer.subscription.deleted`
**Propósito**: Suscripción cancelada o expirada
**Acciones**:
- Cambia estado a `canceled`
- Registra fecha de cancelación
- Revierte usuario a plan gratuito
- Actualiza `subscription_status = 'free'`

#### 5. `invoice.paid`
**Propósito**: Pago exitoso de factura recurrente
**Acciones**:
- Registra invoice en `subscription_invoices`
- Guarda detalles del pago (monto, fecha, método)
- Almacena URLs de factura PDF
- Mantiene historial de pagos

#### 6. `invoice.payment_failed`
**Propósito**: Fallo en pago automático
**Acciones**:
- Cambia estado de suscripción a `past_due`
- Actualiza usuario con estado de pago vencido
- Prepara notificación de fallo de pago
- Registra intento fallido para retry logic

### Seguridad del Webhook
- ✅ **Verificación de firma**: Valida autenticidad usando `STRIPE_WEBHOOK_SECRET`
- ✅ **Prevención de duplicados**: Verifica `stripe_event_id` único
- ✅ **Logging de auditoría**: Registra todos los eventos en `stripe_webhooks`
- ✅ **Manejo de errores**: Rollback de transacciones en caso de fallo
- ✅ **Respuesta correcta**: Retorna 200 para confirmar procesamiento

### Endpoints de Suscripciones

**Autenticados (requieren Token JWT):**
- `GET /subscriptions?plans=true` - Obtener planes disponibles
- `GET /subscriptions?current=true` - Suscripción actual del usuario
- `POST /subscriptions?create_checkout=true` - Crear sesión de checkout
- `POST /subscriptions?cancel=true` - Cancelar suscripción
- `POST /subscriptions?update=true` - Actualizar/cambiar plan
- `GET /subscriptions?invoices=true` - Historial de facturas

**Público (webhook):**
- `POST /stripe?webhook` - Endpoint para webhooks de Stripe

## 🔄 Próximos Pasos

1. **Probar registro** con Postman
2. **Verificar JWT** en respuesta de login
3. **Configurar Stripe** con claves reales
4. **Probar flujo de suscripciones** completo
5. **Configurar webhook** en dashboard de Stripe