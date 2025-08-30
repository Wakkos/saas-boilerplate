import React, { useState, useEffect } from 'react';
import { Link, useNavigate, useSearchParams } from 'react-router-dom';
import { useAuth } from '../contexts/AuthContext';
import { subscriptionService } from '../services/api';
import Logger from '../utils/logger';

const PricingCard = ({ plan, currentPlan, onSubscribe, loading }) => {
  const isCurrentPlan = currentPlan?.plan_id === plan.id;
  const isPremium = plan.name === 'Professional';
  
  return (
    <div className={`card h-100 ${isPremium ? 'border-primary' : ''} position-relative`}>
      {isPremium && (
        <div className="card-header bg-primary text-white text-center">
          <strong>MÁS POPULAR</strong>
        </div>
      )}
      <div className="card-body d-flex flex-column">
        <div className="text-center mb-4">
          <h4 className="card-title">{plan.name}</h4>
          <div className="mb-2">
            <span className="display-4 fw-bold">
              ${plan.price}
            </span>
            <span className="text-muted">/{plan.interval}</span>
          </div>
          <p className="text-muted">{plan.description}</p>
        </div>
        
        <ul className="list-unstyled mb-4 flex-grow-1">
          {plan.features && plan.features.map((feature, index) => (
            <li key={index} className="mb-2">
              <span className="text-success me-2">✓</span>
              {feature}
            </li>
          ))}
        </ul>
        
        <div className="mt-auto">
          {isCurrentPlan ? (
            <button className="btn btn-secondary w-100" disabled>
              Plan Actual
            </button>
          ) : plan.price === 0 ? (
            <button className="btn btn-outline-secondary w-100" disabled>
              Plan Gratuito
            </button>
          ) : (
            <button 
              className={`btn ${isPremium ? 'btn-primary' : 'btn-outline-primary'} w-100`}
              onClick={() => onSubscribe(plan.stripe_price_id)}
              disabled={loading}
            >
              {loading ? 'Procesando...' : 'Suscribirse'}
            </button>
          )}
        </div>
      </div>
    </div>
  );
};

const Subscribe = () => {
  const [plans, setPlans] = useState([]);
  const [currentSubscription, setCurrentSubscription] = useState(null);
  const [loading, setLoading] = useState(true);
  const [subscribing, setSubscribing] = useState(false);
  const [message, setMessage] = useState(null);
  const { auth } = useAuth();
  const navigate = useNavigate();
  const [searchParams] = useSearchParams();

  // Check for success/cancel parameters
  useEffect(() => {
    const canceled = searchParams.get('canceled');
    const expired = searchParams.get('expired');
    const sessionId = searchParams.get('session_id');
    const status = searchParams.get('status');
    const customMessage = searchParams.get('message');
    
    if (expired === 'subscription') {
      // Subscription expired - show specific message
      let alertType = 'danger';
      let alertMessage = customMessage || 'Su suscripción ha expirado. Renueve su plan para continuar.';
      
      if (status === 'past_due') {
        alertType = 'warning';
        alertMessage = customMessage || 'Su pago no pudo procesarse. Por favor, actualice su método de pago para continuar.';
      }
      
      setMessage({ 
        type: alertType, 
        text: alertMessage 
      });
      
      // Clear URL parameters after showing message
      window.history.replaceState({}, document.title, '/subscribe');
      
    } else if (canceled === 'true') {
      setMessage({ 
        type: 'warning', 
        text: 'La suscripción fue cancelada. Puedes intentar nuevamente cuando estés listo.' 
      });
    } else if (sessionId) {
      setMessage({ 
        type: 'success', 
        text: '¡Suscripción exitosa! Tu plan se activará en breve.' 
      });
      // Clear the URL parameters
      window.history.replaceState({}, document.title, '/subscribe');
    }
  }, [searchParams]);

  // Fetch plans and current subscription
  useEffect(() => {
    const fetchData = async () => {
      if (!auth.token) {
        navigate('/login');
        return;
      }

      try {
        setLoading(true);
        
        // Fetch plans
        const plansResponse = await subscriptionService.getPlans();
        Logger.debug('Plans response:', plansResponse);
        
        if (plansResponse.status === 200 && plansResponse.results) {
          setPlans(plansResponse.results);
        }
        
        // Fetch current subscription
        const subResponse = await subscriptionService.getCurrentSubscription();
        Logger.debug('Subscription response:', subResponse);
        
        if (subResponse.status === 200 && subResponse.results) {
          setCurrentSubscription(subResponse.results);
        }
      } catch (error) {
        Logger.error('Error fetching subscription data:', error);
        setMessage({ 
          type: 'danger', 
          text: 'Error al cargar la información de suscripciones. Intenta nuevamente.' 
        });
      } finally {
        setLoading(false);
      }
    };

    fetchData();
  }, [auth.token, navigate]);

  const handleSubscribe = async (priceId) => {
    try {
      setSubscribing(true);
      Logger.debug('Creating checkout session for price:', priceId);
      
      const response = await subscriptionService.createCheckoutSession(priceId);
      
      if (response.status === 200 && response.results?.url) {
        Logger.log('Redirecting to Stripe checkout:', response.results.url);
        // Redirect to Stripe Checkout
        window.location.href = response.results.url;
      } else {
        throw new Error('Failed to create checkout session');
      }
    } catch (error) {
      Logger.error('Subscription error:', error);
      setMessage({ 
        type: 'danger', 
        text: error.response?.data?.results?.message || 'Error al iniciar el proceso de suscripción.' 
      });
      setSubscribing(false);
    }
  };

  const handleCancelSubscription = async () => {
    if (!window.confirm('¿Estás seguro de que quieres cancelar tu suscripción? Mantendrás acceso hasta el final del período de facturación.')) {
      return;
    }

    try {
      setLoading(true);
      const response = await subscriptionService.cancelSubscription();
      
      if (response.status === 200) {
        setMessage({ 
          type: 'success', 
          text: `La suscripción será cancelada al final del período de facturación (${response.results.cancel_at}).` 
        });
        // Refresh subscription data
        const subResponse = await subscriptionService.getCurrentSubscription();
        if (subResponse.status === 200) {
          setCurrentSubscription(subResponse.results);
        }
      }
    } catch (error) {
      Logger.error('Cancel subscription error:', error);
      setMessage({ 
        type: 'danger', 
        text: 'Error al cancelar la suscripción. Intenta nuevamente.' 
      });
    } finally {
      setLoading(false);
    }
  };

  if (loading) {
    return (
      <div className="subscribe-page" style={{ minHeight: '100vh', backgroundColor: '#f8f9fa' }}>
        <nav className="navbar navbar-expand-lg navbar-light bg-white shadow-sm">
          <div className="container-fluid">
            <div className="navbar-brand">
              <h5 className="mb-0">SaaS Boilerplate</h5>
            </div>
          </div>
        </nav>
        <div className="container py-5">
          <div className="text-center">
            <div className="spinner-border" role="status">
              <span className="visually-hidden">Cargando...</span>
            </div>
          </div>
        </div>
      </div>
    );
  }

  return (
    <div className="subscribe-page" style={{ minHeight: '100vh', backgroundColor: '#f8f9fa' }}>
      {/* Header */}
      <nav className="navbar navbar-expand-lg navbar-light bg-white shadow-sm">
        <div className="container-fluid">
          <div className="navbar-brand">
            <h5 className="mb-0">SaaS Boilerplate</h5>
          </div>
          <div className="navbar-nav ms-auto">
            <Link to="/dashboard" className="btn btn-outline-secondary">
              Volver al Dashboard
            </Link>
          </div>
        </div>
      </nav>

      <div className="container py-5">
        {/* Header Section */}
        <div className="text-center mb-5">
          <h1 className="display-4 mb-3">Elige tu Plan</h1>
          <p className="lead text-muted">
            Selecciona el plan que mejor se adapte a tus necesidades
          </p>
        </div>

        {/* Messages */}
        {message && (
          <div className="row mb-4">
            <div className="col-lg-8 mx-auto">
              <div className={`alert alert-${message.type} alert-dismissible fade show`} role="alert">
                {message.text}
                <button 
                  type="button" 
                  className="btn-close" 
                  onClick={() => setMessage(null)}
                ></button>
              </div>
            </div>
          </div>
        )}

        {/* Current Subscription Info */}
        {currentSubscription && currentSubscription.status !== 'free' && (
          <div className="row mb-5">
            <div className="col-lg-8 mx-auto">
              <div className="alert alert-info">
                <h5 className="alert-heading">Tu Suscripción Actual</h5>
                <p className="mb-1">
                  <strong>Plan:</strong> {currentSubscription.plan_name} - 
                  <strong> Estado:</strong> {currentSubscription.status}
                </p>
                {currentSubscription.current_period_end && (
                  <p className="mb-1">
                    <strong>Próxima facturación:</strong> {new Date(currentSubscription.current_period_end).toLocaleDateString()}
                  </p>
                )}
                {currentSubscription.cancel_at_period_end && (
                  <p className="mb-1 text-warning">
                    <strong>La suscripción será cancelada al final del período</strong>
                  </p>
                )}
                {!currentSubscription.cancel_at_period_end && currentSubscription.status === 'active' && (
                  <button 
                    className="btn btn-sm btn-outline-danger mt-2"
                    onClick={handleCancelSubscription}
                    disabled={loading}
                  >
                    Cancelar Suscripción
                  </button>
                )}
              </div>
            </div>
          </div>
        )}

        {/* Pricing Cards */}
        <div className="row">
          {plans.map((plan) => (
            <div key={plan.id} className="col-lg-4 mb-4">
              <PricingCard 
                plan={plan}
                currentPlan={currentSubscription}
                onSubscribe={handleSubscribe}
                loading={subscribing}
              />
            </div>
          ))}
        </div>

        {/* Features Section */}
        <div className="row mt-5">
          <div className="col-12">
            <h3 className="text-center mb-4">Todos los Planes Incluyen</h3>
            <div className="row text-center">
              <div className="col-md-4">
                <div className="mb-4">
                  <span className="display-6">🔒</span>
                  <h5 className="mt-2">Plataforma Segura</h5>
                  <p className="text-muted">Cifrado SSL y almacenamiento seguro de datos</p>
                </div>
              </div>
              <div className="col-md-4">
                <div className="mb-4">
                  <span className="display-6">🎧</span>
                  <h5 className="mt-2">Soporte al Cliente</h5>
                  <p className="text-muted">Soporte por email y chat disponible</p>
                </div>
              </div>
              <div className="col-md-4">
                <div className="mb-4">
                  <span className="display-6">🔄</span>
                  <h5 className="mt-2">Actualizaciones Regulares</h5>
                  <p className="text-muted">Nuevas funciones y mejoras continuas</p>
                </div>
              </div>
            </div>
          </div>
        </div>

        {/* FAQ Section */}
        <div className="row mt-5">
          <div className="col-lg-8 mx-auto">
            <h3 className="text-center mb-4">Preguntas Frecuentes</h3>
            <div className="accordion" id="pricingFAQ">
              <div className="accordion-item">
                <h2 className="accordion-header">
                  <button className="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq1">
                    ¿Puedo cambiar de plan en cualquier momento?
                  </button>
                </h2>
                <div id="faq1" className="accordion-collapse collapse" data-bs-parent="#pricingFAQ">
                  <div className="accordion-body">
                    Sí, puedes actualizar o degradar tu plan en cualquier momento. Los cambios se aplican inmediatamente.
                  </div>
                </div>
              </div>
              
              <div className="accordion-item">
                <h2 className="accordion-header">
                  <button className="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq2">
                    ¿Hay período de prueba?
                  </button>
                </h2>
                <div id="faq2" className="accordion-collapse collapse" data-bs-parent="#pricingFAQ">
                  <div className="accordion-body">
                    Sí, todos los planes premium incluyen 14 días de prueba gratuita. No se requiere tarjeta de crédito para empezar.
                  </div>
                </div>
              </div>
              
              <div className="accordion-item">
                <h2 className="accordion-header">
                  <button className="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq3">
                    ¿Puedo cancelar en cualquier momento?
                  </button>
                </h2>
                <div id="faq3" className="accordion-collapse collapse" data-bs-parent="#pricingFAQ">
                  <div className="accordion-body">
                    Sí, puedes cancelar tu suscripción en cualquier momento. Mantendrás acceso hasta el final de tu período de facturación actual.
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

export default Subscribe;