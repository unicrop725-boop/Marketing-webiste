<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Message;

class DashboardController extends Controller
{
    public function index()
    {
        $counts = [];
        foreach (config('cms.resources') as $key => $cfg) {
            $counts[$key] = ['label' => $cfg['label'], 'count' => $cfg['model']::count()];
        }

        return view('admin.dashboard', [
            'counts' => $counts,
            'messages' => Message::latest()->limit(6)->get(),
            'unread' => Message::where('is_read', false)->count(),
        ]);
    }
}
