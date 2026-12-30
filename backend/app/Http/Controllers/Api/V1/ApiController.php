<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;

/** Every reply looks the same: { data, message?, meta? } */
abstract class ApiController extends Controller
{
    protected function ok(mixed $data = null, ?string $message = null, int $status = 200): JsonResponse
    {
        return response()->json(array_filter(['message' => $message], fn ($v) => $v !== null) + ['data' => $data], $status);
    }

    /** @param class-string<JsonResource> $resource */
    protected function page(Paginator $page, string $resource): JsonResponse
    {
        return response()->json([
            'data' => $resource::collection($page->items()),
            'meta' => ['page' => $page->currentPage(), 'has_more' => $page->hasMorePages()],
        ]);
    }
}
