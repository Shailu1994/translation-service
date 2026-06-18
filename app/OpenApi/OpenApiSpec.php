<?php

namespace App\OpenApi;

use OpenApi\Attributes as OA;

#[OA\Info(
    version: '1.0.0',
    title: 'Translation Management Service API',
    description: 'API for managing multi-locale translations with tag-based context filtering and JSON export for frontend applications.'
)]
#[OA\Server(url: 'http://localhost:8000', description: 'Primary API server')]
#[OA\SecurityScheme(
    securityScheme: 'bearerAuth',
    type: 'http',
    scheme: 'bearer',
    bearerFormat: 'JWT'
)]
class OpenApiSpec {}
