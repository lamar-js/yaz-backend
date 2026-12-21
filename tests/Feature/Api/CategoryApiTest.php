<?php

namespace Tests\Feature\Api;

use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_lists_categories(): void
    {
        Category::factory()->create(['name' => 'دراما', 'slug' => 'drama']);

        $this->getJson('/api/categories')
            ->assertOk()
            ->assertExactJson(['data' => [['id' => 1, 'name' => 'دراما', 'slug' => 'drama']]]);
    }

    public function test_lists_categories_in_display_order(): void
    {
        Category::factory()->create(['name' => 'أكشن', 'slug' => 'action', 'position' => 2]);
        Category::factory()->create(['name' => 'دراما', 'slug' => 'drama', 'position' => 1]);

        $this->getJson('/api/categories')->assertJsonPath('data.*.slug', ['drama', 'action']);
    }
}
