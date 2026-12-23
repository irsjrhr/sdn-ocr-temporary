<?php

namespace App\Services\Core;

use Illuminate\Http\JsonResponse;

class Response
{
    /**
     * Send a successful JSON response.
     *
     * @param string $message
     * @param array $data
     * @param int $status
     * @return JsonResponse
     */
    public function success(string $message, array $data = [], int $status = 200): JsonResponse
    {
        return response()->json(array_merge([
            'status' => 'accepted',
            'message' => $message,
        ], $data), $status);
    }

    /**
     * Send an error JSON response.
     *
     * @param string $message
     * @param int $status
     * @return JsonResponse
     */
    public function error(string $message, int $status = 400): JsonResponse
    {
        return response()->json([
            'status' => 'error',
            'error' => $message
        ], $status);
    }
}
