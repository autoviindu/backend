<?php

namespace App\Traits;

use Illuminate\Http\JsonResponse;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

trait ApiResponse
{
    /**
     * Success response
     */
    protected function success(
        $data = null,
        string $message = 'Success',
        array $meta = [],
        int $statusCode = 200
    ): JsonResponse {
        $response = [
            'success' => true,
            'message' => $message,
        ];

        if ($data !== null) {
            $response['data'] = $this->transformData($data);
        }

        if (!empty($meta)) {
            $response['meta'] = $meta;
        }

        return response()->json($response, $statusCode);
    }

    /**
     * Error response
     */
    protected function error(
        string $message = 'An error occurred',
        array $errors = [],
        array $meta = [],
        int $statusCode = 400
    ): JsonResponse {
        $response = [
            'success' => false,
            'message' => $message,
        ];

        if (!empty($errors)) {
            $response['errors'] = $errors;
        }

        if (!empty($meta)) {
            $response['meta'] = $meta;
        }

        return response()->json($response, $statusCode);
    }

    /**
     * Paginated response
     */
    protected function paginated(
        LengthAwarePaginator $paginator,
        string $message = 'Data retrieved successfully'
    ): JsonResponse {
        return $this->success(
            $paginator->items(),
            $message,
            [
                'pagination' => [
                    'current_page' => $paginator->currentPage(),
                    'last_page' => $paginator->lastPage(),
                    'per_page' => $paginator->perPage(),
                    'total' => $paginator->total(),
                    'from' => $paginator->firstItem(),
                    'to' => $paginator->lastItem(),
                    'has_more' => $paginator->hasMorePages(),
                    'links' => [
                        'first' => $paginator->url(1),
                        'last' => $paginator->url($paginator->lastPage()),
                        'prev' => $paginator->previousPageUrl(),
                        'next' => $paginator->nextPageUrl(),
                    ],
                ],
            ]
        );
    }

    /**
     * Collection response
     */
    protected function collection(
        Collection $collection,
        string $message = 'Data retrieved successfully',
        array $meta = []
    ): JsonResponse {
        $defaultMeta = [
            'count' => $collection->count(),
        ];

        return $this->success(
            $collection,
            $message,
            array_merge($defaultMeta, $meta)
        );
    }

    /**
     * Single resource response
     */
    protected function resource(
        Model $model,
        string $message = 'Data retrieved successfully',
        array $meta = []
    ): JsonResponse {
        return $this->success($model, $message, $meta);
    }

    /**
     * Created response
     */
    protected function created(
        $data = null,
        string $message = 'Resource created successfully',
        array $meta = []
    ): JsonResponse {
        return $this->success($data, $message, $meta, 201);
    }

    /**
     * Updated response
     */
    protected function updated(
        $data = null,
        string $message = 'Resource updated successfully',
        array $meta = []
    ): JsonResponse {
        return $this->success($data, $message, $meta);
    }

    /**
     * Deleted response
     */
    protected function deleted(
        string $message = 'Resource deleted successfully',
        array $meta = []
    ): JsonResponse {
        return $this->success(null, $message, $meta);
    }

    /**
     * Not found response
     */
    protected function notFound(
        string $message = 'Resource not found',
        array $meta = []
    ): JsonResponse {
        return $this->error($message, [], $meta, 404);
    }

    /**
     * Validation error response
     */
    protected function validationError(
        array $errors,
        string $message = 'Validation failed',
        array $meta = []
    ): JsonResponse {
        return $this->error($message, $errors, $meta, 422);
    }

    /**
     * Unauthorized response
     */
    protected function unauthorized(
        string $message = 'Unauthorized',
        array $meta = []
    ): JsonResponse {
        return $this->error($message, [], $meta, 401);
    }

    /**
     * Forbidden response
     */
    protected function forbidden(
        string $message = 'Forbidden',
        array $meta = []
    ): JsonResponse {
        return $this->error($message, [], $meta, 403);
    }

    /**
     * Server error response
     */
    protected function serverError(
        string $message = 'Internal server error',
        array $meta = []
    ): JsonResponse {
        return $this->error($message, [], $meta, 500);
    }

    /**
     * No content response
     */
    protected function noContent(): JsonResponse
    {
        return response()->json(null, 204);
    }

    /**
     * Transform data for consistent output
     */
    protected function transformData($data)
    {
        if ($data instanceof Model) {
            return $this->transformModel($data);
        }

        if ($data instanceof Collection) {
            return $data->map(function ($item) {
                return $this->transformModel($item);
            });
        }

        if (is_array($data)) {
            return array_map(function ($item) {
                return $item instanceof Model ? $this->transformModel($item) : $item;
            }, $data);
        }

        return $data;
    }

    /**
     * Transform a single model
     */
    protected function transformModel(Model $model): array
    {
        $data = $model->toArray();

        // Add computed attributes if they exist
        if (method_exists($model, 'getComputedAttributes')) {
            $computed = $model->getComputedAttributes();
            $data = array_merge($data, $computed);
        }

        // Clean up timestamps if needed
        if (isset($data['created_at'])) {
            $data['created_at'] = $model->created_at?->toISOString();
        }

        if (isset($data['updated_at'])) {
            $data['updated_at'] = $model->updated_at?->toISOString();
        }

        return $data;
    }

    /**
     * Cache response for GET requests
     */
    protected function cached(
        callable $callback,
        string $key,
        int $ttl = 3600
    ): JsonResponse {
        $cacheKey = "api_response:{$key}";
        
        return cache()->remember($cacheKey, $ttl, function () use ($callback) {
            return $callback();
        });
    }
}