import axios from 'axios';

const API_BASE_URL = import.meta.env.VITE_API_URL;
const API_KEY = import.meta.env.VITE_AUTH;

// Helper to create form data
const createFormData = (data) => {
  const formData = new URLSearchParams();
  Object.keys(data).forEach(key => {
    if (data[key] !== undefined && data[key] !== null) {
      formData.append(key, data[key]);
    }
  });
  return formData;
};

// Auth Service - NO requiere token
export const authService = {
  // Login traditional
  login: async (email, password) => {
    const response = await axios.post(`${API_BASE_URL}users?login=true`, 
      createFormData({
        email_user: email,
        password_user: password
      }), {
        headers: {
          'Auth': API_KEY,
          'Content-Type': 'application/x-www-form-urlencoded'
        }
      }
    );
    return response.data;
  },

  // Register
  register: async (userData) => {
    const response = await axios.post(`${API_BASE_URL}users?register=true`,
      createFormData({
        name_user: userData.name,
        lastname_user: userData.lastname || '',
        email_user: userData.email,
        password_user: userData.password,
        role_user: 'user'
      }), {
        headers: {
          'Auth': API_KEY,
          'Content-Type': 'application/x-www-form-urlencoded'
        }
      }
    );
    return response.data;
  },

  // Google Auth
  googleAuth: async (credential) => {
    const response = await axios.post(`${API_BASE_URL}users?google=true`,
      createFormData({
        credential: credential
      }), {
        headers: {
          'Auth': API_KEY,
          'Content-Type': 'application/x-www-form-urlencoded'
        }
      }
    );
    return response.data;
  },

  // Health check (público)
  healthCheck: async () => {
    const response = await axios.get(`${API_BASE_URL}health`);
    return response.data;
  }
};

// User Service - REQUIERE token (se añade automáticamente por interceptor)
export const userService = {
  // Logout (revoca token en backend)
  logout: async () => {
    const response = await axios.post(`${API_BASE_URL}users?logout=true`, {}, {
      headers: {
        'Auth': API_KEY
        // Token se añade automáticamente por interceptor
      }
    });
    return response.data;
  },

  // Update profile
  updateProfile: async (userData) => {
    const response = await axios.put(`${API_BASE_URL}users?profile=true`,
      createFormData({
        name_user: userData.name,
        lastname_user: userData.lastname
      }), {
        headers: {
          'Auth': API_KEY,
          'Content-Type': 'application/x-www-form-urlencoded'
        }
      }
    );
    return response.data;
  },

  // Change password
  changePassword: async (currentPassword, newPassword) => {
    const response = await axios.put(`${API_BASE_URL}users?password=true`,
      createFormData({
        current_password: currentPassword,
        new_password: newPassword
      }), {
        headers: {
          'Auth': API_KEY,
          'Content-Type': 'application/x-www-form-urlencoded'
        }
      }
    );
    return response.data;
  },

  // Verify email
  verifyEmail: async (token) => {
    const response = await axios.post(`${API_BASE_URL}users?verify=true`,
      createFormData({
        token: token
      }), {
        headers: {
          'Auth': API_KEY,
          'Content-Type': 'application/x-www-form-urlencoded'
        }
      }
    );
    return response.data;
  }
};

// Admin Service - REQUIERE rol admin
export const adminService = {
  // Get all users
  getAllUsers: async () => {
    const response = await axios.get(`${API_BASE_URL}users?admin=true`, {
      headers: {
        'Auth': API_KEY
      }
    });
    return response.data;
  }
  
  // Add more admin endpoints here
};

// Subscription Service - REQUIERE token
export const subscriptionService = {
  // Get available plans
  getPlans: async () => {
    const response = await axios.get(`${API_BASE_URL}subscriptions?plans=true`, {
      headers: { 'Auth': API_KEY }
    });
    return response.data;
  },

  // Get current subscription
  getCurrentSubscription: async () => {
    const response = await axios.get(`${API_BASE_URL}subscriptions?current=true`, {
      headers: { 'Auth': API_KEY }
    });
    return response.data;
  },

  // Create checkout session
  createCheckoutSession: async (priceId) => {
    const response = await axios.post(`${API_BASE_URL}subscriptions?create_checkout=true`,
      createFormData({ price_id: priceId }), {
        headers: {
          'Auth': API_KEY,
          'Content-Type': 'application/x-www-form-urlencoded'
        }
      }
    );
    return response.data;
  },

  // Cancel subscription
  cancelSubscription: async () => {
    const response = await axios.post(`${API_BASE_URL}subscriptions?cancel=true`, {}, {
      headers: { 'Auth': API_KEY }
    });
    return response.data;
  },

  // Get invoices
  getInvoices: async () => {
    const response = await axios.get(`${API_BASE_URL}subscriptions?invoices=true`, {
      headers: { 'Auth': API_KEY }
    });
    return response.data;
  }
};

export default { authService, userService, adminService, subscriptionService };