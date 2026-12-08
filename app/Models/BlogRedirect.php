<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Old path => new path, created automatically when a slug changes. */
class BlogRedirect extends Model
{
    protected $guarded = [];

    public static function remember(string $old, string $new): void
    {
        if ($old === $new) {
            return;
        }
        // the new path is live again: never redirect away from it
        static::where('old_path', $new)->delete();
        // earlier hops that pointed at the old path now point straight at the new one
        static::where('new_path', $old)->update(['new_path' => $new]);
        static::updateOrCreate(['old_path' => $old], ['new_path' => $new]);
    }

    public static function target(string $path): ?string
    {
        return static::where('old_path', $path)->value('new_path');
    }
}
