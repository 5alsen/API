<?php

namespace App\Shared\Http;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Resources\Json\ResourceCollection;
use Illuminate\Pagination\LengthAwarePaginator;
use InvalidArgumentException;

trait ApiResponse
{
    public function success(mixed $data, string $message = 'OK', int $status = 200): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $this->normalizeData($data),
            'meta' => null,
            'errors' => null,
        ], $status);
    }

    public function created(mixed $data, string $message = 'Created'): JsonResponse
    {
        return $this->success($data, $message, 201);
    }

    public function paginated(ResourceCollection $collection, string $message = 'OK'): JsonResponse
    {
        $paginator = $collection->resource;

        if (! $paginator instanceof LengthAwarePaginator) {
            throw new InvalidArgumentException('Paginated responses require a length-aware paginator.');
        }

        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $collection->resolve(request()),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
                'from' => $paginator->firstItem(),
                'to' => $paginator->lastItem(),
            ],
            'errors' => null,
        ]);
    }

    public function noContent(string $message = 'Deleted'): JsonResponse
    {
        return $this->success(null, $message);
    }

    /**
     * @param  array<string, mixed>|null  $errors
     */
    public function error(string $message, ErrorCode $code, int $status, ?array $errors = null, ?string $subCode = null): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $message,
            'data' => null,
            'meta' => null,
            'errors' => $errors,
            'code' => $code->value,
            'sub_code' => $subCode,
        ], $status);
    }

    private function normalizeData(mixed $data): mixed
    {
        if ($data instanceof JsonResource) {
            return $data->resolve(request());
        }

        if (! is_array($data)) {
            return $data;
        }

        foreach ($data as $key => $value) {
            $data[$key] = $this->normalizeData($value);
        }

        return $data;
    }
}
