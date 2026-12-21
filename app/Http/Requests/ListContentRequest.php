<?php

namespace App\Http\Requests;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Shared query options for content lists (series, movies): ?category=<slug>&limit=<n>&sort=latest|trending.
 */
class ListContentRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'category' => ['nullable', 'string', 'max:255'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:50'],
            'sort' => ['nullable', 'in:latest,trending'],
        ];
    }

    /**
     * Filter by category slug, order (most played this week first when sorting by trending, then newest), and limit.
     */
    public function applyTo(Builder $query): Builder
    {
        return $query
            ->when($this->validated('category'), fn (Builder $q, string $slug) => $q->whereRelation('category', 'slug', $slug))
            ->when($this->validated('sort') === 'trending', fn (Builder $q) => $q->trending())
            ->latest()
            ->latest('id')
            ->when($this->validated('limit'), fn (Builder $q) => $q->limit($this->integer('limit')));
    }
}
