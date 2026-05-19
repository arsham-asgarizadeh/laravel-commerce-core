<?php

declare(strict_types=1);

namespace App\Domains\Inventory\Http\Controllers;

use App\Domains\Inventory\Http\Requests\CreateProductRequest;
use App\Domains\Inventory\Http\Resources\ProductResource;
use App\Domains\Inventory\Models\InventoryItem;
use App\Domains\Inventory\Models\Product;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\Response;

class ProductController extends Controller
{
    #[OA\Get(
        path: '/api/v1/products',
        operationId: 'productIndex',
        summary: 'List active products',
        description: 'Returns a paginated list of all active products ordered alphabetically by name. Each product includes its current inventory levels (`quantity_available` and `quantity_reserved`).',
        security: [['sanctum' => []]],
        tags: ['Products'],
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
                description: 'Paginated product list with inventory.',
                content: new OA\JsonContent(ref: '#/components/schemas/PaginatedProducts')
            ),
            new OA\Response(
                response: 401,
                description: 'Token missing or expired.',
                content: new OA\JsonContent(ref: '#/components/schemas/UnauthenticatedError')
            ),
        ]
    )]
    public function index(): AnonymousResourceCollection
    {
        $products = Product::query()
            ->where('is_active', true)
            ->with('inventory')
            ->orderBy('name')
            ->paginate(20);

        return ProductResource::collection($products);
    }

    #[OA\Get(
        path: '/api/v1/products/{product}',
        operationId: 'productShow',
        summary: 'Get a single product',
        description: 'Returns the product with its inventory record. Route model binding resolves the product by primary key.',
        security: [['sanctum' => []]],
        tags: ['Products'],
        parameters: [
            new OA\Parameter(
                name: 'product',
                in: 'path',
                required: true,
                description: 'The product ID.',
                schema: new OA\Schema(type: 'integer'),
                example: 7
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Product detail with inventory.',
                content: new OA\JsonContent(ref: '#/components/schemas/Product')
            ),
            new OA\Response(
                response: 401,
                description: 'Token missing or expired.',
                content: new OA\JsonContent(ref: '#/components/schemas/UnauthenticatedError')
            ),
            new OA\Response(
                response: 404,
                description: 'Product not found.',
                content: new OA\JsonContent(ref: '#/components/schemas/NotFoundError')
            ),
        ]
    )]
    #[OA\Post(
        path: '/api/v1/products',
        operationId: 'productStore',
        summary: 'Create a new product',
        description: 'Creates a product and its initial inventory record in a single transaction. The `sku` must be unique across all products.',
        security: [['sanctum' => []]],
        tags: ['Products'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['sku', 'name', 'price', 'quantity_available'],
                properties: [
                    new OA\Property(
                        property: 'sku',
                        type: 'string',
                        maxLength: 100,
                        description: 'Unique stock-keeping unit code.',
                        example: 'SKU-AB1234'
                    ),
                    new OA\Property(
                        property: 'name',
                        type: 'string',
                        maxLength: 255,
                        example: 'Wireless Headphones Pro'
                    ),
                    new OA\Property(
                        property: 'description',
                        type: 'string',
                        maxLength: 2000,
                        nullable: true,
                        example: 'Over-ear, 40 h battery life.'
                    ),
                    new OA\Property(
                        property: 'price',
                        type: 'number',
                        format: 'float',
                        minimum: 0.01,
                        example: 49.99
                    ),
                    new OA\Property(
                        property: 'is_active',
                        type: 'boolean',
                        default: true,
                        example: true
                    ),
                    new OA\Property(
                        property: 'quantity_available',
                        type: 'integer',
                        minimum: 0,
                        description: 'Initial stock level.',
                        example: 100
                    ),
                ],
                example: [
                    'sku' => 'SKU-AB1234',
                    'name' => 'Wireless Headphones Pro',
                    'description' => 'Over-ear, 40 h battery life.',
                    'price' => 49.99,
                    'is_active' => true,
                    'quantity_available' => 100,
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: 'Product created with inventory.',
                content: new OA\JsonContent(ref: '#/components/schemas/Product')
            ),
            new OA\Response(
                response: 401,
                description: 'Token missing or expired.',
                content: new OA\JsonContent(ref: '#/components/schemas/UnauthenticatedError')
            ),
            new OA\Response(
                response: 422,
                description: 'Validation failed — e.g. duplicate SKU or missing required field.',
                content: new OA\JsonContent(ref: '#/components/schemas/ValidationError')
            ),
        ]
    )]
    public function store(CreateProductRequest $request): JsonResponse
    {
        $product = DB::transaction(function () use ($request): Product {
            $product = Product::create([
                'sku' => $request->validated('sku'),
                'name' => $request->validated('name'),
                'description' => $request->validated('description'),
                'price' => $request->validated('price'),
                'is_active' => $request->validated('is_active', true),
            ]);

            InventoryItem::create([
                'product_id' => $product->id,
                'quantity_available' => $request->validated('quantity_available'),
                'quantity_reserved' => 0,
            ]);

            return $product->load('inventory');
        });

        return response()->json(new ProductResource($product), Response::HTTP_CREATED);
    }

    public function show(Product $product): ProductResource
    {
        $product->load('inventory');

        return new ProductResource($product);
    }
}
