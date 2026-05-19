# Queues & Horizon

## Queue Names and Purposes

| Queue | Job | Domain | Purpose |
|---|---|---|---|
| `default` | General | All | Catch-all for unspecified jobs |
| `inventory` | `ReserveInventoryJob` | Inventory | Atomically reserve stock |
| `payments` | `ProcessPaymentJob` | Payments | Run payment gateway |
| `erp` | `SendOrderToErpJob` | ERP | Sync order to ERP system |
| `webhooks` | `SendWebhookJob` | Notifications | Deliver outbound webhooks |

## Retry Strategies

Each queue has a domain-appropriate retry policy:

| Queue | `$tries` | `$backoff` | Reasoning |
|---|---|---|---|
| `inventory` | 3 | 5s, 30s, 60s | Stock DB is fast; retries are quick |
| `payments` | 3 | 10s, 60s, 5min | Gateway may be temporarily busy |
| `erp` | 5 | 30s, 2m, 5m, 10m, 30m | ERP systems are slow and unreliable |
| `webhooks` | 10 | 10s → 2hrs (exponential) | Remote endpoints may be down for hours |

## after_commit Configuration

```php
// config/queue.php
'redis' => [
    'driver'       => 'redis',
    'after_commit' => true,   // Critical: jobs only run after DB commit
    ...
],
```

Without `after_commit => true`, `ReserveInventoryJob` could run before the `Order` record is visible in the DB, causing a model-not-found failure.

## Horizon Dashboard

Access at **http://localhost:8080/horizon** (or your domain + `/horizon`).

Access is controlled by the `viewHorizon` gate in `HorizonServiceProvider`:

```php
Gate::define('viewHorizon', function (User $user) {
    return in_array($user->email, config('horizon.allowed_emails', []));
});
```

Set `HORIZON_ALLOWED_EMAILS=your@email.com` in `.env`.

## Running Horizon

```bash
# In Docker
make horizon

# Directly
php artisan horizon

# Check status
php artisan horizon:status

# Graceful restart (for deploys)
php artisan horizon:terminate
```

## Failed Jobs

Failed jobs are stored in the `failed_jobs` table. View and retry via:

```bash
php artisan queue:failed          # list failed jobs
php artisan queue:retry all       # retry all
php artisan queue:retry <uuid>    # retry specific
php artisan queue:flush           # delete all failed
```

Or use the Horizon dashboard's "Failed Jobs" section for a visual interface.

## Adding a New Queue

1. Add the queue name to `config/horizon.php` environments section
2. Create your job with `->onQueue('new-queue-name')` in the dispatcher
3. No further configuration needed — Horizon auto-discovers from the config
