<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use OpenApi\Attributes as OA;

#[OA\Info(
    version: '1.0.0',
    title: 'Commerce Core API',
    description: <<<'MD'
        ## Overview
        REST API for the Commerce Core processing backend.

        All responses are JSON. Authenticated endpoints require a **Bearer token**
        obtained via `POST /api/v1/auth/login` or `POST /api/v1/auth/register`.

        ### Authentication flow
        1. Register or log in to receive a token.
        2. Click **Authorize** (top right) and enter the token.
        3. All protected endpoints will be called with `Authorization: Bearer <token>`.

        ### Error format
        ```json
        { "message": "Human-readable description" }
        ```
        Validation errors include a `errors` object with field-level messages.
        MD,
    contact: new OA\Contact(name: 'Commerce Core', email: 'api@commerce-core.dev'),
)]
#[OA\Server(url: 'http://laravel-commerce-core.test', description: 'Local — Herd')]
#[OA\Server(url: 'http://localhost:8000', description: 'Local — artisan serve')]
#[OA\Server(url: 'http://localhost:8080', description: 'Local — Docker (Nginx)')]
#[OA\SecurityScheme(
    securityScheme: 'sanctum',
    type: 'http',
    scheme: 'bearer',
    bearerFormat: 'Token',
    description: 'Sanctum personal access token. Obtain via POST /api/v1/auth/login.',
)]
#[OA\Tag(
    name: 'Auth',
    description: 'Registration, login and token revocation. **No authentication required** for register and login.',
)]
#[OA\Tag(
    name: 'Orders',
    description: 'Create and inspect orders. Each order triggers an asynchronous pipeline: inventory reservation → payment processing → ERP sync → webhook notification.',
)]
#[OA\Tag(
    name: 'Products',
    description: 'Browse the active product catalogue. Each product includes real-time inventory availability.',
)]
class OpenApiSpec {}
