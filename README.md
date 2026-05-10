# 🏦 УкрКурс — Bank Currency Rates & Branches

Full-stack web application for monitoring exchange rates of Ukrainian banks, viewing bank branch locations, and analyzing rate history.

**Stack:** Laravel 11 (PHP 8.2+) · Vue 3 · Pinia · Vue Router · Tailwind CSS · SQLite · Leaflet

---

## Architecture

```
bank-project/
├── backend/     # Laravel 11 REST API
└── frontend/    # Vue 3 SPA
```

### API Integrations
| Source | Data |
|---|---|
| [MinFin](https://minfin.com.ua/api) | Bank exchange rates (buy/sell) |
| [NBU](https://bank.gov.ua) | Official NBU exchange rates |
| [finance.ua](https://finance.ua) | Bank branch locations |

### Banks included
| Bank | Slug |
|---|---|
| ПриватБанк | `privatbank` |
| Monobank | `monobank` |
| ПУМБ | `pumb` |
| ОТП Банк | `otp-bank` |
| Райффайзен Банк | `raiffeisen-bank-aval` |

---

## Requirements

- **PHP** 8.2+ with extensions: `pdo_sqlite`, `json`, `mbstring`, `openssl`, `tokenizer`, `xml`, `curl`
- **Composer** 2.x
- **Node.js** 18+
- **npm** 9+ (or pnpm/yarn)

---

## Quick Start

### 1. Backend

```bash
cd bank-project/backend

# Install dependencies
composer install

# Configure environment
cp .env.example .env
php artisan key:generate

# Create SQLite database
touch database/database.sqlite

# Run migrations + seed banks & currencies
php artisan migrate

# Seed banks & currencies
php artisan db:seed

# Fetch initial exchange rates from MinFin & NBU
php artisan rates:fetch

# Fetch bank branches from finance.ua
php artisan branches:fetch

# Start the development server
php artisan serve
# → http://localhost:8000
```

### 2. Frontend

```bash
cd bank-project/frontend

# Install dependencies
npm install

# Configure environment (optional, /api/v1 proxied via Vite by default)
cp .env.example .env

# Start development server
npm run dev
# → http://localhost:5173
```

Open **http://localhost:5173** in your browser.

---

## Scheduled Tasks (Production)

Add to your server's crontab to enable automatic data updates:

```
* * * * * cd /path/to/bank-project/backend && php artisan schedule:run >> /dev/null 2>&1
```

This triggers:
- `rates:fetch` — every **30 minutes** (MinFin + NBU rates)
- `branches:fetch` — every **day at 03:00** (branch locations)

---

## Manual Commands

```bash
# Fetch all rates (MinFin + NBU)
php artisan rates:fetch

# Fetch only MinFin rates
php artisan rates:fetch --source=minfin

# Fetch only NBU rates
php artisan rates:fetch --source=nbu

# Sync all bank branches
php artisan branches:fetch

# Sync a specific bank's branches
php artisan branches:fetch --bank=privatbank
```

---

## API Reference

Base URL: `http://localhost:8000/api/v1`

| Method | Endpoint | Description |
|---|---|---|
| GET | `/banks` | List all banks |
| GET | `/banks/{slug}` | Bank detail with current rates & branches |
| GET | `/currencies` | List of currencies |
| GET | `/rates` | Exchange rates with optional filters |
| GET | `/rates/nbu` | NBU official rates + bank averages |
| GET | `/rates/history` | Historical rates for a currency |
| GET | `/branches/nearest` | Nearest bank branches by coordinates |

### Query Parameters

**`GET /rates`**
```
?banks[]=privatbank&banks[]=monobank
&currencies[]=USD&currencies[]=EUR
```

**`GET /rates/history`**
```
?currency=USD&from=2024-01-01&to=2024-01-31
```

**`GET /branches/nearest`**
```
?lat=50.45&lng=30.52&radius=5&bank=privatbank
```

---

## Production Deployment

### Backend

```bash
# Set environment
APP_ENV=production
APP_DEBUG=false
DB_CONNECTION=mysql   # Switch from SQLite for production

# Optimize
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Queue worker (optional, for background jobs)
php artisan queue:work --daemon
```

### Frontend

```bash
npm run build
# Output: dist/ → deploy to CDN or serve via Nginx
```

### Nginx config (example)

```nginx
server {
    listen 80;
    server_name yourdomain.com;

    # Frontend (SPA)
    root /var/www/bank-project/frontend/dist;
    index index.html;
    location / { try_files $uri $uri/ /index.html; }

    # Backend API
    location /api/ {
        proxy_pass http://127.0.0.1:8000;
        proxy_set_header Host $host;
        proxy_set_header X-Real-IP $remote_addr;
    }
}
```

---

## Environment Variables

### Backend (`backend/.env`)

| Variable | Default | Description |
|---|---|---|
| `APP_ENV` | `local` | Application environment |
| `DB_CONNECTION` | `sqlite` | Database driver |
| `MINFIN_API_BASE` | `https://minfin.com.ua/api` | MinFin API base URL |
| `NBU_API_BASE` | `https://bank.gov.ua/NBUStatService/v1/statdirectory` | NBU API base URL |
| `FINANCEUA_API_BASE` | `https://finance.ua` | finance.ua API base URL |
| `RATES_CACHE_TTL` | `30` | Rate cache in minutes |
| `FRONTEND_URL` | `http://localhost:5173` | Allowed CORS origin |

### Frontend (`frontend/.env`)

| Variable | Default | Description |
|---|---|---|
| `VITE_API_URL` | `/api/v1` | API base URL |

---

## Features

- **Exchange Rates** — real-time buy/sell rates from 5+ banks, filterable by bank and currency
- **NBU Official Rates** — official National Bank of Ukraine rates with bank averages
- **Rate History & Statistics** — chart + table with min/max/avg trends over any date range
- **Bank Profiles** — detailed info: description, contacts, logo, rating, current rates, branches list
- **Nearest Branches** — geolocation-based branch search with interactive Leaflet map
- **Auto-updates** — rates every 30 min, branches daily via Laravel Scheduler
- **Responsive** — mobile-first design with Tailwind CSS
