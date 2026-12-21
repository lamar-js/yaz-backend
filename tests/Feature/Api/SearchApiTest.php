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

    public function test_finds_lessons_by_their_title_in_both_languages(): void
    {
        $series = Series::factory()->create(['title' => 'السيرة النبوية']);
        $between = Episode::factory()->for($series)->create(['episode_number' => 15, 'title' => 'أحداث ما بين بدر وأحد']);
        $badr = Episode::factory()->for($series)->create(['episode_number' => 14, 'title' => 'غزوة بدر', 'translations' => ['en' => ['title' => 'The Battle of Badr']]]);
        Episode::factory()->for($series)->create(['episode_number' => 16, 'title' => 'غزوة أحد']);
        Episode::factory()->for($series)->upcoming()->create(['episode_number' => 17, 'title' => 'بدر الثانية']);

        $this->getJson('/api/search?q='.urlencode('بدر'))
            ->assertOk()
            ->assertJsonCount(2, 'data.episodes')
            ->assertJsonPath('data.episodes.0.id', $badr->id)
            ->assertJsonPath('data.episodes.0.series.id', $series->id)
            ->assertJsonPath('data.episodes.1.id', $between->id);

        $this->getJson('/api/search?q=badr', ['Accept-Language' => 'en'])
            ->assertOk()
            ->assertJsonCount(1, 'data.episodes')
            ->assertJsonPath('data.episodes.0.title', 'The Battle of Badr');
    }

    public function test_no_results_returns_empty_lists(): void
    {
        Series::factory()->create(['title' => 'ليل إسطنبول']);

        $this->getJson('/api/search?q=zzzz')
            ->assertOk()
            ->assertExactJson(['data' => ['series' => [], 'movies' => [], 'promos' => [], 'episodes' => []]]);
    }

    public function test_query_must_be_at_least_two_characters(): void
    {
        $this->getJson('/api/search?q=a')->assertUnprocessable()->assertJsonValidationErrors('q');
        $this->getJson('/api/search')->assertUnprocessable()->assertJsonValidationErrors('q');
    }
}
