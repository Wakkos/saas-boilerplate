import React, { createContext, useContext, useState, useEffect, useCallback } from "react";
import { setupAxiosInterceptor } from "../utils/axiosInterceptor";
import { authService, userService, subscriptionService } from "../services/api";
import Logger from "../utils/logger";

const AuthContext = createContext();

export function useAuth() {
  const context = useContext(AuthContext);
  if (!context) {
    throw new Error("useAuth must be used within an AuthProvider");
  }
  return context;
}

export function AuthProvider({ children }) {
  const [auth, setAuth] = useState({ token: null, user: null });
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState(null);

  // Token validation helper
  const isTokenValid = useCallback((token) => {
    if (!token) return false;
    
    try {
      // Basic JWT structure validation
      const parts = token.split('.');
      if (parts.length !== 3) return false;
      
      // Decode payload to check expiration
      const payload = JSON.parse(atob(parts[1]));
      
      if (!payload.exp) return false;
      
      // Handle both Unix timestamp and date string formats
      let expirationTime;
      if (typeof payload.exp === 'number') {
        expirationTime = payload.exp;
      } else {
        return false;
      }
      
      const currentTime = Math.floor(Date.now() / 1000);
      return expirationTime > currentTime;
    } catch (error) {
      Logger.warn('Token validation error:', error);
      return false;
    }
  }, []);

  // Initialize auth from localStorage
  useEffect(() => {
    const initializeAuth = async () => {
      try {
        const storedToken = localStorage.getItem('authToken');
        const storedUser = localStorage.getItem('authUser');
        
        if (storedToken && storedUser && isTokenValid(storedToken)) {
          const user = JSON.parse(storedUser);
          setAuth({ token: storedToken, user });
          
          // Setup axios interceptor with current auth context
          setupAxiosInterceptor({ isTokenValid, token: storedToken });
        } else {
          // Clear invalid auth data
          clearAuth();
        }
      } catch (error) {
        Logger.error('Auth initialization error:', error);
        clearAuth();
      } finally {
        setLoading(false);
      }
    };

    initializeAuth();
  }, [isTokenValid]);

  // Subscription status polling - verificar cada 10 minutos si está autenticado
  useEffect(() => {
    if (!auth.token || !auth.user) return;

    const checkSubscriptionStatus = async () => {
      try {
        const subscription = await subscriptionService.getCurrentSubscription();
        
        // Verificar si el estado cambió a uno que requiere acción
        if (subscription.results && 
            (subscription.results.status === 'past_due' || 
             subscription.results.status === 'canceled' ||
             subscription.results.status === 'unpaid')) {
          
          Logger.warn('Subscription status requires attention:', {
            status: subscription.results.status,
            plan: subscription.results.plan_name
          });
          
          // Si está past_due o unpaid, deslogear inmediatamente
          if (subscription.results.status === 'past_due' || 
              subscription.results.status === 'unpaid') {
            
            Logger.warn('Subscription payment issue - logging out user');
            logout('subscription_expired');
            return;
          }
          
          // Si está canceled pero aún en período de gracia, solo mostrar aviso
          if (subscription.results.status === 'canceled' && 
              subscription.results.current_period_end) {
            const periodEnd = new Date(subscription.results.current_period_end);
            const now = new Date();
            
            if (periodEnd < now) {
              Logger.warn('Subscription period ended - logging out user');
              logout('subscription_expired');
              return;
            }
          }
        }
      } catch (error) {
        // Si hay error 403 por suscripción, el interceptor ya lo manejará
        if (error.response?.status === 403 && error.response?.data?.subscription_expired) {
          // El interceptor ya maneja esto, no hacer nada aquí
          return;
        }
        
        // Otros errores solo loguear, no deslogear
        Logger.error('Error checking subscription status:', error);
      }
    };

    // Verificar inmediatamente al autenticarse
    checkSubscriptionStatus();
    
    // Luego verificar cada 10 minutos
    const subscriptionCheckInterval = setInterval(checkSubscriptionStatus, 10 * 60 * 1000);
    
    return () => {
      clearInterval(subscriptionCheckInterval);
    };
  }, [auth.token, auth.user, logout]);

  const setToken = (token, user) => {
    if (token && user) {
      localStorage.setItem('authToken', token);
      localStorage.setItem('authUser', JSON.stringify(user));
      setAuth({ token, user });
      setupAxiosInterceptor({ isTokenValid, token });
    }
  };

  const clearAuth = () => {
    localStorage.removeItem('authToken');
    localStorage.removeItem('authUser');
    setAuth({ token: null, user: null });
    setError(null);
  };

  const logout = async (reason = 'manual') => {
    try {
      // Solo llamar al backend si es logout manual (no si token expiró)
      if (reason === 'manual' && auth.token && isTokenValid(auth.token)) {
        await userService.logout();
      }
    } catch (error) {
      Logger.warn('Logout API call failed:', error);
    } finally {
      clearAuth();
      // Solo redirigir si estamos en una ruta protegida
      if (!window.location.pathname.includes('/login') && 
          !window.location.pathname.includes('/register')) {
        
        // Si es logout por suscripción expirada, redirigir a subscribe
        if (reason === 'subscription_expired') {
          window.location.href = '/subscribe?expired=subscription';
        } else {
          window.location.href = '/login';
        }
      }
    }
  };

  const login = async (email, password) => {
    setLoading(true);
    setError(null);
    Logger.debug('AuthContext login called', { email });

    try {
      const response = await authService.login(email, password);
      Logger.api('POST', '/users?login=true', { email }, response);

      if (response.results && response.results.jwt) {
        const { jwt, ...userData } = response.results;
        setToken(jwt, userData);
        Logger.log('Login successful, token set');
        return { success: true, user: userData };
      } else {
        Logger.error('Invalid login response format:', response);
        throw new Error('Invalid login response format');
      }
    } catch (error) {
      Logger.error('Login error details:', error);
      Logger.error('Error response:', error.response?.data);
      Logger.error('Error status:', error.response?.status);
      const errorMessage = error.response?.data?.message || 'Error de inicio de sesión';
      setError(errorMessage);
      return { success: false, error: errorMessage };
    } finally {
      setLoading(false);
    }
  };

  const register = async (userData) => {
    setLoading(true);
    setError(null);

    try {
      const response = await authService.register(userData);

      if (response.results && response.results.user) {
        // Registration successful, but don't auto-login
        return { success: true, user: response.results.user };
      } else {
        throw new Error('Invalid registration response format');
      }
    } catch (error) {
      const errorMessage = error.response?.data?.message || 'Error de registro';
      setError(errorMessage);
      return { success: false, error: errorMessage };
    } finally {
      setLoading(false);
    }
  };

  const googleLogin = async (credential) => {
    setLoading(true);
    setError(null);

    try {
      const response = await authService.googleAuth(credential);

      if (response.results && response.results.jwt) {
        const { jwt, ...userData } = response.results;
        setToken(jwt, userData);
        return { success: true, user: userData };
      } else {
        throw new Error('Invalid Google login response format');
      }
    } catch (error) {
      const errorMessage = error.response?.data?.message || 'Error de inicio de sesión con Google';
      setError(errorMessage);
      return { success: false, error: errorMessage };
    } finally {
      setLoading(false);
    }
  };

  // Check if user has specific role
  const hasRole = (role) => {
    return auth.user?.role_user === role;
  };

  // Check if user is verified
  const isVerified = () => {
    return auth.user?.verified_user === 1;
  };

  const value = {
    auth,
    loading,
    error,
    isTokenValid,
    login,
    register,
    googleLogin,
    logout,
    setToken,
    clearAuth,
    hasRole,
    isVerified,
    setError
  };

  return (
    <AuthContext.Provider value={value}>
      {children}
    </AuthContext.Provider>
  );
}