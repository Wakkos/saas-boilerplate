# SaaS Boilerplate

A modern, production-ready SaaS application boilerplate with subscription management, authentication, and payment processing.

## Features

- **User Authentication**: JWT-based authentication with secure token management
- **Google OAuth Integration**: Seamless social login functionality
- **Subscription Management**: Complete Stripe integration for payment processing
- **RESTful API**: Well-structured backend API with PHP
- **Modern Frontend**: React-based single-page application
- **Database Ready**: MySQL database schema with user and subscription management
- **Webhook Support**: Stripe webhook handling for real-time payment updates

## Tech Stack

### Frontend
- React 18
- Vite
- Axios for API communication
- SCSS for styling
- Google OAuth integration

### Backend
- PHP 8+
- MySQL database
- JWT authentication
- Stripe PHP SDK
- RESTful API architecture

## Project Structure

```
├── frontend/          # React application
│   ├── src/
│   │   ├── components/
│   │   ├── contexts/
│   │   ├── services/
│   │   └── views/
│   └── package.json
├── backend/           # PHP API
│   ├── controllers/
│   ├── models/
│   ├── routes/
│   ├── database/
│   └── index.php
└── documentation/     # Setup guides
```

## Quick Start

### Prerequisites

- PHP 8.0 or higher
- MySQL 5.7 or higher
- Node.js 16+ and npm
- Composer (PHP dependency manager)
- Stripe account for payment processing

### Installation

1. Clone the repository:
```bash
git clone git@github.com:Wakkos/saas-boilerplate.git
cd saas-boilerplate
```

2. Set up the backend:
```bash
cd backend
composer install
# Configure your database in config/database.php
# Import the database schema from database/schema.sql
```

3. Set up the frontend:
```bash
cd frontend
npm install
npm run dev
```

### Configuration

#### Backend Configuration
Create a `config/config.php` file with your settings:
- Database credentials
- JWT secret key
- Stripe API keys
- CORS settings

#### Frontend Configuration
Update the API endpoint in `frontend/src/services/api.js`

## Documentation

- [Installation Guide](INSTALLATION_GUIDE.md) - Detailed setup instructions
- [Development Guide](DEVELOPMENT_GUIDE.md) - Development workflow and best practices
- [Stripe Subscriptions Guide](STRIPE_SUBSCRIPTIONS_GUIDE.md) - Payment integration setup

## API Documentation

The Postman collection (`SaaS-Boilerplate-API.postman_collection.json`) includes all available endpoints with example requests.

## Key Features Breakdown

### Authentication System
- JWT token-based authentication
- Secure password hashing
- Token refresh mechanism
- Google OAuth integration

### Subscription Management
- Multiple subscription tiers
- Stripe payment processing
- Webhook handling for payment events
- Subscription status tracking

### Database Schema
- Users table with authentication details
- Subscriptions table for payment tracking
- Extensible schema for additional features

## Development

### Running the Development Server

Frontend:
```bash
cd frontend
npm run dev
```

Backend:
```bash
cd backend
php -S localhost:8000
```

### Building for Production

Frontend:
```bash
cd frontend
npm run build
```

## Security Considerations

- All API endpoints require authentication (except login/register)
- JWT tokens expire after configured time
- Passwords are hashed using bcrypt
- CORS properly configured
- SQL injection prevention through prepared statements
- XSS protection in React

## Contributing

1. Fork the repository
2. Create your feature branch (`git checkout -b feature/amazing-feature`)
3. Commit your changes (`git commit -m 'Add some amazing feature'`)
4. Push to the branch (`git push origin feature/amazing-feature`)
5. Open a Pull Request

## License

This project is available as open-source software.

## Support

For issues, questions, or suggestions, please open an issue on GitHub.