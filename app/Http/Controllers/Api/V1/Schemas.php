<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'ValidationError',
    description: 'HTTP 422 — one or more fields failed validation.',
    required: ['message', 'errors'],
    properties: [
        new OA\Property(property: 'message', type: 'string', example: 'The currency field must be 3 characters.'),
        new OA\Property(
            property: 'errors',
            description: 'Map of field name → array of error strings.',
            type: 'object',
            example: ['currency' => ['The currency field must be 3 characters.'], 'items' => ['The items field is required.']],
            additionalProperties: new OA\AdditionalProperties(
                type: 'array',
                items: new OA\Items(type: 'string')
            )
        ),
    ]
)]
#[OA\Schema(
    schema: 'UnauthenticatedError',
    description: 'HTTP 401 — missing or expired token.',
    required: ['message'],
    properties: [
        new OA\Property(property: 'message', type: 'string', example: 'Unauthenticated.'),
    ]
)]
#[OA\Schema(
    schema: 'ForbiddenError',
    description: 'HTTP 403 — authenticated but not authorised.',
    required: ['message'],
    properties: [
        new OA\Property(property: 'message', type: 'string', example: 'Access denied.'),
    ]
)]
#[OA\Schema(
    schema: 'NotFoundError',
    description: 'HTTP 404 — resource does not exist.',
    required: ['message'],
    properties: [
        new OA\Property(property: 'message', type: 'string', example: 'No query results for model [Order] 999.'),
    ]
)]
#[OA\Schema(
    schema: 'AuthResponse',
    description: 'Returned by register and login.',
    required: ['token', 'user'],
    properties: [
        new OA\Property(property: 'token', type: 'string', description: 'Sanctum personal access token.', example: '1|Abc123XYZ'),
        new OA\Property(
            property: 'user',
            required: ['id', 'name', 'email'],
            properties: [
                new OA\Property(property: 'id', type: 'integer', example: 1),
                new OA\Property(property: 'name', type: 'string', example: 'Jane Doe'),
                new OA\Property(property: 'email', type: 'string', format: 'email', example: 'jane@example.com'),
            ],
            type: 'object'
        ),
    ]
)]
#[OA\Schema(
    schema: 'Inventory',
    description: 'Real-time stock levels for a product.',
    required: ['quantity_available', 'quantity_reserved'],
    properties: [
        new OA\Property(property: 'quantity_available', type: 'integer', description: 'Units that can be ordered right now.', example: 120),
        new OA\Property(property: 'quantity_reserved', type: 'integer', description: 'Units held by pending orders.', example: 5),
    ]
)]
#[OA\Schema(
    schema: 'Product',
    description: 'A purchasable product from the catalogue.',
    required: ['id', 'sku', 'name', 'price', 'is_active'],
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 7),
        new OA\Property(property: 'sku', type: 'string', description: 'Unique stock-keeping unit code.', example: 'SKU-AB1234'),
        new OA\Property(property: 'name', type: 'string', example: 'Wireless Headphones Pro'),
        new OA\Property(property: 'description', type: 'string', nullable: true, example: 'Over-ear, 40 h battery life.'),
        new OA\Property(property: 'price', type: 'string', description: 'Decimal price string.', example: '49.99'),
        new OA\Property(property: 'is_active', type: 'boolean', example: true),
        new OA\Property(property: 'inventory', ref: '#/components/schemas/Inventory', nullable: true),
    ]
)]
#[OA\Schema(
    schema: 'OrderItemInput',
    description: 'One line item inside a new-order request.',
    required: ['product_id', 'quantity', 'unit_price'],
    properties: [
        new OA\Property(property: 'product_id', type: 'integer', description: 'Must reference an existing product.', example: 7),
        new OA\Property(property: 'quantity', type: 'integer', minimum: 1, maximum: 9999, example: 2),
        new OA\Property(property: 'unit_price', type: 'number', format: 'float', minimum: 0.01, description: 'Price agreed at checkout. Stored as-is; no server-side recalculation.', example: 49.99),
    ]
)]
#[OA\Schema(
    schema: 'OrderItem',
    description: 'A line item stored on an order.',
    required: ['id', 'product_id', 'quantity', 'unit_price', 'total_price'],
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'product_id', type: 'integer', example: 7),
        new OA\Property(property: 'quantity', type: 'integer', example: 2),
        new OA\Property(property: 'unit_price', type: 'string', description: 'Price per unit at time of order.', example: '49.99'),
        new OA\Property(property: 'total_price', type: 'string', description: 'unit_price × quantity.', example: '99.98'),
        new OA\Property(
            property: 'product',
            nullable: true,
            description: 'Included when the product relation is eager-loaded.',
            properties: [
                new OA\Property(property: 'id', type: 'integer', example: 7),
                new OA\Property(property: 'sku', type: 'string', example: 'SKU-AB1234'),
                new OA\Property(property: 'name', type: 'string', example: 'Wireless Headphones Pro'),
            ],
            type: 'object'
        ),
    ]
)]
#[OA\Schema(
    schema: 'Order',
    description: 'A customer order and its line items.',
    required: ['id', 'status', 'status_label', 'total_amount', 'currency', 'created_at', 'updated_at'],
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 42),
        new OA\Property(
            property: 'status',
            type: 'string',
            enum: ['pending', 'processing', 'completed', 'cancelled'],
            description: 'Machine-readable status value.',
            example: 'pending'
        ),
        new OA\Property(property: 'status_label', type: 'string', description: 'Human-readable status label.', example: 'Pending'),
        new OA\Property(property: 'total_amount', type: 'string', description: 'Sum of all item total_prices.', example: '99.98'),
        new OA\Property(property: 'currency', type: 'string', minLength: 3, maxLength: 3, example: 'EUR'),
        new OA\Property(property: 'notes', type: 'string', nullable: true, example: 'Please gift-wrap.'),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time', example: '2026-05-19T10:00:00+00:00'),
        new OA\Property(property: 'updated_at', type: 'string', format: 'date-time', example: '2026-05-19T10:01:00+00:00'),
        new OA\Property(
            property: 'items',
            type: 'array',
            nullable: true,
            description: 'Included when the items relation is eager-loaded.',
            items: new OA\Items(ref: '#/components/schemas/OrderItem')
        ),
    ]
)]
#[OA\Schema(
    schema: 'PaginatedOrders',
    description: 'Paginated list of orders (Laravel ResourceCollection format).',
    required: ['data', 'links', 'meta'],
    properties: [
        new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/Order')),
        new OA\Property(
            property: 'links',
            required: ['first', 'last', 'prev', 'next'],
            properties: [
                new OA\Property(property: 'first', type: 'string', nullable: true, example: 'http://localhost:8000/api/v1/orders?page=1'),
                new OA\Property(property: 'last', type: 'string', nullable: true, example: 'http://localhost:8000/api/v1/orders?page=3'),
                new OA\Property(property: 'prev', type: 'string', nullable: true),
                new OA\Property(property: 'next', type: 'string', nullable: true, example: 'http://localhost:8000/api/v1/orders?page=2'),
            ],
            type: 'object'
        ),
        new OA\Property(
            property: 'meta',
            required: ['current_page', 'last_page', 'per_page', 'total'],
            properties: [
                new OA\Property(property: 'current_page', type: 'integer', example: 1),
                new OA\Property(property: 'last_page', type: 'integer', example: 3),
                new OA\Property(property: 'per_page', type: 'integer', example: 15),
                new OA\Property(property: 'from', type: 'integer', nullable: true, example: 1),
                new OA\Property(property: 'to', type: 'integer', nullable: true, example: 15),
                new OA\Property(property: 'total', type: 'integer', example: 42),
            ],
            type: 'object'
        ),
    ]
)]
#[OA\Schema(
    schema: 'PaginatedProducts',
    description: 'Paginated list of products (Laravel ResourceCollection format).',
    required: ['data', 'links', 'meta'],
    properties: [
        new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/Product')),
        new OA\Property(
            property: 'links',
            required: ['first', 'last', 'prev', 'next'],
            properties: [
                new OA\Property(property: 'first', type: 'string', nullable: true, example: 'http://localhost:8000/api/v1/products?page=1'),
                new OA\Property(property: 'last', type: 'string', nullable: true, example: 'http://localhost:8000/api/v1/products?page=5'),
                new OA\Property(property: 'prev', type: 'string', nullable: true),
                new OA\Property(property: 'next', type: 'string', nullable: true, example: 'http://localhost:8000/api/v1/products?page=2'),
            ],
            type: 'object'
        ),
        new OA\Property(
            property: 'meta',
            required: ['current_page', 'last_page', 'per_page', 'total'],
            properties: [
                new OA\Property(property: 'current_page', type: 'integer', example: 1),
                new OA\Property(property: 'last_page', type: 'integer', example: 5),
                new OA\Property(property: 'per_page', type: 'integer', example: 20),
                new OA\Property(property: 'from', type: 'integer', nullable: true, example: 1),
                new OA\Property(property: 'to', type: 'integer', nullable: true, example: 20),
                new OA\Property(property: 'total', type: 'integer', example: 98),
            ],
            type: 'object'
        ),
    ]
)]
class Schemas {}
