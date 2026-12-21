<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Database\Factories\CategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'slug', 'position', 'translations'])]
class Category extends Model
{
    /** @use HasFactory<CategoryFactory> */
    use HasFactory, HasTranslations;

    protected function casts(): array
    {
        return ['translations' => 'array'];
    }

    public function series(): HasMany
    {
        return $this->hasMany(Series::class);
    }

    public function movies(): HasMany
    {
        return $this->hasMany(Movie::class);
    }
}
