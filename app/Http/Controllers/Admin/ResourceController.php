<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MenuItem;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ResourceController extends Controller
{
    private function cfg(string $res): array
    {
        $cfg = config("cms.resources.$res");
        abort_unless($cfg, 404);
        return $cfg;
    }

    public function index(string $res)
    {
        $cfg = $this->cfg($res);
        $query = $cfg['model']::query();

        foreach (explode(',', $cfg['order'] ?? 'id') as $col) {
            $col = trim($col);
            $col[0] === '-' ? $query->orderByDesc(ltrim($col, '-')) : $query->orderBy($col);
        }
        if ($q = request('q')) {
            $first = collect($cfg['columns'])->first(fn ($c) => ($c[2] ?? 'text') === 'text');
            if ($first) {
                $query->where($first[0], 'like', "%$q%");
            }
        }

        return view('admin.resource.index', [
            'res' => $res, 'cfg' => $cfg, 'rows' => $query->paginate(30)->withQueryString(),
        ]);
    }

    public function create(string $res)
    {
        $cfg = $this->cfg($res);
        return view('admin.resource.form', ['res' => $res, 'cfg' => $cfg, 'row' => new $cfg['model'], 'parents' => $this->parents()]);
    }

    public function store(Request $request, string $res)
    {
        $cfg = $this->cfg($res);
        $this->validateRequest($request, $cfg);
        $row = new $cfg['model'];
        $row->fill($this->collect($request, $cfg, $row))->save();

        return redirect()->route('admin.resource.index', $res)->with('ok', $cfg['singular'] . ' created.');
    }

    public function edit(string $res, int $id)
    {
        $cfg = $this->cfg($res);
        return view('admin.resource.form', ['res' => $res, 'cfg' => $cfg, 'row' => $cfg['model']::findOrFail($id), 'parents' => $this->parents()]);
    }

    public function update(Request $request, string $res, int $id)
    {
        $cfg = $this->cfg($res);
        $row = $cfg['model']::findOrFail($id);
        $this->validateRequest($request, $cfg);
        $row->fill($this->collect($request, $cfg, $row))->save();

        return redirect()->route('admin.resource.index', $res)->with('ok', $cfg['singular'] . ' updated.');
    }

    public function destroy(string $res, int $id)
    {
        $cfg = $this->cfg($res);
        $row = $cfg['model']::findOrFail($id);
        // e.g. an author who still has articles must not be deleted (their articles would silently go private)
        if (method_exists($row, 'deleteBlocker') && ($why = $row->deleteBlocker())) {
            return back()->withErrors(['delete' => $why]);
        }
        foreach ($cfg['fields'] as $name => $def) {
            if ($def[0] === 'image') {
                delete_image($row->{$name});
            }
        }
        $row->delete();

        return redirect()->route('admin.resource.index', $res)->with('ok', $cfg['singular'] . ' deleted.');
    }

    public function toggle(string $res, int $id)
    {
        $cfg = $this->cfg($res);
        $row = $cfg['model']::findOrFail($id);
        $row->is_active = ! $row->is_active;
        $row->save();

        return back();
    }

    /* ───────── helpers ───────── */

    private function parents()
    {
        return MenuItem::whereNull('parent_id')->whereIn('location', ['header'])->orderBy('sort')->get();
    }

    private function validateRequest(Request $request, array $cfg): void
    {
        $rules = [];
        foreach ($cfg['fields'] as $name => $def) {
            $opts = $def[2] ?? [];
            $r = [];
            $type = $def[0];
            if ($type === 'image') {
                $rules[$name] = 'nullable|file|mimes:jpg,jpeg,png,webp,gif,svg|max:8192';
                continue;
            }
            $r[] = ! empty($opts['required']) ? 'required' : 'nullable';
            $r[] = match ($type) {
                'number' => 'integer',
                'date' => 'date',
                'select' => 'in:' . implode(',', array_keys($opts['options'] ?? [])),
                'toggle' => 'boolean',
                'parent' => 'integer',
                default => 'string',
            };
            if (in_array($type, ['text', 'url'])) {
                $r[] = 'max:500';
            }
            $rules[$name] = implode('|', $r);
        }
        $request->validate($rules);
    }

    private function collect(Request $request, array $cfg, $row): array
    {
        $data = [];
        foreach ($cfg['fields'] as $name => $def) {
            $type = $def[0];
            $opts = $def[2] ?? [];

            switch ($type) {
                case 'image':
                    if ($request->hasFile($name)) {
                        delete_image($row->{$name} ?? null);
                        $data[$name] = upload_image($request->file($name));
                    } elseif ($request->input("remove.$name")) {
                        delete_image($row->{$name} ?? null);
                        $data[$name] = null;
                    }
                    break;
                case 'toggle':
                    $data[$name] = $request->boolean($name);
                    break;
                case 'number':
                    $data[$name] = (int) $request->input($name, $opts['default'] ?? 0);
                    break;
                case 'parent':
                    $pid = $request->input($name);
                    $data[$name] = $pid && (int) $pid !== (int) ($row->id ?? 0) ? (int) $pid : null;
                    break;
                case 'date':
                    $data[$name] = $request->input($name) ?: null;
                    break;
                default:
                    $data[$name] = $request->input($name) ?? '';
            }
        }

        if (array_key_exists('slug', $cfg['fields'])) {
            $base = $request->input('slug') ?: ($request->input('title') ?: $request->input('name'));
            $data['slug'] = $this->uniqueSlug($cfg['model'], Str::slug($base) ?: 'item', $row->id ?? null);
        }

        if (array_key_exists('published_at', $cfg['fields']) && empty($data['published_at'])) {
            $data['published_at'] = now()->toDateString();
        }

        return $data;
    }

    private function uniqueSlug(string $model, string $slug, ?int $ignore): string
    {
        $candidate = $slug;
        $i = 2;
        while ($model::where('slug', $candidate)->when($ignore, fn ($q) => $q->where('id', '!=', $ignore))->exists()) {
            $candidate = $slug . '-' . $i++;
        }
        return $candidate;
    }
}
