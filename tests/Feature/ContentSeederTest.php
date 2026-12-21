<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Episode;
use App\Models\ListItem;
use App\Models\Movie;
use App\Models\Play;
use App\Models\Series;
use App\Models\User;
use App\Models\WatchProgress;
use Database\Seeders\ContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContentSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeds_only_the_genre_categories(): void
    {
        $this->seed(ContentSeeder::class);

        $this->assertSame(
            ['drama', 'romance', 'history', 'family-drama', 'thriller-crime', 'comedy', 'action'],
            Category::orderBy('position')->pluck('slug')->all(),
        );
        $this->assertSame([0, 0], [Series::count(), Movie::count()], 'Content comes only from real sources.');
    }

    public function test_running_twice_does_not_duplicate(): void
    {
        $this->seed(ContentSeeder::class);
        $this->seed(ContentSeeder::class);

        $this->assertSame(7, Category::count());
    }

    public function test_removes_demo_movies_and_everything_that_points_at_them(): void
    {
        $user = User::factory()->create();
        $category = Category::create(['name' => 'كوميديا', 'slug' => 'comedy']);
        $movie = Movie::create(['category_id' => $category->id, 'title' => 'صيف في بودروم', 'youtube_video_id' => 'demo-m-bodrum-summer']);
        Play::factory()->for($movie, 'playable')->create();
        ListItem::forceCreate(['user_id' => $user->id, 'listable_type' => 'movie', 'listable_id' => $movie->id]);
        WatchProgress::forceCreate(['user_id' => $user->id, 'watchable_type' => 'movie', 'watchable_id' => $movie->id, 'position_seconds' => 30, 'duration_seconds' => 600]);
        // Same title, but a real video: never removed.
        $real = Movie::create(['category_id' => $category->id, 'title' => 'الطريق الساحلي', 'youtube_video_id' => 'dQw4w9WgXcQ']);

        $this->seed(ContentSeeder::class);

        $this->assertNull($movie->fresh());
        $this->assertSame([0, 0, 0], [Play::count(), ListItem::count(), WatchProgress::count()]);
        $this->assertNotNull($real->fresh(), 'A movie with a real video must never be removed.');
    }

    public function test_removes_the_demo_series_and_everything_that_points_at_them(): void
    {
        $user = User::factory()->create();
        $category = Category::create(['name' => 'رومانسي', 'slug' => 'romance']);
        $demo = Series::create(['category_id' => $category->id, 'title' => 'قصر على البوسفور', 'status' => 'ongoing']);
        $episode = Episode::create(['series_id' => $demo->id, 'title' => 'العودة إلى القصر', 'episode_number' => 1, 'youtube_video_id' => 'demo-bosphorus-palace-s1e01', 'trailer_video_id' => 'demo-bosphorus-palace-s1p01']);
        Play::factory()->for($episode, 'playable')->create();
        ListItem::forceCreate(['user_id' => $user->id, 'listable_type' => 'series', 'listable_id' => $demo->id]);
        WatchProgress::forceCreate(['user_id' => $user->id, 'watchable_type' => 'episode', 'watchable_id' => $episode->id, 'position_seconds' => 60, 'duration_seconds' => 2700]);
        // Same title, but it now plays a real video: never removed.
        $real = Series::create(['category_id' => $category->id, 'title' => 'ليل إسطنبول', 'status' => 'ongoing']);
        Episode::create(['series_id' => $real->id, 'title' => 'الحلقة 1', 'episode_number' => 1, 'youtube_video_id' => 'dQw4w9WgXcQ']);

        $this->seed(ContentSeeder::class);

        $this->assertNull($demo->fresh());
        $this->assertSame(0, Episode::where('series_id', $demo->id)->count());
        $this->assertSame(0, Play::count());
        $this->assertSame(0, ListItem::count());
        $this->assertSame(0, WatchProgress::count());
        $this->assertNotNull($real->fresh(), 'A series with a real video must never be removed.');
    }
}
