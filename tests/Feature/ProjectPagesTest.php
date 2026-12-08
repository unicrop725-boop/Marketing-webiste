<?php

namespace Tests\Feature;

use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectPagesTest extends TestCase
{
    use RefreshDatabase;

    private function project(string $title, int $sort, array $extra = []): Project
    {
        return Project::create($extra + [
            'title' => $title, 'slug' => str($title)->slug()->toString(), 'tags' => 'Brand Design, Product',
            'sort' => $sort, 'is_active' => true, 'summary' => "About {$title}", 'body' => '<h2>The brief</h2><p>Text</p>',
        ]);
    }

    public function test_detail_page_shows_facts_neighbours_and_one_h1(): void
    {
        $this->project('Alpha', 1);
        $this->project('Beta', 2, ['client' => 'Acme', 'year' => '2025', 'url' => 'https://example.test']);
        $this->project('Gamma', 3);

        $html = $this->get('/projects/beta')->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertStringContainsString('Acme', $html);
        $this->assertStringContainsString('2025', $html);
        $this->assertStringContainsString('rel="prev"', $html);
        $this->assertStringContainsString('rel="next"', $html);
        $this->assertStringContainsString('rel="noopener noreferrer"', $html);
    }

    public function test_first_project_has_no_previous_link_and_inactive_is_404(): void
    {
        $this->project('Alpha', 1);
        $this->project('Beta', 2);
        $this->project('Hidden', 3, ['is_active' => false]);

        $html = $this->get('/projects/alpha')->assertOk()->getContent();
        $this->assertStringNotContainsString('rel="prev"', $html);
        $this->assertStringContainsString('rel="next"', $html);
        $this->assertStringNotContainsString('Hidden', $html);

        $this->get('/projects/hidden')->assertNotFound();
    }

    public function test_listing_builds_filters_from_tags_and_handles_empty(): void
    {
        $this->get('/projects')->assertOk()->assertSee('New work is on the way');

        $this->project('Alpha', 1);
        $this->project('Beta', 2, ['tags' => 'Motion']);
        $this->get('/projects')->assertOk()
            ->assertSee('data-pj-filter="brand-design"', false)
            ->assertSee('data-pj-filter="motion"', false);
    }
}
