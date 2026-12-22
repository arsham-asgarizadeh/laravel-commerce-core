<?php

declare(strict_types=1);

namespace App\Domains\Orders\Http\Controllers;

use App\Domains\Orders\DTOs\OrderDTO;
use App\Domains\Orders\Enums\OrderStatus;
use App\Domains\Orders\Http\Requests\CreateOrderRequest;
use App\Domains\Orders\Http\Requests\UpdateOrderStatusRequest;
use App\Domains\Orders\Http\Resources\OrderResource;
use App\Domains\Orders\Models\Order;
use App\Domains\Orders\Services\OrderService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\Response;

class OrderController extends Controller
{
    public function __construct(private readonly OrderService $orderService) {}

    #[OA\Get(
        path: '/api/v1/orders',
        operationId: 'orderIndex',
        summary: 'List the authenticated user\'s orders',
        description: 'Returns a paginated collection of orders belonging to the current user, ordered newest-first. Items and their product snapshots are included in each result.',
        security: [['sanctum' => []]],
        tags: ['Orders'],
        parameters: [
            new OA\Parameter(
                name: 'page',
                in: 'query',
                required: false,
                description: 'Page number (1-indexed).',
                schema: new OA\Schema(type: 'integer', minimum: 1, default: 1),
                example: 1
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Paginated order list.',
                content: new OA\JsonContent(ref: '#/components/schemas/PaginatedOrders')
            ),
            new OA\Response(
                response: 401,
                description: 'Token missing or expired.',
                content: new OA\JsonContent(ref: '#/components/schemas/UnauthenticatedError')
            ),
        ]
    )]
    public function index(Request $request): AnonymousResourceCollection
    {
        $orders = Order::query()
            ->forUser($request->user()->id)
            ->with('items.product')
            ->latest()
            ->paginate(15);

        return OrderResource::collection($orders);
    }

    #[OA\Post(
        path: '/api/v1/orders',
        operationId: 'orderStore',
        summary: 'Place a new order',
        description: <<<'MD'
            Creates an order and synchronously fires the `OrderPlaced` event,
            which dispatches four background jobs:

            | Job | Queue | Responsibility |
            |-----|-------|----------------|
            | `ReserveInventoryJob` | `inventory` | Atomically deducts stock |
            | `ProcessPaymentJob` | `payments` | Charges the payment gateway |
            | `SendOrderToErpJob` | `erp` | Syncs order to ERP, generates invoice |
            | `SendWebhookJob` | `webhooks` | POSTs signed event to configured URL |
            MD,
        security: [['sanctum' => []]],
        tags: ['Orders'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['currency', 'items'],
                properties: [
                    new OA\Property(
                        property: 'currency',
                        type: 'string',
                        minLength: 3,
                        maxLength: 3,
                        description: 'ISO 4217 currency code.',
                        example: 'EUR'
                    ),
                    new OA\Property(
                        property: 'notes',
                        type: 'string',
                        maxLength: 1000,
                        nullable: true,
                        description: 'Optional free-text note attached to the order.',
                        example: 'Please gift-wrap.'
                    ),
                    new OA\Property(
                        property: 'items',
                        type: 'array',
                        minItems: 1,
                        description: 'At least one line item is required.',
                        items: new OA\Items(ref: '#/components/schemas/OrderItemInput')
                    ),
                ],
                example: [
                    'currency' => 'EUR',
                    'notes' => 'Please gift-wrap.',
                    'items' => [
                        ['product_id' => 7, 'quantity' => 2, 'unit_price' => 49.99],
                        ['product_id' => 12, 'quantity' => 1, 'unit_price' => 9.99],
                    ],
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: 'Order created. Background jobs queued.',
                content: new OA\JsonContent(properties: [new OA\Property(property: 'data', ref: '#/components/schemas/Order')], type: 'object')
            ),
            new OA\Response(
                response: 401,
                description: 'Token missing or expired.',
                content: new OA\JsonContent(ref: '#/components/schemas/UnauthenticatedError')
            ),
            new OA\Response(
                response: 422,
                description: 'Validation failed — e.g. unknown product_id or quantity out of range.',
                content: new OA\JsonContent(ref: '#/components/schemas/ValidationError')
            ),
        ]
    )]
    public function store(CreateOrderRequest $request): JsonResponse
    {
        $dto = OrderDTO::fromArray(array_merge(
            $request->validated(),
            ['user_id' => $request->user()->id]
        ));

        $order = $this->orderService->createOrder($dto);

        return (new OrderResource($order))->response()->setStatusCode(Response::HTTP_CREATED);
    }

    #[OA\Get(
        path: '/api/v1/orders/{order}',
        operationId: 'orderShow',
        summary: 'Get a single order',
        description: 'Returns the order with its full item list, product snapshots, and payment record. Returns 403 if the order belongs to a different user.',
        security: [['sanctum' => []]],
        tags: ['Orders'],
        parameters: [
            new OA\Parameter(
                name: 'order',
                in: 'path',
                required: true,
                description: 'The order ID.',
                schema: new OA\Schema(type: 'integer'),
                example: 42
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Order detail with items and payment.',
                content: new OA\JsonContent(properties: [new OA\Property(property: 'data', ref: '#/components/schemas/Order')], type: 'object')
            ),
            new OA\Response(
                response: 401,
                description: 'Token missing or expired.',
                content: new OA\JsonContent(ref: '#/components/schemas/UnauthenticatedError')
            ),
            new OA\Response(
                response: 403,
                description: 'Order exists but belongs to a different user.',
                content: new OA\JsonContent(ref: '#/components/schemas/ForbiddenError')
            ),
            new OA\Response(
                response: 404,
                description: 'Order not found.',
                content: new OA\JsonContent(ref: '#/components/schemas/NotFoundError')
            ),
        ]
    )]
    #[OA\Patch(
        path: '/api/v1/orders/{order}',
        operationId: 'orderUpdate',
        summary: 'Update order status',
        description: <<<'MD'
            Transitions the order to a new status. Only the order owner may update their own order.

            **Allowed transitions:**

            | From | To |
            |------|----|
            | `pending` | `processing`, `cancelled` |
            | `processing` | `completed`, `cancelled` |
            | `completed` | — (terminal) |
            | `cancelled` | — (terminal) |
            MD,
        security: [['sanctum' => []]],
        tags: ['Orders'],
        parameters: [
            new OA\Parameter(
                name: 'order',
                in: 'path',
                required: true,
                description: 'The order ID.',
                schema: new OA\Schema(type: 'integer'),
                example: 42
            ),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['status'],
                properties: [
                    new OA\Property(
                        property: 'status',
                        type: 'string',
                        enum: ['pending', 'processing', 'completed', 'cancelled'],
                        description: 'The target status.',
                        example: 'completed'
                    ),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Status updated. Returns the updated order.',
                content: new OA\JsonContent(properties: [new OA\Property(property: 'data', ref: '#/components/schemas/Order')], type: 'object')
            ),
            new OA\Response(
                response: 401,
                description: 'Token missing or expired.',
                content: new OA\JsonContent(ref: '#/components/schemas/UnauthenticatedError')
            ),
            new OA\Response(
                response: 403,
                description: 'Order belongs to a different user.',
                content: new OA\JsonContent(ref: '#/components/schemas/ForbiddenError')
            ),
            new OA\Response(
                response: 404,
                description: 'Order not found.',
                content: new OA\JsonContent(ref: '#/components/schemas/NotFoundError')
            ),
            new OA\Response(
                response: 422,
                description: 'Invalid status value or transition not allowed (e.g. completed → pending).',
                content: new OA\JsonContent(ref: '#/components/schemas/ValidationError')
            ),
        ]
    )]
    public function update(UpdateOrderStatusRequest $request, Order $order): OrderResource
    {
        if ($order->user_id !== $request->user()->id) {
            abort(Response::HTTP_FORBIDDEN, 'Access denied.');
        }

        $newStatus = OrderStatus::from($request->validated('status'));
        $order = $this->orderService->updateStatus($order, $newStatus);

        return new OrderResource($order);
    }

    public function show(Request $request, Order $order): OrderResource
    {
        if ($order->user_id !== $request->user()->id) {
            abort(Response::HTTP_FORBIDDEN, 'Access denied.');
        }

        $order->load('items.product', 'payment');

        return new OrderResource($order);
    }
}
