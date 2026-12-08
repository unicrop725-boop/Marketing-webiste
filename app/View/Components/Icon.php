<?php

namespace App\View\Components;

use Illuminate\Support\Facades\Cache;
use Illuminate\View\Component;

/**
 * <x-icon name="mail" /> — inlines a Tabler Icons SVG (MIT, resources/svg/tabler/).
 * Inherits colour from the text (currentColor) and size from CSS (default 1em); decorative unless a label is given.
 */
class Icon extends Component
{
    private static array $cache = [];

    public function __construct(public string $name, public ?string $label = null, public ?float $stroke = null)
    {
    }

    public function render()
    {
        return function (array $data) {
            $inner = self::inner($this->name);
            if ($inner === null) {
                return '';
            }

            $class = trim('ic-svg ' . ($data['attributes']['class'] ?? ''));
            $a11y = $this->label ? 'role="img" aria-label="' . e($this->label) . '"' : 'aria-hidden="true" focusable="false"';
            $stroke = $this->stroke ?? 2;

            return '<svg xmlns="http://www.w3.org/2000/svg" class="' . e($class) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" '
                . 'stroke-width="' . $stroke . '" stroke-linecap="round" stroke-linejoin="round" ' . $a11y . '>' . $inner . '</svg>';
        };
    }

    private static function inner(string $name): ?string
    {
        if (! preg_match('/^[a-z0-9-]+$/', $name)) {
            return null; // never build a path from anything but a plain icon name
        }

        return self::$cache[$name] ??= (function () use ($name) {
            $file = resource_path("svg/tabler/{$name}.svg");
            if (! is_file($file)) {
                return null;
            }
            $svg = file_get_contents($file);
            $svg = preg_replace('#^.*?<svg[^>]*>#s', '', $svg);          // drop the opening tag
            $svg = preg_replace('#</svg>\s*$#', '', $svg);               // and the closing one
            $svg = preg_replace('#<path[^>]*stroke="none"[^>]*/>#', '', $svg); // Tabler's invisible bounding box

            return trim(preg_replace('/\s+/', ' ', $svg));
        })();
    }
}
