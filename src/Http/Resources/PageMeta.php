<?php

declare(strict_types=1);

namespace Igne\NovaPermissions\Http\Resources;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * The meta of a paginated response.
 */
final class PageMeta
{
    /**
     * @template TItem
     *
     * @param  LengthAwarePaginator<int, TItem>  $page
     * @return array{pageNumber: int, pageSize: int, lastPage: int, total: int}
     */
    public static function of(LengthAwarePaginator $page): array
    {
        return [
            'pageNumber' => $page->currentPage(),
            'pageSize' => $page->perPage(),
            'lastPage' => $page->lastPage(),
            'total' => $page->total(),
        ];
    }
}
