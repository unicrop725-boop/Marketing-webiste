<?php

namespace Tests\Feature;

use App\Models\Faq;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HelpPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_lists_active_questions_in_order_and_sanitises_answers(): void
    {
        Faq::create(['question' => 'Second one?', 'answer' => '<p>B</p>', 'sort' => 2, 'is_active' => true]);
        Faq::create(['question' => 'First one?', 'answer' => '<p>A <a href="/contact">link</a></p><script>alert(1)</script>', 'sort' => 1, 'is_active' => true]);
        Faq::create(['question' => 'Hidden one?', 'answer' => '<p>X</p>', 'sort' => 3, 'is_active' => false]);

        $html = $this->get('/help')->assertOk()->getContent();

        $this->assertLessThan(strpos($html, 'Second one?'), strpos($html, 'First one?'));
        $this->assertStringNotContainsString('Hidden one?', $html);
        $this->assertStringNotContainsString('alert(1)', $html);
        $this->assertStringContainsString('<a href="/contact">link</a>', $html);
        $this->assertSame(1, substr_count($html, '<h1'));
    }

    public function test_search_box_only_appears_when_there_are_enough_questions(): void
    {
        foreach (range(1, 3) as $i) {
            Faq::create(['question' => "Q$i?", 'answer' => '<p>A</p>', 'sort' => $i, 'is_active' => true]);
        }
        $this->get('/help')->assertDontSee('data-faq-search', false);

        Faq::create(['question' => 'Q4?', 'answer' => '<p>A</p>', 'sort' => 4, 'is_active' => true]);
        $this->get('/help')->assertSee('data-faq-search', false);
    }

    public function test_empty_state_renders(): void
    {
        $this->get('/help')->assertOk()->assertSee('No questions yet');
    }
}
