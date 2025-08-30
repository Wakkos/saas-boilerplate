# SaaS Boilerplate Frontend

Frontend React para SaaS Boilerplate con autenticación JWT híbrida, Google Auth y Stripe.

## 🚀 Características

### ✅ Completado
- **React 18** + **Vite** (desarrollo rápido)
- **Autenticación completa**: Login, Register, Logout
- **Google OAuth integration** (login en 1 clic)
- **JWT híbrido**: Performance + control total del backend
- **Rutas protegidas** con roles de usuario
- **Logout inteligente**: Manual vs automático (token expirado)
- **Servicios API organizados** (separados del contexto)
- **Dashboard dinámico** con contenido según roles
- **UI responsive** con Bootstrap-like styles

### 🚧 Por implementar
- **Stripe integration** (checkout y webhooks)
- **Notificaciones/Toasts**
- **Multi-idioma** (i18next)
- **Testing** (Vitest)

## 🛠️ Tech Stack

- **React 18** - UI framework
- **Vite** - Build tool  
- **React Router** - Navigation
- **Axios** - HTTP client con interceptors
- **Google OAuth** - Authentication
- **Sass** - Styling
- **Context API** - State management

## 📁 Estructura

```
src/
├── components/           # Componentes reutilizables
│   └── GoogleAuth.jsx   # Google authentication
├── contexts/            # React contexts
│   └── AuthContext.jsx # Authentication state
├── services/            # API services
│   └── api.js          # Organized API calls
├── utils/              # Utilities
│   ├── axiosInterceptor.js # Request/response handling
│   └── PrivateRoute.jsx    # Route protection
├── views/              # Page components
│   ├── Login.jsx       # Login page
│   ├── Register.jsx    # Registration page
│   ├── Dashboard.jsx   # User dashboard
│   └── Subscribe.jsx   # Stripe plans (placeholder)
└── App.jsx            # Main app component
```

## ⚙️ Instalación

1. **Instalar dependencias:**
```bash
npm install
```

2. **Configurar variables de entorno:**
```bash
cp .env.example .env
```

Editar `.env`:
```env
VITE_API_URL=http://localhost:8000/
VITE_AUTH=tu_api_key_del_backend
VITE_GOOGLE_CLIENT_ID=tu_google_client_id
```

3. **Iniciar desarrollo:**
```bash
npm run dev
```

## 🔐 Sistema de Autenticación

### Headers requeridos
```javascript
// Para endpoints públicos (login, register)
headers: {
  'Auth': 'api_key'
}

// Para endpoints autenticados  
headers: {
  'Auth': 'api_key',
  'Token': 'jwt_token'  // Se añade automáticamente
}
```

### Flujo de autenticación
1. **Login/Register** → Recibe JWT del backend
2. **JWT se guarda** en localStorage + AuthContext
3. **Axios interceptor** añade headers automáticamente
4. **Token expira** → 401 → Logout automático → Redirect a login
5. **Logout manual** → Revoca token en backend → Limpia estado

### Manejo de estados críticos
- ✅ **Logout manual**: Llama backend + limpia estado
- ✅ **Token expirado**: Solo limpia estado (no llama backend)
- ✅ **Rutas públicas**: Login/Register sin token
- ✅ **Rutas protegidas**: Requieren JWT válido
- ✅ **Roles**: Admin, Premium, User con contenido específico

## 🎯 Rutas

| Ruta | Acceso | Descripción |
|------|---------|-------------|
| `/login` | Público | Login con Google/Email |
| `/register` | Público | Registro con Google/Email |
| `/dashboard` | Privado | Dashboard principal |
| `/subscribe` | Privado | Planes de Stripe |
| `/admin` | Admin only | Panel de administración |

## 🔧 Servicios API

### authService (sin token)
- `login(email, password)`
- `register(userData)`
- `googleAuth(credential)`
- `healthCheck()`

### userService (con token)
- `logout()`
- `updateProfile(userData)` 
- `changePassword(current, new)`
- `verifyEmail(token)`

### adminService (rol admin)
- `getAllUsers()`

## 🧪 Testing

```bash
# Ejecutar tests
npm run test

# Coverage
npm run test:coverage
```

## 🚀 Production Build

```bash
npm run build
npm run preview
```

## 🔄 Integración Backend

El frontend está diseñado para trabajar con el backend PHP del boilerplate:

- **API Base**: `http://localhost:8000/`
- **Endpoints**: `/users?action=true`
- **Auth**: Header `Auth` + `Token`  
- **Formato**: Form-data para POST/PUT