<?php

namespace App\Support;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminTable
{
    private const PAGE_SIZES = [15, 25, 50, 100];

    /**
     * @param  array<int, string>  $searchable
     * @param  array<string, array{label: string, options: array<string, string>, column?: string}>  $filterOptions
     * @param  array<string, string>  $sortOptions  Database column => display label.
     * @return array{
     *     records: LengthAwarePaginator,
     *     filters: array<string, mixed>,
     *     filterOptions: array<string, array{label: string, options: array<string, string>, column?: string}>,
     *     sortOptions: array<string, string>
     * }
     */
    public function paginate(
        Request $request,
        Builder $query,
        array $searchable,
        array $filterOptions,
        array $sortOptions,
        string $defaultSort,
        string $defaultDirection = 'desc',
    ): array {
        $rules = [
            'q' => ['nullable', 'string', 'max:120'],
            'per_page' => ['nullable', 'integer', Rule::in(self::PAGE_SIZES)],
            'sort' => ['nullable', Rule::in(array_keys($sortOptions))],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
        ];

        foreach ($filterOptions as $field => $filter) {
            $rules[$field] = ['nullable', Rule::in(array_keys($filter['options']))];
        }

        $filters = $request->validate($rules);
        $filters['q'] = $filters['q'] ?? '';
        $filters['sort'] = $filters['sort'] ?? $defaultSort;
        $filters['direction'] = $filters['direction'] ?? $defaultDirection;
        $filters['per_page'] = (int) ($filters['per_page'] ?? 15);
        foreach (array_keys($filterOptions) as $field) {
            $filters[$field] = $filters[$field] ?? '';
        }
        $keyword = trim($filters['q'] ?? '');

        if ($keyword !== '') {
            $query->where(function (Builder $searchQuery) use ($searchable, $keyword): void {
                foreach ($searchable as $field) {
                    if (str_contains($field, '.')) {
                        $relation = substr($field, 0, strrpos($field, '.'));
                        $column = substr($field, strrpos($field, '.') + 1);
                        $searchQuery->orWhereHas(
                            $relation,
                            fn (Builder $relatedQuery) => $relatedQuery->where($column, 'like', '%'.$keyword.'%'),
                        );
                    } else {
                        $searchQuery->orWhere($field, 'like', '%'.$keyword.'%');
                    }
                }
            });
        }

        foreach ($filterOptions as $field => $filter) {
            if (isset($filters[$field]) && $filters[$field] !== '') {
                $query->where($filter['column'] ?? $field, $filters[$field]);
            }
        }

        $sort = $filters['sort'];
        $direction = $filters['direction'];
        $perPage = $filters['per_page'];

        return [
            'records' => $query
                ->orderBy($sort, $direction)
                ->paginate($perPage)
                ->withQueryString(),
            'filters' => $filters,
            'filterOptions' => $filterOptions,
            'sortOptions' => $sortOptions,
        ];
    }
}
