<?php

namespace Tests\Feature\Api;

use App\Models\Episode;
use App\Models\Movie;
use App\Models\Series;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SearchApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_finds_series_movies_and_promos_by_title(): void
    {
        $series = Series::factory()->create(['title' => 'ليل إسطنبول']);
        Series::factory()->create(['title' => 'بيت العائلة']);
        $movie = Movie::factory()->create(['title' => 'صباح في إسطنبول']);
        $promo = Episode::factory()->for($series)->create(['air_date' => now()->subDay()]);

        $this->getJson('/api/search?q='.urlencode('إسطنبول'))
            ->assertOk()
            ->assertJsonCount(1, 'data.series')
            ->assertJsonPath('data.series.0.id', $series->id)
            ->assertJsonPath('data.movies.0.id', $movie->id)
            ->assertJsonPath('data.promos.0.id', $promo->id)
            ->assertJsonCount(1, 'data.promos');
    }

    public function test_no_results_returns_empty_lists(): void
    {
        Series::factory()->create(['title' => 'ليل إسطنبول']);

        $this->getJson('/api/search?q=zzzz')
            ->assertOk()
            ->assertExactJson(['data' => ['series' => [], 'movies' => [], 'promos' => []]]);
    }

    public function test_query_must_be_at_least_two_characters(): void
    {
        $this->getJson('/api/search?q=a')->assertUnprocessable()->assertJsonValidationErrors('q');
        $this->getJson('/api/search')->assertUnprocessable()->assertJsonValidationErrors('q');
    }
}
