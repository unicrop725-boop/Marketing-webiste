<?php

namespace Tests\Feature;

use App\Models\Message;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactFormTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $over = []): array
    {
        return $over + [
            'first_name' => 'Asha', 'last_name' => 'Rao', 'email' => 'asha@example.test',
            'message' => 'We would like a quote.', 'consent_data' => '1',
        ];
    }

    public function test_page_renders_the_new_form_with_both_checkboxes(): void
    {
        $this->get('/contact')->assertOk()
            ->assertSee('name="first_name"', false)->assertSee('name="last_name"', false)
            ->assertSee('name="marketing_opt_in"', false)->assertSee('name="consent_data"', false)
            ->assertSee('Quick Contact');
    }

    public function test_a_valid_submission_is_saved_with_consent(): void
    {
        $this->post('/contact', $this->payload(['marketing_opt_in' => '1']))->assertRedirect(route('contact'))->assertSessionHas('sent');

        $m = Message::firstOrFail();
        $this->assertSame('Asha Rao', $m->name);
        $this->assertTrue($m->marketing_opt_in);
        $this->assertNotNull($m->consent_at);
    }

    public function test_marketing_checkbox_is_optional_but_data_consent_is_required(): void
    {
        $this->post('/contact', $this->payload())->assertSessionHasNoErrors();
        $this->assertFalse(Message::first()->marketing_opt_in);

        $this->post('/contact', $this->payload(['consent_data' => null]))->assertSessionHasErrors('consent_data');
        $this->assertSame(1, Message::count());
    }

    public function test_required_fields_and_honeypot(): void
    {
        $this->post('/contact', $this->payload(['first_name' => '', 'email' => 'nope', 'message' => '']))
            ->assertSessionHasErrors(['first_name', 'email', 'message']);

        $this->post('/contact', $this->payload(['website' => 'http://spam.test']));
        $this->assertSame(0, Message::count());
    }

    public function test_placeholder_social_links_are_not_shown(): void
    {
        \App\Models\MenuItem::create(['label' => 'Telegram', 'url' => 'https://t.me/', 'location' => 'social', 'sort' => 0, 'is_active' => true]);
        \App\Models\MenuItem::create(['label' => 'LinkedIn', 'url' => 'https://www.linkedin.com/company/example', 'location' => 'social', 'sort' => 1, 'is_active' => true]);

        $html = $this->get('/contact')->assertOk()->getContent();
        $this->assertStringContainsString('aria-label="LinkedIn"', $html);
        $this->assertStringNotContainsString('aria-label="Telegram"', $html);
    }
}
