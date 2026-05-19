# Architecture

## Domain Structure

Each domain under `app/Domains/` is a self-contained vertical slice of functionality. The convention is:

```
app/Domains/{DomainName}/
├── Enums/          Backed PHP enums with HasLabels trait
├── Models/         Eloquent models (domain owns its own models)
├── DTOs/           Immutable data transfer objects extending BaseDTO
├── Events/         Domain events (dispatched after state changes)
├── Listeners/      Synchronous event handlers that dispatch async jobs
├── Services/       Business logic — thin, injectable, no HTTP concerns
├── Jobs/           Async queue workers implementing ShouldQueue
└── Http/
    ├── Controllers/  Thin — delegate to services, return resources
    ├── Requests/     Validation rules isolated from controllers
    └── Resources/    API response shaping (JsonResource)
```

## Cross-Domain References

Models in one domain can reference models in another via fully-qualified namespaces:

```php
// OrderItem.php in Orders domain
use App\Domains\Inventory\Models\Product;

public function product(): BelongsTo
{
    return $this->belongsTo(Product::class);
}
```

There are no `App\Models\*` domain models — they all live inside their domain.

## Service Layer Pattern

Services contain the business logic. Controllers are strictly thin:

```php
// Controller: validate → build DTO → call service → return resource
public function store(CreateOrderRequest $request): JsonResponse
{
    $dto   = OrderDTO::fromArray(array_merge($request->validated(), ['user_id' => $request->user()->id]));
    $order = $this->orderService->createOrder($dto);
    return response()->json(new OrderResource($order), 201);
}

// Service: transaction → persist → fire event → return model
public function createOrder(OrderDTO $dto): Order
{
    $order = DB::transaction(fn () => ...);
    event(new OrderPlaced($order));
    return $order->load('items.product');
}
```

## DTO Pattern

DTOs are immutable value objects built via `fromArray()` factory methods:

```php
final class OrderDTO extends BaseDTO
{
    public function __construct(
        public readonly int $userId,
        public readonly string $currency,
        public readonly ?string $notes,
        public readonly array $items,   // OrderItemDTO[]
    ) {}

    public static function fromArray(array $data): static
    {
        return new static(
            userId: (int) $data['user_id'],
            currency: $data['currency'] ?? 'USD',
            notes: $data['notes'] ?? null,
            items: array_map(fn ($item) => OrderItemDTO::fromArray($item), $data['items']),
        );
    }
}
```

## Event-Driven Flow

Events are fired synchronously from services. Listeners are synchronous (they immediately dispatch async jobs). The `after_commit => true` setting in `config/queue.php` ensures jobs only start processing after the DB transaction is committed.

```
OrderService → event(OrderPlaced) → HandleOrderPlaced listener
                                         → dispatch to Redis queues
                                         → workers pick up independently
```

## Shared Support Layer

`app/Support/` holds infrastructure shared across all domains:

- `DTOs/BaseDTO.php` — abstract base for all DTOs (`fromArray`, `toArray`)
- `Enums/HasLabels.php` — trait giving all backed enums `label()`, `values()`, `options()` methods

## Eloquent Strict Mode

In non-production environments, `Model::shouldBeStrict()` is enabled in `AppServiceProvider`. This enables three guards:
1. `preventLazyLoading()` — throws on any N+1 query
2. `preventSilentlyDiscardingAttributes()` — throws if you set a non-fillable attribute
3. `preventAccessingMissingAttributes()` — throws on typos in attribute access
