<?php

namespace Tests\Feature\Api;

use App\Models\Episode;
use App\Models\Movie;
use App\Models\Series;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContentDetailsApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_series_exposes_details_seasons_and_next_air_date(): void
    {
        $this->freezeTime();
        $series = Series::factory()->create([
            'backdrop' => 'https://img.test/backdrop.jpg',
            'year' => 2024,
            'rating' => 8.7,
            'age_rating' => '+13',
            'cast' => 'نيلاي أرسلان، كرم دمير',
            'director' => 'مراد قايا',
            'language' => 'التركية — مترجم للعربية',
            'tags' => ['أسرار', 'إسطنبول'],
            'is_featured' => true,
        ]);
        Episode::factory()->for($series)->released()->create(['season_number' => 1, 'episode_number' => 1]);
        Episode::factory()->for($series)->released()->create(['season_number' => 2, 'episode_number' => 1]);
        $next = Episode::factory()->for($series)->create(['season_number' => 2, 'episode_number' => 2, 'air_date' => now()->addDays(2)]);

        $this->getJson("/api/series/{$series->id}")
            ->assertOk()
            ->assertJsonPath('data.backdrop', 'https://img.test/backdrop.jpg')
            ->assertJsonPath('data.year', 2024)
            ->assertJsonPath('data.rating', 8.7)
            ->assertJsonPath('data.age_rating', '+13')
            ->assertJsonPath('data.cast', 'نيلاي أرسلان، كرم دمير')
            ->assertJsonPath('data.director', 'مراد قايا')
            ->assertJsonPath('data.language', 'التركية — مترجم للعربية')
            ->assertJsonPath('data.tags', ['أسرار', 'إسطنبول'])
            ->assertJsonPath('data.is_featured', true)
            ->assertJsonPath('data.seasons_count', 2)
            ->assertJsonPath('data.episodes_count', 3)
            ->assertJsonPath('data.next_air_date', $next->air_date->toIso8601String());
    }

    public function test_series_without_upcoming_episode_has_null_next_air_date(): void
    {
        $series = Series::factory()->create();
        Episode::factory()->for($series)->released()->create();

        $this->getJson('/api/series')
            ->assertJsonPath('data.0.next_air_date', null)
            ->assertJsonPath('data.0.seasons_count', 1);
    }

    public function test_same_episode_number_is_allowed_in_different_seasons_and_ordered_by_season(): void
    {
        $series = Series::factory()->create();
        Episode::factory()->for($series)->create(['season_number' => 2, 'episode_number' => 1, 'title' => 'S2E1']);
        Episode::factory()->for($series)->create(['season_number' => 1, 'episode_number' => 2, 'title' => 'S1E2']);
        Episode::factory()->for($series)->create(['season_number' => 1, 'episode_number' => 1, 'title' => 'S1E1']);

        $this->getJson("/api/series/{$series->id}")
            ->assertJsonPath('data.episodes.0.title', 'S1E1')
            ->assertJsonPath('data.episodes.1.title', 'S1E2')
            ->assertJsonPath('data.episodes.2.title', 'S2E1')
            ->assertJsonPath('data.episodes.2.season_number', 2);
    }

    public function test_episode_exposes_description_duration_and_thumbnail(): void
    {
        $series = Series::factory()->create();
        Episode::factory()->for($series)->create([
            'description' => 'تصل ليلى إلى إسطنبول.',
            'duration_minutes' => 52,
            'thumbnail' => 'https://img.test/ep.jpg',
        ]);

        $this->getJson("/api/series/{$series->id}")
            ->assertJsonPath('data.episodes.0.description', 'تصل ليلى إلى إسطنبول.')
            ->assertJsonPath('data.episodes.0.duration_minutes', 52)
            ->assertJsonPath('data.episodes.0.thumbnail', 'https://img.test/ep.jpg');
    }

    public function test_movie_exposes_details(): void
    {
        $movie = Movie::factory()->create([
            'backdrop' => 'https://img.test/m.jpg',
            'year' => 2023,
            'rating' => 7.9,
            'age_rating' => '+16',
            'duration_minutes' => 118,
            'cast' => 'أحمد',
            'director' => 'سلمى',
            'language' => 'التركية',
            'tags' => ['صيف'],
            'is_featured' => false,
        ]);

        $this->getJson("/api/movies/{$movie->id}")
            ->assertJsonPath('data.backdrop', 'https://img.test/m.jpg')
            ->assertJsonPath('data.year', 2023)
            ->assertJsonPath('data.rating', 7.9)
            ->assertJsonPath('data.age_rating', '+16')
            ->assertJsonPath('data.duration_minutes', 118)
            ->assertJsonPath('data.tags', ['صيف'])
            ->assertJsonPath('data.is_featured', false);
    }

    public function test_relative_media_paths_become_absolute_urls(): void
    {
        $series = Series::factory()->create(['poster' => 'media/a.jpg', 'backdrop' => '/media/b.jpg']);
        Episode::factory()->for($series)->create(['thumbnail' => 'media/c.jpg']);
        $movie = Movie::factory()->create(['poster' => 'media/d.jpg', 'backdrop' => null]);

        $this->getJson("/api/series/{$series->id}")
            ->assertJsonPath('data.poster', url('media/a.jpg'))
            ->assertJsonPath('data.backdrop', url('media/b.jpg'))
            ->assertJsonPath('data.episodes.0.thumbnail', url('media/c.jpg'));
        $this->getJson("/api/movies/{$movie->id}")
            ->assertJsonPath('data.poster', url('media/d.jpg'))
            ->assertJsonPath('data.backdrop', null);
    }

    public function test_movie_is_new_for_two_weeks(): void
    {
        $new = Movie::factory()->create();
        $old = Movie::factory()->create(['created_at' => now()->subDays(15)]);

        $this->getJson("/api/movies/{$new->id}")->assertJsonPath('data.is_new', true);
        $this->getJson("/api/movies/{$old->id}")->assertJsonPath('data.is_new', false);
    }
}
