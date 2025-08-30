import React from 'react';
import { Navigate, useLocation } from 'react-router-dom';
import { useAuth } from '../contexts/AuthContext';

const PrivateRoute = ({ children, requiredRole = null }) => {
  const { auth, loading } = useAuth();
  const location = useLocation();

  // Show loading while checking auth
  if (loading) {
    return (
      <div className="d-flex justify-content-center align-items-center" style={{ height: '50vh' }}>
        <div className="text-center">
          <div className="spinner-border" role="status">
            <span className="visually-hidden">Cargando...</span>
          </div>
          <p className="mt-2">Verificando autenticación...</p>
        </div>
      </div>
    );
  }

  // Redirect to login if not authenticated
  if (!auth.token || !auth.user) {
    return <Navigate to="/login" state={{ from: location }} replace />;
  }

  // Check if specific role is required
  if (requiredRole && auth.user.role_user !== requiredRole) {
    return (
      <div className="container py-5">
        <div className="text-center">
          <h2>Acceso Denegado</h2>
          <p>No tienes permisos para acceder a esta página.</p>
          <p>Rol requerido: <strong>{requiredRole}</strong></p>
          <p>Tu rol: <strong>{auth.user.role_user}</strong></p>
        </div>
      </div>
    );
  }

  return children;
};

// Helper component for role-based rendering
export const RoleGuard = ({ children, allowedRoles = [], user }) => {
  if (!user) return null;
  
  if (allowedRoles.length === 0 || allowedRoles.includes(user.role_user)) {
    return children;
  }
  
  return null;
};

export default PrivateRoute;