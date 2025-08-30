import React, { useState } from 'react';
import { useAuth } from '../contexts/AuthContext';
import { RoleGuard } from '../utils/PrivateRoute';

const Dashboard = () => {
  const { auth, logout, hasRole, isVerified } = useAuth();
  const [isLoggingOut, setIsLoggingOut] = useState(false);

  const handleLogout = async () => {
    setIsLoggingOut(true);
    try {
      await logout('manual');
    } catch (error) {
      console.error('Logout error:', error);
    } finally {
      setIsLoggingOut(false);
    }
  };

  const user = auth.user;

  return (
    <div className="dashboard-page" style={{ minHeight: '100vh', backgroundColor: '#f8f9fa' }}>
      {/* Header */}
      <nav className="navbar navbar-expand-lg navbar-light bg-white shadow-sm">
        <div className="container-fluid">
          <div className="navbar-brand">
            <h5 className="mb-0">SaaS Boilerplate</h5>
          </div>
          <div className="navbar-nav ms-auto">
            <button
              className="btn btn-outline-secondary"
              onClick={handleLogout}
              disabled={isLoggingOut}
            >
              {isLoggingOut ? 'Cerrando sesión...' : 'Cerrar Sesión'}
            </button>
          </div>
        </div>
      </nav>

      <div className="container py-4">
        {/* Welcome Section */}
        <div className="row mb-4">
          <div className="col-12">
            <div className="card">
              <div className="card-body">
                <h1 className="h3 mb-3">
                  ¡Bienvenido, {user?.name_user || 'Usuario'}!
                </h1>
                <p className="text-muted mb-0">
                  Aquí tienes un resumen de tu cuenta y acceso rápido a las funciones principales.
                </p>
              </div>
            </div>
          </div>
        </div>

        {/* User Info Cards */}
        <div className="row mb-4">
          {/* Profile Card */}
          <div className="col-md-6 col-lg-4 mb-3">
            <div className="card h-100">
              <div className="card-body">
                <h5 className="card-title">Tu Perfil</h5>
                <div className="mb-2">
                  <strong>Nombre:</strong> {user?.name_user || 'N/A'}
                </div>
                <div className="mb-2">
                  <strong>Apellido:</strong> {user?.lastname_user || 'N/A'}
                </div>
                <div className="mb-2">
                  <strong>Email:</strong> {user?.email_user || 'N/A'}
                </div>
                <div className="mb-2">
                  <strong>Estado:</strong>{' '}
                  <span className={`badge ${isVerified() ? 'bg-success' : 'bg-warning'}`}>
                    {isVerified() ? 'Verificado' : 'Pendiente verificación'}
                  </span>
                </div>
              </div>
            </div>
          </div>

          {/* Role Card */}
          <div className="col-md-6 col-lg-4 mb-3">
            <div className="card h-100">
              <div className="card-body">
                <h5 className="card-title">Rol y Permisos</h5>
                <div className="mb-2">
                  <strong>Rol:</strong>{' '}
                  <span className={`badge ${
                    user?.role_user === 'admin' ? 'bg-danger' : 
                    user?.role_user === 'premium' ? 'bg-primary' : 'bg-secondary'
                  }`}>
                    {user?.role_user?.toUpperCase() || 'USER'}
                  </span>
                </div>
                <div className="mb-2">
                  <strong>Créditos disponibles:</strong> {user?.available_credits || 0}
                </div>
                <div className="mb-2">
                  <small className="text-muted">
                    {hasRole('admin') && 'Acceso completo de administrador'}
                    {hasRole('premium') && 'Acceso premium activado'}
                    {hasRole('user') && 'Acceso básico de usuario'}
                  </small>
                </div>
              </div>
            </div>
          </div>

          {/* Quick Actions Card */}
          <div className="col-md-12 col-lg-4 mb-3">
            <div className="card h-100">
              <div className="card-body">
                <h5 className="card-title">Acciones Rápidas</h5>
                <div className="d-grid gap-2">
                  <button className="btn btn-primary btn-sm">
                    Actualizar Perfil
                  </button>
                  <button className="btn btn-outline-primary btn-sm">
                    Cambiar Contraseña
                  </button>
                  {!isVerified() && (
                    <button className="btn btn-warning btn-sm">
                      Verificar Email
                    </button>
                  )}
                </div>
              </div>
            </div>
          </div>
        </div>

        {/* Role-based Content */}
        <div className="row">
          {/* Admin Content */}
          <RoleGuard allowedRoles={['admin']} user={user}>
            <div className="col-12 mb-4">
              <div className="card border-danger">
                <div className="card-header bg-danger text-white">
                  <h5 className="card-title mb-0">Panel de Administración</h5>
                </div>
                <div className="card-body">
                  <p>Contenido exclusivo para administradores</p>
                  <div className="d-flex gap-2">
                    <button className="btn btn-danger btn-sm">Gestionar Usuarios</button>
                    <button className="btn btn-outline-danger btn-sm">Ver Estadísticas</button>
                    <button className="btn btn-outline-danger btn-sm">Configuración</button>
                  </div>
                </div>
              </div>
            </div>
          </RoleGuard>

          {/* Premium Content */}
          <RoleGuard allowedRoles={['premium', 'admin']} user={user}>
            <div className="col-12 mb-4">
              <div className="card border-primary">
                <div className="card-header bg-primary text-white">
                  <h5 className="card-title mb-0">Funciones Premium</h5>
                </div>
                <div className="card-body">
                  <p>Contenido exclusivo para usuarios premium</p>
                  <div className="d-flex gap-2">
                    <button className="btn btn-primary btn-sm">Función Premium 1</button>
                    <button className="btn btn-outline-primary btn-sm">Función Premium 2</button>
                  </div>
                </div>
              </div>
            </div>
          </RoleGuard>

          {/* General Content */}
          <div className="col-12">
            <div className="card">
              <div className="card-header">
                <h5 className="card-title mb-0">Funciones Generales</h5>
              </div>
              <div className="card-body">
                <p>Contenido disponible para todos los usuarios autenticados</p>
                <div className="row">
                  <div className="col-md-6">
                    <h6>Características incluidas:</h6>
                    <ul className="list-unstyled">
                      <li>✅ Acceso al dashboard</li>
                      <li>✅ Gestión de perfil</li>
                      <li>✅ Soporte básico</li>
                      {hasRole('premium') && <li>✅ Soporte premium</li>}
                      {hasRole('admin') && <li>✅ Acceso administrativo</li>}
                    </ul>
                  </div>
                  <div className="col-md-6">
                    <h6>Próximamente:</h6>
                    <ul className="list-unstyled text-muted">
                      <li>🚧 Integración con APIs</li>
                      <li>🚧 Reportes avanzados</li>
                      <li>🚧 Notificaciones</li>
                    </ul>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  );
};

export default Dashboard;