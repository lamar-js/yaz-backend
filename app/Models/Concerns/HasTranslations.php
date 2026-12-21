<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/**
 * Arabic lives in the model's own columns; other languages in `translations` ({"en": {"title": "…"}}).
 * The request's language comes from UseRequestLanguage.
 */
trait HasTranslations
{
    /** The attribute in the request's language, or the Arabic when there is no translation. */
    public function translated(string $attribute): mixed
    {
        $locale = app()->getLocale();
        $value = $locale === 'ar' ? null : ($this->translations[$locale][$attribute] ?? null);

        return in_array($value, [null, '', []], true) ? $this->getAttribute($attribute) : $value;
    }

    /**
     * The title in every site language, so a card saved in one language can be shown in the other.
     *
     * @return array{ar: string, en: string}
     */
    public function titles(): array
    {
        return ['ar' => $this->title, 'en' => ($this->translations['en']['title'] ?? null) ?: $this->title];
    }

    /** The title matches in Arabic or English (any letter case). */
    #[Scope]
    protected function titleLike(Builder $query, string $like): void
    {
        $query->where(fn (Builder $query) => $query
            ->where($query->qualifyColumn('title'), 'like', $like)
            ->orWhereRaw('lower(json_extract('.$query->getGrammar()->wrap($query->qualifyColumn('translations')).', ?)) like ?', ['$.en.title', mb_strtolower($like)]));
    }
}
