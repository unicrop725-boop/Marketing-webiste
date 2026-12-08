<?php

namespace Tests\Unit;

use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class IconComponentTest extends TestCase
{
    public function test_renders_an_inline_decorative_svg(): void
    {
        $html = Blade::render('<x-icon name="mail" class="big" />');

        $this->assertStringContainsString('<svg', $html);
        $this->assertStringContainsString('class="ic-svg big"', $html);
        $this->assertStringContainsString('aria-hidden="true"', $html);
        $this->assertStringNotContainsString('M0 0h24v24H0z', $html); // Tabler's invisible bounding box is stripped
    }

    public function test_a_label_makes_it_an_accessible_image(): void
    {
        $this->assertStringContainsString('role="img" aria-label="Email"', Blade::render('<x-icon name="mail" label="Email" />'));
    }

    public function test_unknown_or_unsafe_names_render_nothing(): void
    {
        $this->assertSame('', trim(Blade::render('<x-icon name="does-not-exist" />')));
        $this->assertSame('', trim(Blade::render('<x-icon name="../../../.env" />')));
    }
}
