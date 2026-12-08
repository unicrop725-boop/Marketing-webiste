<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;

class ContentController extends Controller
{
    public function edit(string $group)
    {
        $cfg = config("cms.groups.$group");
        abort_unless($cfg, 404);

        $stored = Setting::pluck('value', 'key')->all();

        return view('admin.content', [
            'group' => $group,
            'cfg' => $cfg,
            'stored' => $stored,
        ]);
    }

    public function update(Request $request, string $group)
    {
        $cfg = config("cms.groups.$group");
        abort_unless($cfg, 404);

        $values = $request->input('f', []);
        $files = $request->file('f', []);
        $remove = $request->input('remove', []);

        foreach ($cfg['sections'] as $fields) {
            foreach ($fields as $key => $def) {
                $enc = str_replace('.', '__', $key);
                $type = $def[0];
                $row = Setting::firstOrNew(['key' => $key]);

                if ($type === 'image') {
                    $file = $files[$enc] ?? null;
                    $okFile = $file && $file->isValid()
                        && in_array(strtolower($file->getClientOriginalExtension()), ['jpg', 'jpeg', 'png', 'webp', 'gif', 'svg', 'ico'], true)
                        && $file->getSize() < 8 * 1024 * 1024;
                    if ($okFile) {
                        delete_image($row->value);
                        $row->value = upload_image($files[$enc]);
                    } elseif (! empty($remove[$enc])) {
                        delete_image($row->value);
                        $row->value = '';
                    } elseif (! $row->exists) {
                        continue; // nothing uploaded, nothing stored: keep default
                    }
                } elseif ($type === 'toggle') {
                    $row->value = ! empty($values[$enc]) && $values[$enc] !== '0' ? '1' : '0';
                } else {
                    if (! array_key_exists($enc, $values)) {
                        continue;
                    }
                    $row->value = (string) $values[$enc];
                }
                $row->save();
            }
        }

        return back()->with('ok', 'Saved. Changes are live on the website.');
    }
}
