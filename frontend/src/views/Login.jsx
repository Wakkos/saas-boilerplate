import React, { useState, useEffect } from 'react';
import { Link, useNavigate, useSearchParams } from 'react-router-dom';
import { useAuth } from '../contexts/AuthContext';
import GoogleAuth from '../components/GoogleAuth';
import Logger from '../utils/logger';

const Login = () => {
  const [formData, setFormData] = useState({
    email: '',
    password: ''
  });
  const [showPassword, setShowPassword] = useState(false);
  const { auth, login, loading, error, setError } = useAuth();
  const navigate = useNavigate();
  const [searchParams] = useSearchParams();

  // Mostrar mensaje si el usuario fue redirigido por token expirado
  const isExpired = searchParams.get('expired') === 'true';

  useEffect(() => {
    // Redirigir si ya está autenticado
    if (auth.token && auth.user) {
      navigate('/dashboard', { replace: true });
    }
  }, [auth, navigate]);

  const handleChange = (e) => {
    const { name, value } = e.target;
    setFormData(prev => ({
      ...prev,
      [name]: value
    }));
    // Limpiar error cuando el usuario empiece a escribir
    if (error) setError(null);
  };

  const handleSubmit = async (e) => {
    if (e) e.preventDefault();
    Logger.debug('Login form submitted', formData);
    
    if (!formData.email || !formData.password) {
      setError('Por favor, completa todos los campos');
      Logger.warn('Login validation failed - missing fields');
      return;
    }

    Logger.log('Calling login service...');
    const result = await login(formData.email, formData.password);
    
    if (result.success) {
      Logger.log('Login successful, redirecting to dashboard');
      navigate('/dashboard', { replace: true });
    } else {
      Logger.error('Login failed:', result.error);
    }
  };

  const handleGoogleSuccess = (result) => {
    navigate('/dashboard', { replace: true });
  };

  const handleGoogleError = (errorMessage) => {
    setError(errorMessage);
  };

  return (
    <div className="login-page" style={{ minHeight: '100vh', display: 'flex', alignItems: 'center', backgroundColor: '#f8f9fa' }}>
      <div className="container">
        <div className="row justify-content-center">
          <div className="col-md-6 col-lg-5">
            <div className="card shadow">
              <div className="card-body p-4">
                {/* Header */}
                <div className="text-center mb-4">
                  <h1 className="h3 mb-3">SaaS Boilerplate</h1>
                  <p className="text-muted">Inicia sesión en tu cuenta</p>
                </div>

                {/* Alert messages */}
                {isExpired && (
                  <div className="alert alert-warning" role="alert">
                    Su sesión ha expirado. Por favor, inicie sesión nuevamente.
                  </div>
                )}

                {error && (
                  <div className="alert alert-danger" role="alert">
                    {error}
                  </div>
                )}

                {/* Google Auth - Temporalmente deshabilitado */}
                {/* <div className="mb-4">
                  <GoogleAuth 
                    onSuccess={handleGoogleSuccess}
                    onError={handleGoogleError}
                  />
                </div>

                <div className="text-center mb-4">
                  <span className="text-muted">o continúa con email</span>
                  <hr style={{ margin: '1rem 0', opacity: 0.3 }} />
                </div> */}

                {/* Login Form */}
                <form onSubmit={handleSubmit}>
                  <div className="form-group mb-3">
                    <label htmlFor="email" className="form-label">Email</label>
                    <input
                      type="email"
                      id="email"
                      name="email"
                      className="form-control"
                      placeholder="tu@email.com"
                      value={formData.email}
                      onChange={handleChange}
                      disabled={loading}
                      required
                    />
                  </div>

                  <div className="form-group mb-3">
                    <label htmlFor="password" className="form-label">Contraseña</label>
                    <div style={{ position: 'relative' }}>
                      <input
                        type={showPassword ? 'text' : 'password'}
                        id="password"
                        name="password"
                        className="form-control"
                        placeholder="Tu contraseña"
                        value={formData.password}
                        onChange={handleChange}
                        disabled={loading}
                        required
                      />
                      <button
                        type="button"
                        className="btn btn-link"
                        onClick={() => setShowPassword(!showPassword)}
                        style={{ position: 'absolute', right: '10px', top: '50%', transform: 'translateY(-50%)', padding: 0, border: 'none' }}
                        disabled={loading}
                      >
                        {showPassword ? '👁️' : '👁️‍🗨️'}
                      </button>
                    </div>
                  </div>

                  <button
                    type="button"
                    className="btn btn-primary w-100"
                    onClick={handleSubmit}
                    disabled={loading}
                  >
                    {loading ? 'Iniciando sesión...' : 'Iniciar Sesión'}
                  </button>
                </form>

                {/* Footer */}
                <div className="text-center mt-4">
                  <p className="mb-0">
                    ¿No tienes cuenta?{' '}
                    <Link to="/register" className="text-decoration-none">
                      Regístrate aquí
                    </Link>
                  </p>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  );
};

export default Login;