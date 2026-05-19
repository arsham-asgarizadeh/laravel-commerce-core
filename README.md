# laravel-commerce-core

Enterprise-grade Laravel 12 commerce processing backend. A scalable, event-driven REST API demonstrating senior-level architecture with modular domain design, asynchronous queue processing, and clean separation of concerns.

---

## Tech Stack

| Layer | Technology |
|---|---|
| Framework | Laravel 12 |
| Language | PHP 8.2 |
| Database | MySQL 8.0 |
| Cache / Queue | Redis |
| Queue Dashboard | Laravel Horizon |
| Authentication | Laravel Sanctum |
| Containerization | Docker (PHP-FPM + Nginx) |
| CI/CD | GitHub Actions |
| Testing | Pest |
| Static Analysis | PHPStan (level 5) |
| Code Style | Laravel Pint |

---

## Architecture

The project uses a **modular domain structure** under `app/Domains/`, where each bounded context owns its models, services, events, jobs, and HTTP layer.

```
app/
├── Domains/
│   ├── Orders/          # Core order management
│   ├── Inventory/       # Products and stock
│   ├── Payments/        # Payment processing
│   ├── ERP/             # ERP synchronization
│   └── Notifications/   # Webhook delivery
├── Http/
│   ├── Controllers/Api/ # Shared auth controllers
│   └── Middleware/
├── Models/              # Shared models (User)
├── Providers/           # App, Event, Horizon
└── Support/             # BaseDTO, HasLabels trait
```

### Order Flow (Event-Driven)

```
POST /api/v1/orders
    │
    ▼
OrderService::createOrder()
    │  DB transaction: create Order + OrderItems
    │
    ▼
OrderPlaced event fired
    │
    ▼
HandleOrderPlaced listener
    ├── ReserveInventoryJob  → [inventory queue]
    ├── ProcessPaymentJob    → [payments queue]
    ├── SendOrderToErpJob    → [erp queue]
    └── SendWebhookJob       → [webhooks queue]
```

---

## API Endpoints

| Method | Endpoint | Auth | Description |
|---|---|---|---|
| POST | `/api/v1/auth/register` | — | Register a new user |
| POST | `/api/v1/auth/login` | — | Login and receive token |
| POST | `/api/v1/auth/logout` | ✓ | Revoke current token |
| GET | `/api/v1/orders` | ✓ | List authenticated user's orders |
| POST | `/api/v1/orders` | ✓ | Create a new order |
| GET | `/api/v1/orders/{id}` | ✓ | Get order details |
| PATCH | `/api/v1/orders/{id}` | ✓ | Update order status |
| GET | `/api/v1/products` | ✓ | List active products |
| POST | `/api/v1/products` | ✓ | Create a new product |
| GET | `/api/v1/products/{id}` | ✓ | Get product details |

All endpoints return JSON. Authentication uses `Authorization: Bearer <token>`.

---

## Quick Start (Docker)

### Prerequisites
- Docker & Docker Compose
- Make (optional but recommended)

### Setup

```bash
# 1. Clone and enter the project
git clone <repo-url> laravel-commerce-core
cd laravel-commerce-core

# 2. Copy env and update if needed
cp .env.example .env

# 3. Build and start containers
make build
make up

# 4. Install PHP dependencies
docker-compose exec app composer install

# 5. Generate app key
make key

# 6. Run migrations and seed
make fresh

# 7. Start Horizon queue worker
make horizon
```

The API is now available at **http://localhost:8080**.

---

## Queue Setup

Laravel Horizon manages 5 dedicated queues:

| Queue | Purpose | Retry | Backoff |
|---|---|---|---|
| `default` | General jobs | 3 | — |
| `inventory` | Stock reservation | 3 | 5s, 30s, 60s |
| `payments` | Payment processing | 3 | 10s, 60s, 300s |
| `erp` | ERP synchronization | 5 | 30s → 30min |
| `webhooks` | Webhook delivery | 10 | exponential |

Access the Horizon dashboard at **http://localhost:8080/horizon**.

---

## Testing

```bash
# Run all tests
make test

# Run with coverage report
make test-coverage
```

Tests use MySQL (not SQLite) to catch real FK constraints and decimal precision issues.

---

## Code Quality

```bash
# Fix code style
make pint

# Check style without fixing
make pint-check

# Run static analysis (level 5)
make phpstan
```

---

## Makefile Commands

```
make up              Start all Docker containers
make down            Stop all containers
make build           Rebuild containers from scratch
make shell           Open a shell in the app container
make migrate         Run database migrations
make seed            Seed the database
make fresh           Fresh migration + seed
make test            Run the test suite
make pint            Fix code style
make phpstan         Run static analysis
make horizon         Start Horizon queue worker
make logs            Tail app + nginx logs
```

---

## Sample API Requests

**Register:**
```bash
curl -X POST http://localhost:8080/api/v1/auth/register \
  -H "Content-Type: application/json" \
  -d '{"name":"John","email":"john@example.com","password":"Password123!","password_confirmation":"Password123!"}'
```

**Create Order:**
```bash
curl -X POST http://localhost:8080/api/v1/orders \
  -H "Authorization: Bearer <token>" \
  -H "Content-Type: application/json" \
  -d '{"currency":"EUR","items":[{"product_id":1,"quantity":2,"unit_price":49.99}]}'
```

**Complete an Order:**
```bash
# Step 1 — move to processing
curl -X PATCH http://localhost:8080/api/v1/orders/1 \
  -H "Authorization: Bearer <token>" \
  -H "Content-Type: application/json" \
  -d '{"status":"processing"}'

# Step 2 — mark as completed
curl -X PATCH http://localhost:8080/api/v1/orders/1 \
  -H "Authorization: Bearer <token>" \
  -H "Content-Type: application/json" \
  -d '{"status":"completed"}'
```

---

## Future Improvements

- RBAC with Sanctum token abilities
- Order Policy for fine-grained authorization
- Real payment gateway integration (Stripe/PayPal)
- Real ERP integration (SAP/NetSuite)
- Webhook subscription management (dynamic URLs)
- Event sourcing for audit trail
- API versioning strategy (v2)
- Rate limiting per user
