<?php

namespace Tests\Feature\Api;

use App\Models\Category;
use App\Models\Episode;
use App\Models\Movie;
use App\Models\Series;
use Database\Seeders\ContentSeeder;
use Database\Seeders\OfficialSeriesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * The site's English version asks with `Accept-Language: en`; Arabic stays the default.
 */
class EnglishContentTest extends TestCase
{
    use RefreshDatabase;

    private function drySummer(): Series
    {
        $drama = Category::factory()->create(['slug' => 'drama', 'name' => 'دراما', 'translations' => ['en' => ['name' => 'Drama']]]);

        return Series::factory()->for($drama)->create([
            'title' => 'صيف جاف',
            'description' => 'في أضنة سبعينيات القرن الماضي…',
            'language' => 'التركية — مترجم للعربية',
            'tags' => ['أضنة'],
            'director' => 'Yusuf Pirhasan، Mehmet Can Bindal',
            'translations' => ['en' => [
                'title' => 'Dry Summer',
                'description' => 'In 1970s Adana…',
                'language' => 'Turkish — Arabic subtitles',
                'tags' => ['Adana'],
                'director' => 'Yusuf Pirhasan, Mehmet Can Bindal',
            ]],
        ]);
    }

    public function test_series_come_in_english_when_asked(): void
    {
        $series = $this->drySummer();

        $this->getJson("/api/series/{$series->id}", ['Accept-Language' => 'en'])
            ->assertOk()
            ->assertJsonPath('data.title', 'Dry Summer')
            ->assertJsonPath('data.description', 'In 1970s Adana…')
            ->assertJsonPath('data.language', 'Turkish — Arabic subtitles')
            ->assertJsonPath('data.tags', ['Adana'])
            ->assertJsonPath('data.director', 'Yusuf Pirhasan, Mehmet Can Bindal')
            ->assertJsonPath('data.category.name', 'Drama')
            ->assertJsonPath('data.arabic_subtitles', true)
            ->assertHeader('Content-Language', 'en');

        $this->getJson("/api/series/{$series->id}")
            ->assertJsonPath('data.title', 'صيف جاف')
            ->assertJsonPath('data.category.name', 'دراما')
            ->assertJsonPath('data.arabic_subtitles', true)
            ->assertHeader('Content-Language', 'ar');
    }

    public function test_arabic_is_used_where_there_is_no_english(): void
    {
        $series = Series::factory()->create(['title' => 'مسلسل بلا ترجمة', 'language' => 'التركية — بدون ترجمة عربية']);

        $this->getJson("/api/series/{$series->id}", ['Accept-Language' => 'en-US,en;q=0.9'])
            ->assertJsonPath('data.title', 'مسلسل بلا ترجمة')
            ->assertJsonPath('data.arabic_subtitles', false);
    }

    public function test_promos_name_their_series_in_english(): void
    {
        $series = $this->drySummer();
        Episode::factory()->for($series)->create([
            'trailer_video_id' => 'QS80Wgcyosc', 'youtube_video_id' => null, 'air_date' => now()->addDay(),
            'description' => 'لا توجد ترجمة عربية لهذه الحلقة.', 'translations' => ['en' => ['description' => 'This episode has no Arabic subtitles.']],
        ]);

        $this->getJson('/api/promos', ['Accept-Language' => 'en'])
            ->assertJsonPath('data.0.series.title', 'Dry Summer')
            ->assertJsonPath('data.0.description', 'This episode has no Arabic subtitles.');
    }

    /** Saved cards (continue watching, my list) keep both titles, so switching language renames them. */
    public function test_titles_come_in_both_languages(): void
    {
        $series = $this->drySummer();
        Episode::factory()->for($series)->create(['trailer_video_id' => 'QS80Wgcyosc', 'youtube_video_id' => null, 'air_date' => now()->addDay()]);
        $untranslated = Movie::factory()->create(['title' => 'فيلم بلا ترجمة']);
        $both = ['ar' => 'صيف جاف', 'en' => 'Dry Summer'];

        $this->getJson("/api/series/{$series->id}")->assertJsonPath('data.titles', $both);
        $this->getJson("/api/series/{$series->id}", ['Accept-Language' => 'en'])->assertJsonPath('data.titles', $both);
        $this->getJson('/api/promos')->assertJsonPath('data.0.series.titles', $both);
        $this->getJson("/api/movies/{$untranslated->id}", ['Accept-Language' => 'en'])
            ->assertJsonPath('data.titles', ['ar' => 'فيلم بلا ترجمة', 'en' => 'فيلم بلا ترجمة']);
    }

    public function test_search_finds_english_titles(): void
    {
        $this->drySummer();

        $this->getJson('/api/search?q=dry', ['Accept-Language' => 'en'])
            ->assertOk()
            ->assertJsonPath('data.series.0.title', 'Dry Summer');
        $this->getJson('/api/search?q='.urlencode('جاف'))->assertJsonPath('data.series.0.title', 'صيف جاف');
    }

    public function test_messages_come_in_english_when_asked(): void
    {
        $this->postJson('/api/login', [], ['Accept-Language' => 'en'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.email.0', 'Enter your email address.')
            ->assertJsonPath('errors.password.0', 'Enter your password.');

        $this->postJson('/api/login', [])->assertJsonPath('errors.password.0', 'اكتب كلمة المرور.');
    }

    public function test_every_arabic_message_has_an_english_translation(): void
    {
        $english = json_decode(file_get_contents(lang_path('en.json')), true, flags: JSON_THROW_ON_ERROR);
        $code = collect([app_path(), database_path('seeders')])
            ->flatMap(fn (string $path) => File::allFiles($path))
            ->map(fn ($file) => $file->getContents())->join("\n");

        preg_match_all("/__\\('([^']+)'/u", $code, $matches);
        $this->assertNotEmpty($matches[1]);
        foreach (array_unique($matches[1]) as $message) {
            $this->assertArrayHasKey($message, $english, "No English for: {$message}");
        }
    }

    public function test_seeded_titles_and_genres_have_english(): void
    {
        $this->seed([ContentSeeder::class, OfficialSeriesSeeder::class]);

        $this->assertSame('Seerah', Category::where('slug', 'seerah')->value('translations')['en']['name']);

        $series = Series::where('title', 'السيرة النبوية')->firstOrFail();
        $this->assertSame("The Prophet's Seerah", $series->translations['en']['title']);
        $this->assertNotEmpty($series->translations['en']['description']);
        foreach ($series->episodes as $lesson) {
            $this->assertNotEmpty($lesson->translations['en']['title'] ?? null, "Lesson {$lesson->episode_number} has no English title");
        }
        foreach (Series::all() as $each) {
            $this->assertNotEmpty($each->translations['en']['title'] ?? null, "{$each->title} has no English title");
        }
    }
}
