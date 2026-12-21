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

    public function test_seeds_no_content_and_no_genres(): void
    {
        $this->seed(ContentSeeder::class);

        $this->assertSame([0, 0, 0], [Category::count(), Series::count(), Movie::count()], 'Content and its genre come only from real sources.');
    }

    public function test_removes_the_old_drama_genres_once_nothing_uses_them(): void
    {
        Category::create(['name' => 'دراما', 'slug' => 'drama']);
        $comedy = Category::create(['name' => 'كوميديا', 'slug' => 'comedy']);
        Movie::create(['category_id' => $comedy->id, 'title' => 'فيلم حقيقي', 'youtube_video_id' => 'dQw4w9WgXcQ']);
        Category::create(['name' => 'السيرة النبوية', 'slug' => 'seerah']);

        $this->seed(ContentSeeder::class);
        $this->seed(ContentSeeder::class);

        $this->assertSame(['comedy', 'seerah'], Category::orderBy('slug')->pluck('slug')->all());
    }

    public function test_retires_the_turkish_series_and_everything_that_points_at_them(): void
    {
        $user = User::factory()->create();
        $history = Category::create(['name' => 'تاريخي', 'slug' => 'history']);
        $drama = Category::create(['name' => 'دراما', 'slug' => 'drama']);
        $yunus = Series::create(['category_id' => $history->id, 'title' => 'يونس أمره: رحلة الصوفي', 'status' => 'completed']);
        $episode = Episode::create(['series_id' => $yunus->id, 'episode_number' => 1, 'youtube_video_id' => 'fymabz10H6Y']);
        $summer = Series::create(['category_id' => $drama->id, 'title' => 'صيف جاف', 'status' => 'ongoing']);
        $promo = Episode::create(['series_id' => $summer->id, 'episode_number' => 1, 'trailer_video_id' => 'QZrnKu_ddd8']);
        Play::factory()->for($episode, 'playable')->create();
        Play::factory()->for($promo, 'playable')->create();
        ListItem::forceCreate(['user_id' => $user->id, 'listable_type' => 'series', 'listable_id' => $yunus->id]);
        ListItem::forceCreate(['user_id' => $user->id, 'listable_type' => 'series', 'listable_id' => $summer->id]);
        WatchProgress::forceCreate(['user_id' => $user->id, 'watchable_type' => 'episode', 'watchable_id' => $episode->id, 'position_seconds' => 60, 'duration_seconds' => 2700]);
        $seerah = Series::create(['category_id' => Category::create(['name' => 'السيرة النبوية', 'slug' => 'seerah'])->id, 'title' => 'السيرة النبوية', 'status' => 'completed']);
        $lesson = Episode::create(['series_id' => $seerah->id, 'episode_number' => 1, 'youtube_video_id' => 'LI99lWP1zac']);
        ListItem::forceCreate(['user_id' => $user->id, 'listable_type' => 'series', 'listable_id' => $seerah->id]);

        $this->seed(ContentSeeder::class);

        $this->assertSame([null, null], [$yunus->fresh(), $summer->fresh()]);
        $this->assertSame([$lesson->id], Episode::pluck('id')->all());
        $this->assertSame([0, 0], [Play::count(), WatchProgress::count()]);
        $this->assertSame([$seerah->id], ListItem::pluck('listable_id')->all());
        $this->assertSame(['seerah'], Category::pluck('slug')->all(), 'Their genres go with them.');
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
