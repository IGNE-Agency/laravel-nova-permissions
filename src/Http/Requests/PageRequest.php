<?php

declare(strict_types=1);

namespace Igne\NovaPermissions\Http\Requests;

/**
 * A request for one page of users, matched against an optional search.
 */
class PageRequest extends ToolRequest
{
    private const int DEFAULT_PAGE_SIZE = 25;

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:255'],
            'pageNumber' => ['nullable', 'integer', 'min:1'],
            'pageSize' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function search(): ?string
    {
        $search = $this->validated('search');

        return \is_string($search) ? $search : null;
    }

    public function pageNumber(): int
    {
        return $this->integer('pageNumber', 1);
    }

    public function pageSize(): int
    {
        return $this->integer('pageSize', self::DEFAULT_PAGE_SIZE);
    }
}
