# 🎯 Stripe Subscriptions Integration Guide

## ✅ What's Implemented

### Backend Components
- **Database Schema**: Complete subscription tables (plans, subscriptions, invoices, webhooks)
- **Subscription Model**: Full CRUD operations and Stripe integration
- **Webhook Handler**: Secure webhook processing with signature verification
- **API Endpoints**: All necessary subscription management endpoints
- **Security**: Token validation, audit logging, error handling

### Frontend Components
- **Subscription Service**: Complete API integration layer
- **Subscribe Page**: Dynamic plan display and checkout flow
- **Authentication Integration**: Protected subscription routes
- **State Management**: Real-time subscription status tracking

## 🛠️ Setup Instructions

### 1. Database Setup
```sql
-- Create your database first
mysql -u root -p -e "CREATE DATABASE your_project_name CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

-- Import complete schema
mysql -u root -p your_project_name < backend/db/complete_schema.sql
```

### 2. Stripe Configuration

#### Create Stripe Products & Prices
1. Go to [Stripe Dashboard](https://dashboard.stripe.com/products)
2. Create products matching the schema:
   - **Free Plan**: Product ID = `prod_free`, Price ID = `price_free` (free)
   - **Starter Plan**: Product ID = `prod_starter`, Price ID = `price_starter_monthly` ($29/month)
   - **Professional Plan**: Product ID = `prod_professional`, Price ID = `price_professional_monthly` ($99/month)
   - **Enterprise Plan**: Product ID = `prod_enterprise`, Price ID = `price_enterprise_monthly` ($299/month)

#### Configure Environment Variables

**Backend (.env)**:
```env
STRIPE_SECRET_KEY=sk_test_your_stripe_secret_key
STRIPE_PUBLISHABLE_KEY=pk_test_your_stripe_publishable_key  
STRIPE_WEBHOOK_SECRET=whsec_your_webhook_secret
STRIPE_TRIAL_DAYS=14
```

**Frontend (.env)**:
```env
VITE_STRIPE_PUBLISHABLE_KEY=pk_test_your_stripe_publishable_key
```

#### Setup Webhook Endpoint
1. Go to [Stripe Webhooks](https://dashboard.stripe.com/webhooks)
2. Add endpoint: `https://your-domain.com/stripe?webhook`
3. Select events:
   - `checkout.session.completed`
   - `customer.subscription.created`
   - `customer.subscription.updated`
   - `customer.subscription.deleted`
   - `invoice.paid`
   - `invoice.payment_failed`
4. Copy webhook secret to environment variable

### 3. Update Subscription Plans
Edit the plans in `backend/db/subscriptions_schema.sql` to match your Stripe product/price IDs:

```sql
INSERT INTO `subscription_plans` VALUES 
  ('prod_your_starter', 'price_your_starter', 'Starter', '...', 29.00, 'USD', 'month', '["feature1", "feature2"]'),
  -- ... more plans
```

## 🔄 API Endpoints

### Subscription Management
- `GET /subscriptions?plans=true` - Get available plans
- `GET /subscriptions?current=true` - Get user's current subscription
- `POST /subscriptions?create_checkout=true` - Create checkout session
- `POST /subscriptions?cancel=true` - Cancel subscription
- `POST /subscriptions?update=true` - Update subscription
- `GET /subscriptions?invoices=true` - Get user's invoices

### Webhook
- `POST /stripe?webhook` - Stripe webhook handler (no auth)

## 🎨 Frontend Usage

### Subscribe Page
```javascript
import { subscriptionService } from '../services/api';

// Get plans
const plans = await subscriptionService.getPlans();

// Create checkout session
await subscriptionService.createCheckoutSession('price_starter_monthly');

// Cancel subscription
await subscriptionService.cancelSubscription();
```

### Check Subscription Status
```javascript
// In any component
const subscription = await subscriptionService.getCurrentSubscription();

if (subscription.status === 'active') {
  // User has active subscription
}
```

## 🔒 Security Features

### Backend Security
- ✅ Webhook signature verification
- ✅ JWT token validation for all endpoints
- ✅ **Real-time subscription validation** on every authenticated request
- ✅ SQL injection prevention
- ✅ Duplicate webhook protection
- ✅ Comprehensive error handling
- ✅ Audit logging for all events

### Frontend Security
- ✅ Automatic token injection via Axios interceptors
- ✅ **Automatic logout on subscription expiration**
- ✅ Protected routes for subscription pages
- ✅ Input validation and sanitization
- ✅ Secure redirect handling

## 🚨 Subscription Expiration Control

### Real-time Protection System

**Backend Validation (token-validation.php):**
- ✅ Verifies subscription status on **every authenticated request**
- ✅ Blocks access immediately when subscription expires
- ✅ Handles different expiration scenarios:
  - `canceled` + period expired → Block access
  - `past_due` → Block access immediately  
  - `unpaid` → Block access immediately

**Frontend Response Handling (axiosInterceptor.js):**
- ✅ Detects 403 responses with `subscription_expired: true`
- ✅ Automatically clears auth data
- ✅ Redirects to subscription page with specific error message
- ✅ Differentiates between payment failures and cancellations

**Subscription Polling (AuthContext.jsx):**
- ✅ Checks subscription status every 10 minutes
- ✅ Proactive logout for subscription issues
- ✅ Handles edge cases and connection errors

### Expiration Scenarios Handled

1. **Subscription Cancelled + Period Ended**:
   - User loses access immediately after period expiration
   - Redirected to `/subscribe?expired=subscription`
   
2. **Payment Failed (past_due)**:
   - Access blocked immediately on payment failure
   - Message: "Su pago no pudo procesarse. Actualice su método de pago."
   
3. **Subscription Unpaid**:
   - Access blocked after Stripe retry attempts
   - User must resubscribe or update payment method

### Response Flow
```
User Request → Backend Token Validation → Subscription Check → 
If Expired: 403 + subscription_expired → Frontend Interceptor → 
Clear Auth + Redirect to Subscribe Page
```

## 🧪 Testing

### Test Stripe Integration
1. Use Stripe test cards:
   - Success: `4242424242424242`
   - Decline: `4000000000000002`
   - 3D Secure: `4000002760003184`

2. Test webhook events using Stripe CLI:
```bash
stripe listen --forward-to localhost:8080/stripe?webhook
```

### Test Flow
1. **Registration** → User creates account
2. **Plan Selection** → User views `/subscribe`
3. **Checkout** → User clicks subscribe → Redirected to Stripe
4. **Payment** → User completes payment
5. **Webhook** → Stripe sends events → Backend processes
6. **Activation** → User's subscription is activated
7. **Dashboard** → User sees premium features

## 📊 Database Schema

### Key Tables
- `subscription_plans` - Available plans (synced with Stripe)
- `user_subscriptions` - Active user subscriptions
- `subscription_invoices` - Payment history
- `stripe_webhooks` - Webhook audit log

### Subscription Status Flow
```
incomplete → active → canceled
                ↓
            past_due → active (payment recovered)
                ↓
            unpaid → canceled (after retry period)
```

## 🚀 Production Deployment

### Checklist
- [ ] Update Stripe keys to live keys
- [ ] Configure webhook endpoint with HTTPS
- [ ] Test all subscription flows
- [ ] Monitor webhook delivery
- [ ] Set up Stripe monitoring/alerts
- [ ] Configure backup webhook endpoints
- [ ] Test subscription cancellation flow
- [ ] Verify trial period behavior

### Monitoring
- Monitor webhook delivery in Stripe Dashboard
- Check application logs for subscription events
- Set up alerts for failed payments
- Track subscription metrics

## 🔧 Customization

### Add New Plans
1. Create product/price in Stripe Dashboard
2. Update `subscription_plans` table
3. Frontend will automatically display new plans

### Custom Features
- Add usage-based billing with `subscription_usage` table
- Implement proration for plan changes
- Add discount/coupon support
- Custom billing periods (quarterly, yearly)

## 📝 Logs and Debugging

### Backend Logs
- Webhook processing: Check PHP error logs
- Subscription events: Custom Logger class
- Database operations: PDO exception handling

### Frontend Logs
- Development only: Logger utility class
- API calls: Detailed request/response logging
- User actions: Subscription flow tracking

## 🎯 Next Steps

1. **Test the complete flow** with Stripe test mode
2. **Customize subscription plans** to match your business
3. **Add subscription guards** to protected features
4. **Implement usage tracking** if needed
5. **Set up monitoring** and alerts
6. **Go live** with production keys

The subscription system is now fully integrated and ready for production use! 🎉