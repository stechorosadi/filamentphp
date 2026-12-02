<?php

namespace Tests\Feature;

use App\Models\Content;
use App\Models\ContentCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SearchTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createArticle(array $overrides = []): Content
    {
        return Content::create(array_merge([
            'user_id' => User::factory()->create()->id,
            'slug' => 'article-'.fake()->unique()->slug(),
            'title' => ['id' => 'Judul Indonesia', 'en' => ''],
            'excerpt' => ['id' => 'Ringkasan Indonesia', 'en' => ''],
            'content' => ['id' => 'Isi konten', 'en' => ''],
            'header_image' => 'images/header.jpg',
            'published' => true,
            'archived' => false,
            'article_date' => now(),
        ], $overrides));
    }

    public function test_finds_article_by_category_name_while_viewing_english(): void
    {
        $category = ContentCategory::factory()->create([
            'name' => ['id' => 'Finance', 'en' => ''],
            'slug' => 'finance',
        ]);
        $article = $this->createArticle([
            'title' => ['id' => 'Bitcoin 2026', 'en' => ''],
            'content_category_id' => $category->id,
        ]);

        $response = $this->get('/en/search?q=Finance');

        $response->assertOk()
            ->assertViewHas('results', fn ($results) => $results->contains($article));
    }

    public function test_finds_article_by_indonesian_title_while_viewing_english(): void
    {
        $article = $this->createArticle([
            'title' => ['id' => 'Bersepeda Sehat', 'en' => ''],
        ]);

        $response = $this->get('/en/search?q=Bersepeda');

        $response->assertOk()
            ->assertViewHas('results', fn ($results) => $results->contains($article));
    }

    public function test_search_is_case_insensitive(): void
    {
        $article = $this->createArticle([
            'title' => ['id' => 'Bersepeda Sehat', 'en' => ''],
        ]);

        $response = $this->get('/en/search?q=bersepeda');

        $response->assertOk()
            ->assertViewHas('results', fn ($results) => $results->contains($article));
    }

    public function test_title_match_ranks_above_newer_category_only_match(): void
    {
        $category = ContentCategory::factory()->create([
            'name' => ['id' => 'Sport', 'en' => ''],
            'slug' => 'sport',
        ]);

        // Newer article, matches only via its category name.
        $categoryMatch = $this->createArticle([
            'title' => ['id' => 'Berita Terkini', 'en' => ''],
            'content_category_id' => $category->id,
            'article_date' => now(),
        ]);

        // Older article, matches via its title.
        $titleMatch = $this->createArticle([
            'title' => ['id' => 'Dunia Sport Hari Ini', 'en' => ''],
            'article_date' => now()->subYear(),
        ]);

        $response = $this->get('/en/search?q=Sport');

        $response->assertOk()
            ->assertViewHas('results', function ($results) use ($titleMatch, $categoryMatch) {
                $ids = $results->pluck('id')->all();

                return $ids === [$titleMatch->id, $categoryMatch->id];
            });
    }

    public function test_returns_no_results_for_unmatched_term(): void
    {
        $this->createArticle(['title' => ['id' => 'Bersepeda Sehat', 'en' => '']]);

        $response = $this->get('/en/search?q=NonexistentKeyword');

        $response->assertOk()
            ->assertViewHas('results', fn ($results) => $results->isEmpty());
    }
}
