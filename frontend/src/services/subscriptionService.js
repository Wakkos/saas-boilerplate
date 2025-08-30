import axios from '../utils/axiosInterceptor';
import Logger from '../utils/logger';

const API_BASE_URL = import.meta.env.VITE_API_URL;

export const subscriptionService = {
  /**
   * Get available subscription plans
   */
  getPlans: async () => {
    try {
      Logger.debug('Fetching subscription plans');
      const response = await axios.get(`${API_BASE_URL}subscriptions?plans=true`);
      Logger.api('GET', '/subscriptions?plans=true', null, response.data);
      return response.data;
    } catch (error) {
      Logger.error('Error fetching plans:', error);
      throw error;
    }
  },

  /**
   * Get current user subscription
   */
  getCurrentSubscription: async () => {
    try {
      Logger.debug('Fetching current subscription');
      const response = await axios.get(`${API_BASE_URL}subscriptions?current=true`);
      Logger.api('GET', '/subscriptions?current=true', null, response.data);
      return response.data;
    } catch (error) {
      Logger.error('Error fetching subscription:', error);
      throw error;
    }
  },

  /**
   * Create checkout session for subscription
   */
  createCheckoutSession: async (priceId, successUrl, cancelUrl) => {
    try {
      Logger.debug('Creating checkout session', { priceId });
      
      const data = {
        price_id: priceId,
        success_url: successUrl || `${window.location.origin}/dashboard?subscription=success`,
        cancel_url: cancelUrl || `${window.location.origin}/subscribe?canceled=true`
      };
      
      const response = await axios.post(
        `${API_BASE_URL}subscriptions?create_checkout=true`,
        data
      );
      
      Logger.api('POST', '/subscriptions?create_checkout=true', data, response.data);
      
      if (response.data.results?.url) {
        // Redirect to Stripe checkout
        window.location.href = response.data.results.url;
      }
      
      return response.data;
    } catch (error) {
      Logger.error('Error creating checkout session:', error);
      throw error;
    }
  },

  /**
   * Cancel subscription
   */
  cancelSubscription: async () => {
    try {
      Logger.debug('Canceling subscription');
      const response = await axios.post(`${API_BASE_URL}subscriptions?cancel=true`);
      Logger.api('POST', '/subscriptions?cancel=true', null, response.data);
      return response.data;
    } catch (error) {
      Logger.error('Error canceling subscription:', error);
      throw error;
    }
  },

  /**
   * Update subscription (upgrade/downgrade)
   */
  updateSubscription: async (newPriceId) => {
    try {
      Logger.debug('Updating subscription', { newPriceId });
      
      const data = { new_price_id: newPriceId };
      const response = await axios.post(
        `${API_BASE_URL}subscriptions?update=true`,
        data
      );
      
      Logger.api('POST', '/subscriptions?update=true', data, response.data);
      return response.data;
    } catch (error) {
      Logger.error('Error updating subscription:', error);
      throw error;
    }
  },

  /**
   * Get subscription invoices
   */
  getInvoices: async () => {
    try {
      Logger.debug('Fetching invoices');
      const response = await axios.get(`${API_BASE_URL}subscriptions?invoices=true`);
      Logger.api('GET', '/subscriptions?invoices=true', null, response.data);
      return response.data;
    } catch (error) {
      Logger.error('Error fetching invoices:', error);
      throw error;
    }
  }
};

export default subscriptionService;