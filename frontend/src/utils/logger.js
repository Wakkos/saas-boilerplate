/**
 * Frontend Logger
 * 
 * Solo registra logs en desarrollo, se silencia automáticamente en producción
 */

const isDevelopment = import.meta.env.DEV;

class Logger {
  static log(message, ...args) {
    if (isDevelopment) {
      console.log(`🔵 ${message}`, ...args);
    }
  }

  static warn(message, ...args) {
    if (isDevelopment) {
      console.warn(`🟡 ${message}`, ...args);
    }
  }

  static error(message, ...args) {
    if (isDevelopment) {
      console.error(`🔴 ${message}`, ...args);
    }
  }

  static debug(message, ...args) {
    if (isDevelopment) {
      console.debug(`🟢 ${message}`, ...args);
    }
  }

  static info(message, ...args) {
    if (isDevelopment) {
      console.info(`ℹ️ ${message}`, ...args);
    }
  }

  // Método para logs de API calls
  static api(method, url, data = null, response = null) {
    if (!isDevelopment) return;
    
    console.group(`📡 API ${method.toUpperCase()} ${url}`);
    if (data) console.log('Request data:', data);
    if (response) console.log('Response:', response);
    console.groupEnd();
  }
}

export default Logger;