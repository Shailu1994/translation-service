<?php

namespace App\OpenApi;

use OpenApi\Attributes as OA;

#[OA\Tag(name: 'Auth', description: 'JWT authentication')]
#[OA\Tag(name: 'Translations', description: 'Translation CRUD and search')]
#[OA\Tag(name: 'Languages', description: 'Locale management')]
#[OA\Tag(name: 'Tags', description: 'Context tag management')]
#[OA\Tag(name: 'Export', description: 'Frontend JSON export')]
#[OA\Post(
    path: '/api/auth/register',
    tags: ['Auth'],
    summary: 'Register a new API user',
    requestBody: new OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            required: ['name', 'email', 'password', 'password_confirmation'],
            properties: [
                new OA\Property(property: 'name', type: 'string'),
                new OA\Property(property: 'email', type: 'string', format: 'email'),
                new OA\Property(property: 'password', type: 'string', format: 'password'),
                new OA\Property(property: 'password_confirmation', type: 'string', format: 'password'),
            ]
        )
    ),
    responses: [
        new OA\Response(response: 201, description: 'User registered'),
        new OA\Response(response: 422, description: 'Validation error'),
    ]
)]
#[OA\Post(
    path: '/api/auth/login',
    tags: ['Auth'],
    summary: 'Obtain JWT access token',
    requestBody: new OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            required: ['email', 'password'],
            properties: [
                new OA\Property(property: 'email', type: 'string', format: 'email'),
                new OA\Property(property: 'password', type: 'string', format: 'password'),
            ]
        )
    ),
    responses: [
        new OA\Response(response: 200, description: 'Authenticated'),
        new OA\Response(response: 401, description: 'Invalid credentials'),
    ]
)]
#[OA\Get(
    path: '/api/auth/me',
    tags: ['Auth'],
    summary: 'Get authenticated user profile',
    security: [['bearerAuth' => []]],
    responses: [new OA\Response(response: 200, description: 'User profile')]
)]
#[OA\Get(
    path: '/api/translations',
    tags: ['Translations'],
    summary: 'Search translations',
    security: [['bearerAuth' => []]],
    parameters: [
        new OA\Parameter(name: 'locale', in: 'query', schema: new OA\Schema(type: 'string')),
        new OA\Parameter(name: 'key', in: 'query', schema: new OA\Schema(type: 'string')),
        new OA\Parameter(name: 'content', in: 'query', schema: new OA\Schema(type: 'string')),
        new OA\Parameter(name: 'tags', in: 'query', description: 'Comma-separated tag slugs', schema: new OA\Schema(type: 'string')),
        new OA\Parameter(name: 'per_page', in: 'query', schema: new OA\Schema(type: 'integer', maximum: 100)),
    ],
    responses: [new OA\Response(response: 200, description: 'Paginated translation list')]
)]
#[OA\Post(
    path: '/api/translations',
    tags: ['Translations'],
    summary: 'Create or upsert a translation',
    security: [['bearerAuth' => []]],
    requestBody: new OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            required: ['key', 'locale', 'content'],
            properties: [
                new OA\Property(property: 'key', type: 'string'),
                new OA\Property(property: 'locale', type: 'string'),
                new OA\Property(property: 'content', type: 'string'),
                new OA\Property(property: 'description', type: 'string'),
                new OA\Property(property: 'tags', type: 'array', items: new OA\Items(type: 'string')),
            ]
        )
    ),
    responses: [new OA\Response(response: 201, description: 'Translation created')]
)]
#[OA\Get(
    path: '/api/translations/{id}',
    tags: ['Translations'],
    summary: 'View a translation',
    security: [['bearerAuth' => []]],
    parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
    responses: [
        new OA\Response(response: 200, description: 'Translation details'),
        new OA\Response(response: 404, description: 'Not found'),
    ]
)]
#[OA\Put(
    path: '/api/translations/{id}',
    tags: ['Translations'],
    summary: 'Update a translation',
    security: [['bearerAuth' => []]],
    parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
    responses: [
        new OA\Response(response: 200, description: 'Translation updated'),
        new OA\Response(response: 404, description: 'Not found'),
    ]
)]
#[OA\Delete(
    path: '/api/translations/{id}',
    tags: ['Translations'],
    summary: 'Delete a translation',
    security: [['bearerAuth' => []]],
    parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
    responses: [
        new OA\Response(response: 200, description: 'Translation deleted'),
        new OA\Response(response: 404, description: 'Not found'),
    ]
)]
#[OA\Get(
    path: '/api/languages',
    tags: ['Languages'],
    summary: 'List active languages',
    security: [['bearerAuth' => []]],
    responses: [new OA\Response(response: 200, description: 'Language list')]
)]
#[OA\Post(
    path: '/api/languages',
    tags: ['Languages'],
    summary: 'Add a new language',
    security: [['bearerAuth' => []]],
    responses: [new OA\Response(response: 201, description: 'Language created')]
)]
#[OA\Get(
    path: '/api/tags',
    tags: ['Tags'],
    summary: 'List context tags',
    security: [['bearerAuth' => []]],
    responses: [new OA\Response(response: 200, description: 'Tag list')]
)]
#[OA\Post(
    path: '/api/tags',
    tags: ['Tags'],
    summary: 'Add a new tag',
    security: [['bearerAuth' => []]],
    responses: [new OA\Response(response: 201, description: 'Tag created')]
)]
#[OA\Get(
    path: '/api/export/{locale}',
    tags: ['Export'],
    summary: 'Export translations as JSON for frontend apps',
    parameters: [
        new OA\Parameter(name: 'locale', in: 'path', required: true, schema: new OA\Schema(type: 'string', example: 'en')),
        new OA\Parameter(name: 'tags', in: 'query', description: 'Comma-separated tag slugs', schema: new OA\Schema(type: 'string')),
    ],
    responses: [
        new OA\Response(response: 200, description: 'Translation map keyed by translation key'),
        new OA\Response(response: 304, description: 'Not modified'),
        new OA\Response(response: 404, description: 'Locale not found'),
    ]
)]
class ApiPaths {}
