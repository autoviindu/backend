<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\JsonResponse;

class ApiException extends Exception
{
    protected int $statusCode;
    protected array $errors;
    protected array $meta;

    public function __construct(
        string $message = 'An error occurred',
        int $statusCode = 500,
        array $errors = [],
        array $meta = [],
        ?\Throwable $previous = null
    ) {
        parent::__construct($message, 0, $previous);
        $this->statusCode = $statusCode;
        $this->errors = $errors;
        $this->meta = $meta;
    }

    /**
     * Create a validation error response
     */
    public static function validationError(array $errors, string $message = 'Validation failed'): self
    {
        return new self($message, 422, $errors);
    }

    /**
     * Create a not found error response
     */
    public static function notFound(string $resource = 'Resource'): self
    {
        return new self("{$resource} not found", 404);
    }

    /**
     * Create an unauthorized error response
     */
    public static function unauthorized(string $message = 'Unauthorized'): self
    {
        return new self($message, 401);
    }

    /**
     * Create a forbidden error response
     */
    public static function forbidden(string $message = 'Forbidden'): self
    {
        return new self($message, 403);
    }

    /**
     * Create a server error response
     */
    public static function serverError(string $message = 'Internal server error'): self
    {
        return new self($message, 500);
    }

    /**
     * Create a bad request error response
     */
    public static function badRequest(string $message = 'Bad request'): self
    {
        return new self($message, 400);
    }

    /**
     * Create a conflict error response
     */
    public static function conflict(string $message = 'Conflict'): self
    {
        return new self($message, 409);
    }

    /**
     * Create a rate limit error response
     */
    public static function rateLimitExceeded(string $message = 'Rate limit exceeded'): self
    {
        return new self($message, 429);
    }

    /**
     * Render the exception as an HTTP response
     */
    public function render(): JsonResponse
    {
        $response = [
            'success' => false,
            'message' => $this->getMessage(),
        ];

        if (!empty($this->errors)) {
            $response['errors'] = $this->errors;
        }

        if (!empty($this->meta)) {
            $response['meta'] = $this->meta;
        }

        // Add debug information in development
        if (config('app.debug') && $this->statusCode >= 500) {
            $response['debug'] = [
                'file' => $this->getFile(),
                'line' => $this->getLine(),
                'trace' => $this->getTraceAsString(),
            ];
        }

        return response()->json($response, $this->statusCode);
    }

    /**
     * Get the status code
     */
    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    /**
     * Get the errors
     */
    public function getErrors(): array
    {
        return $this->errors;
    }

    /**
     * Get the meta data
     */
    public function getMeta(): array
    {
        return $this->meta;
    }
}