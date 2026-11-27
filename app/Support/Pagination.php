<?php

namespace App\Support;

use Illuminate\Pagination\LengthAwarePaginator;

class Pagination
{
    /**
     * Convert a Laravel paginator into a plain array for Inertia responses.
     *
     * @param  LengthAwarePaginator<int|string, mixed>  $paginator
     * @return array{data: array<int, mixed>, meta: array<string, int>}
     */
    public static function toArray(LengthAwarePaginator $paginator): array
    {
        return [
            'data' => collect($paginator->items())->values()->all(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ];
    }
}
