import axios from 'axios';
import Logger from './logger';

let authContextRef = null;

// Setup function to provide auth context reference
export const setupAxiosInterceptor = (authContext) => {
  authContextRef = authContext;
};

// Request interceptor to add custom auth headers
axios.interceptors.request.use(
  (config) => {
    // For our custom API, we need Auth (API key) and Token (JWT) headers
    // Don't add if headers already exist
    if (!config.headers.Auth) {
      config.headers.Auth = import.meta.env.VITE_AUTH;
    }

    // Add JWT token for authenticated endpoints
    if (!config.headers.Token && authContextRef?.token) {
      const token = authContextRef.token;
      if (token && authContextRef?.isTokenValid(token)) {
        config.headers.Token = token;
      }
    }

    return config;
  },
  (error) => {
    return Promise.reject(error);
  }
);

// Response interceptor to handle expired tokens and errors
axios.interceptors.response.use(
  (response) => {
    return response;
  },
  (error) => {
    // Handle 401 unauthorized responses (token expired/invalid)
    if (error.response?.status === 401) {
      const isPublicRoute = window.location.pathname.includes('/login') || 
                           window.location.pathname.includes('/register');
      
      // Solo procesar logout automático si NO estamos en rutas públicas
      if (!isPublicRoute) {
        Logger.warn('401 Unauthorized - Token expired or invalid');
        
        // Clear auth data
        localStorage.removeItem('authToken');
        localStorage.removeItem('authUser');
        
        // Show a user-friendly message
        const message = error.response?.data?.message || 'Su sesión ha expirado. Por favor, inicie sesión nuevamente.';
        
        Logger.warn('Session expired:', message);
        
        // Redirect to login with a message
        setTimeout(() => {
          window.location.href = '/login?expired=true';
        }, 1000);
      }
    }

    // Handle 403 subscription expired responses
    if (error.response?.status === 403 && error.response?.data?.subscription_expired) {
      const subscriptionData = error.response.data;
      
      Logger.warn('Subscription expired - redirecting to subscribe page', {
        status: subscriptionData.subscription_status,
        plan: subscriptionData.plan_name,
        period_end: subscriptionData.current_period_end
      });
      
      // Clear auth data to force re-login after subscription renewal
      localStorage.removeItem('authToken');
      localStorage.removeItem('authUser');
      
      // Create detailed message based on subscription status
      let message = 'Su suscripción ha expirado.';
      if (subscriptionData.subscription_status === 'past_due') {
        message = 'Su pago no pudo procesarse. Por favor, actualice su método de pago.';
      } else if (subscriptionData.subscription_status === 'canceled') {
        message = 'Su suscripción ha sido cancelada. Renueve su plan para continuar.';
      }
      
      // Redirect to subscribe page with specific parameters
      const params = new URLSearchParams({
        expired: 'subscription',
        status: subscriptionData.subscription_status,
        message: message
      }).toString();
      
      setTimeout(() => {
        window.location.href = `/subscribe?${params}`;
      }, 1000);
      
      return Promise.reject(error);
    }

    // Handle other status codes if needed
    if (error.response?.status === 403) {
      Logger.warn('Access denied - Insufficient permissions');
    }

    return Promise.reject(error);
  }
);

export default axios;