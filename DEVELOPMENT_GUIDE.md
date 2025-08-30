# 🏗️ SaaS Boilerplate - Development Guide

## Metodología y Arquitectura para Crear Nuevos Endpoints

## 📋 **Índice**
1. [Arquitectura MVC](#arquitectura-mvc)
2. [Tipos de Endpoints](#tipos-de-endpoints)
3. [Sistema de Autenticación](#sistema-de-autenticación)
4. [Creación de Endpoints Paso a Paso](#creación-de-endpoints-paso-a-paso)
5. [Ejemplos Prácticos](#ejemplos-prácticos)
6. [Testing con Postman](#testing-con-postman)
7. [Mejores Prácticas](#mejores-prácticas)

---

## 🏛️ **Arquitectura MVC**

### **Estructura del Proyecto**
```
backend/
├── index.php              # Entry point - Router principal
├── routes/
│   ├── routes.php          # Configuración de rutas
│   └── services/
│       ├── get.php         # Maneja todas las peticiones GET
│       ├── post.php        # Maneja todas las peticiones POST  
│       ├── put.php         # Maneja todas las peticiones PUT
│       └── stripe_webhook.php # Webhook específico
├── controllers/            # Lógica de negocio
│   ├── get.controller.php
│   ├── post.controller.php
│   └── subscription.controller.php
├── models/                 # Acceso a datos
│   ├── connection.php
│   ├── BaseModel.php       # Modelo base con QueryBuilder
│   ├── get.model.php
│   └── subscription.model.php
└── functions/
    └── token-validation.php # Validación JWT + Subscriptions
```

### **Flujo de una Request**
```
Request → index.php → routes.php → services/{method}.php → 
Controller → Model → Database → Response JSON
```

---

## 🔐 **Tipos de Endpoints**

### **1. Endpoints Públicos (Sin Autenticación)**
- **Ubicación**: Definidos **antes** de la validación de API key
- **Casos de uso**: Health check, webhooks externos
- **Headers requeridos**: Ninguno

**Ejemplo:**
```php
// En routes/routes.php
if ($table == "health" && $_SERVER['REQUEST_METHOD'] == "GET") {
    $json = array('status' => 200, 'message' => 'API is running');
    echo json_encode($json);
    return;
}
```

### **2. Endpoints Semi-Públicos (Solo API Key)**
- **Ubicación**: Después de validación API key, antes de validación JWT
- **Casos de uso**: Login, registro, verificación email
- **Headers requeridos**: `Auth: your_api_key`

**Ejemplo:**
```php
// En routes/services/post.php
if (isset($_GET["login"]) && $_GET["login"] == true) {
    $response->loginUser($table, $data);
    exit;
}
```

### **3. Endpoints Privados (API Key + JWT Token)**
- **Ubicación**: Después de validación de token JWT
- **Casos de uso**: Operaciones del usuario logueado
- **Headers requeridos**: 
  - `Auth: your_api_key`
  - `Token: jwt_token`

**Ejemplo:**
```php
// En routes/services/post.php - después de validateToken()
if (isset($_GET["update_profile"]) && $_GET["update_profile"] === "true") {
    $response->updateUserProfile($table, $data);
    exit;
}
```

---

## 🔒 **Sistema de Autenticación**

### **Niveles de Seguridad**

| Nivel | Headers | Validaciones | Uso |
|-------|---------|-------------|-----|
| **Público** | Ninguno | Ninguna | Health checks |
| **Semi-Público** | `Auth` | API Key | Login/Registro |
| **Privado** | `Auth` + `Token` | API Key + JWT + Subscription | App features |

### **Validación Automática en Token**
```php
// functions/token-validation.php hace automáticamente:
1. ✅ Decodificar JWT
2. ✅ Verificar token no revocado en DB
3. ✅ Validar expiración de sesión  
4. ✅ Verificar usuario activo
5. ✅ Verificar estado de suscripción (NUEVO)
6. ✅ Actualizar última actividad
```

---

## 🛠️ **Creación de Endpoints Paso a Paso**

### **Paso 1: Decidir el Tipo de Endpoint**

**¿Necesita autenticación?**
- **NO** → Endpoint Público
- **Solo para login/registro** → Endpoint Semi-Público  
- **Para usuarios logueados** → Endpoint Privado

### **Paso 2: Elegir el Método HTTP**

| Método | Propósito | Archivo |
|--------|-----------|---------|
| `GET` | Obtener datos | `routes/services/get.php` |
| `POST` | Crear datos | `routes/services/post.php` |
| `PUT` | Actualizar datos | `routes/services/put.php` |
| `DELETE` | Eliminar datos | `routes/services/delete.php` |

### **Paso 3: Crear el Endpoint en el Service**

**Ejemplo - Nuevo endpoint POST privado:**
```php
// En routes/services/post.php (después de validateToken())

// Create new project
if (isset($_GET["create_project"]) && $_GET["create_project"] === "true" && $table === "projects") {
    $tokenData = getTokenData($headers["token"]);
    $data['user_id'] = $tokenData['user_id']; // Añadir user_id automáticamente
    
    $result = ProjectController::createProject($data);
    echo json_encode($result);
    http_response_code($result['status']);
    exit;
}
```

### **Paso 4: Crear el Controller**

```php
// controllers/project.controller.php
<?php
require_once "models/project.model.php";
require_once "services/Logger.php";

class ProjectController
{
    public static function createProject($data)
    {
        try {
            Logger::info("Creating project", $data);
            
            // Validar datos requeridos
            if (!isset($data['name']) || !isset($data['user_id'])) {
                throw new Exception('Missing required fields');
            }
            
            $result = ProjectModel::create($data);
            
            if ($result['success']) {
                Logger::info("Project created successfully", ['id' => $result['id']]);
                
                return [
                    'status' => 201,
                    'results' => [
                        'message' => 'Project created successfully',
                        'project_id' => $result['id']
                    ]
                ];
            } else {
                throw new Exception($result['error']);
            }
            
        } catch (Exception $e) {
            Logger::error("Error creating project", ['error' => $e->getMessage()]);
            
            return [
                'status' => 500,
                'results' => ['error' => $e->getMessage()]
            ];
        }
    }
}
?>
```

### **Paso 5: Crear el Model**

```php
// models/project.model.php
<?php
require_once "BaseModel.php";

class ProjectModel extends BaseModel
{
    public static function create($data)
    {
        try {
            // Usar QueryBuilder para caso simple
            $result = self::insert('projects', [
                'name' => $data['name'],
                'description' => $data['description'] ?? '',
                'user_id' => $data['user_id'],
                'status' => 'active',
                'created_at' => date('Y-m-d H:i:s')
            ]);
            
            return [
                'success' => true,
                'id' => $result['id']
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
    
    // Para casos complejos, usar query directa
    public static function getProjectsWithStats($userId)
    {
        return self::query(
            "SELECT p.*, COUNT(t.id) as task_count 
             FROM projects p 
             LEFT JOIN tasks t ON t.project_id = p.id 
             WHERE p.user_id = :user_id 
             GROUP BY p.id",
            ['user_id' => $userId],
            true // fetchAll
        );
    }
}
?>
```

---

## 💡 **Ejemplos Prácticos**

### **Endpoint GET Privado - Obtener Proyectos del Usuario**

**1. Service (routes/services/get.php):**
```php
// Después de validateToken()
if ($table == "projects" && isset($_GET["user_projects"])) {
    $tokenData = getTokenData($headers["token"]);
    $result = ProjectController::getUserProjects($tokenData['user_id']);
    echo json_encode($result);
    exit;
}
```

**2. Controller:**
```php
public static function getUserProjects($userId)
{
    $projects = ProjectModel::getProjectsWithStats($userId);
    
    return [
        'status' => 200,
        'results' => $projects
    ];
}
```

### **Endpoint POST Semi-Público - Verificar Email**

**1. Service (routes/services/post.php):**
```php
// Antes de validateToken()
if (isset($_GET["verify_email"]) && $_GET["verify_email"] === "true") {
    $response->verifyEmail($data);
    exit;
}
```

**2. Controller:**
```php
public static function verifyEmail($data)
{
    // Lógica de verificación sin requerir token
    if (!isset($data['token'])) {
        return ['status' => 400, 'results' => 'Token required'];
    }
    
    // Verificar token de email...
}
```

### **Endpoint con Validación de Suscripción**

```php
// Para features premium
if (isset($_GET["premium_feature"]) && $_GET["premium_feature"] === "true") {
    $tokenData = getTokenData($headers["token"]);
    
    // El sistema ya validó la suscripción en token-validation.php
    // Si llegamos aquí, el usuario tiene suscripción válida
    
    $result = PremiumController::handlePremiumFeature($tokenData['user_id'], $data);
    echo json_encode($result);
    exit;
}
```

---

## 🧪 **Testing con Postman**

### **Configuración de Variables**
```json
{
    "BASE_URL": "http://localhost:8000",
    "API_KEY": "your_api_key_from_env",
    "JWT_TOKEN": "{{auth_token}}" // Se actualiza automáticamente tras login
}
```

### **Ejemplo de Request Privado**
```http
POST {{BASE_URL}}/projects?create_project=true
Headers:
  Auth: {{API_KEY}}
  Token: {{JWT_TOKEN}}
  Content-Type: application/json

Body:
{
    "name": "Mi Nuevo Proyecto",
    "description": "Descripción del proyecto"
}
```

### **Tests Automáticos en Postman**
```javascript
// En el tab "Tests" del request
pm.test("Status code is 201", function () {
    pm.response.to.have.status(201);
});

pm.test("Project created successfully", function () {
    var jsonData = pm.response.json();
    pm.expect(jsonData.results.project_id).to.be.a('number');
});
```

---

## 🎯 **Mejores Prácticas**

### **1. Naming Conventions**
```php
// URLs consistentes
GET /users?profile=true          // Obtener perfil
POST /projects?create=true       // Crear proyecto
PUT /projects?update=true        // Actualizar proyecto
DELETE /projects?delete=true     // Eliminar proyecto
```

### **2. Respuestas Consistentes**
```php
// Éxito
return [
    'status' => 200,
    'results' => $data,
    'method' => 'getUserProjects'
];

// Error
return [
    'status' => 400,
    'results' => ['error' => 'Invalid data'],
    'method' => 'createProject'
];
```

### **3. Validación de Datos**
```php
// Siempre validar datos de entrada
if (!isset($data['required_field'])) {
    return [
        'status' => 400,
        'results' => ['error' => 'Missing required field']
    ];
}
```

### **4. Logging Consistente**
```php
// Al inicio del método
Logger::info("Starting operation", $data);

// En éxito
Logger::info("Operation completed successfully", $result);

// En error  
Logger::error("Operation failed", ['error' => $e->getMessage()]);
```

### **5. Seguridad por Defecto**
```php
// SIEMPRE añadir user_id para endpoints privados
$tokenData = getTokenData($headers["token"]);
$data['user_id'] = $tokenData['user_id'];

// NUNCA confiar en user_id del frontend
```

---

## 📋 **Checklist para Nuevos Endpoints**

- [ ] ¿Definido el nivel de autenticación correcto?
- [ ] ¿Ubicado en el archivo service correcto?
- [ ] ¿Controller creado con manejo de errores?
- [ ] ¿Model implementado (simple vs complejo)?
- [ ] ¿Logging añadido en puntos clave?
- [ ] ¿Validación de datos implementada?
- [ ] ¿user_id añadido automáticamente si es privado?
- [ ] ¿Respuesta JSON consistente?
- [ ] ¿Test en Postman creado?
- [ ] ¿Documentación actualizada?

---

## 🚀 **Próximos Pasos**

1. **Usar esta guía** para crear tus endpoints específicos
2. **Mantener consistencia** con las convenciones establecidas
3. **Testear siempre** con Postman antes de integrar frontend
4. **Documentar cambios** importantes en el README

¡Con esta metodología puedes crear endpoints robustos y consistentes para cualquier SaaS! 🎯