# Lava Market — E-Commerce Platform with Physical Entropy

Full-featured marketplace/catalog platform built with Laravel 11, featuring Stripe payment integration and a unique physical entropy system powered by a lava lamp for cryptographic randomness.

## Features

- Product catalog with categories and inventory management
- Shopping cart and checkout flow
- Stripe payment gateway (test & live modes)
- User authentication and account management
- Order history and invoice generation (PDF via queue)
- Email notifications (Gmail SMTP)
- **LAVA_ENTROPY system**: physical lava lamp generates true random entropy for cryptographic operations
- Stripe webhook integration for payment event handling

## Tech Stack

| Layer | Technology |
|-------|-----------|
| Framework | Laravel 11 (PHP 8.x) |
| Database | MySQL |
| Frontend | Blade templates + Vue.js |
| Payments | Stripe (Stripe PHP SDK + Stripe CLI) |
| Email | Gmail SMTP (Laravel Mail + queues) |
| Queue | Laravel Queue (database driver) |
| Build | Laravel Mix, Webpack |
| Entropy | Python 3 + OpenCV (lava lamp physical entropy) |

## Requirements

- PHP 8.x + Composer
- Node.js + NPM
- MySQL
- Python 3 with `opencv-python` and `numpy` (for LAVA_ENTROPY)
- Stripe CLI (for webhook testing)

## Setup & Run

1. **Clone and install dependencies**
   ```bash
   git clone https://github.com/Javier-roman/lava-market.git
   cd lava-market
   composer install
   npm install
   ```

2. **Configure environment**
   ```bash
   cp .env.example .env
   php artisan key:generate
   # Edit .env with your DB credentials, Stripe keys, and SMTP settings
   ```

3. **Run migrations and seed**
   ```bash
   php artisan migrate
   php artisan db:seed
   ```

4. **Build frontend assets**
   ```bash
   npm run dev
   ```

5. **Start the application**
   ```bash
   php artisan serve
   # In another terminal:
   php artisan queue:work --tries=3
   ```

6. **Start Stripe webhook listener (development)**
   ```bash
   stripe listen --forward-to localhost:8000/stripe/webhook
   ```

## Environment Variables

Copy `.env.example` to `.env` and fill in:

| Variable | Description |
|----------|-------------|
| `APP_KEY` | Generate with `php artisan key:generate` |
| `DB_*` | MySQL connection settings |
| `MAIL_USERNAME` | Gmail address |
| `MAIL_PASSWORD` | Gmail App Password |
| `STRIPE_KEY` | Stripe publishable key |
| `STRIPE_SECRET` | Stripe secret key |
| `STRIPE_WEBHOOK_SECRET` | From `stripe listen` CLI output |

## LAVA_ENTROPY System

The platform includes an optional physical entropy source using a lava lamp and webcam:

```bash
# Install Python dependencies
pip install opencv-python numpy

# Set output path
export LAVA_ENTROPY_OUTPUT=storage/lava/entropy.txt

# Run entropy capture (requires webcam + lava lamp)
python entropy.py --once

# Or use fake entropy for testing (no camera needed)
python entropy_test_fake.py

# Ingest entropy into the system
php artisan entropy:ingest
```

## License

MIT
