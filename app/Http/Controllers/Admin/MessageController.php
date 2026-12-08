<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Message;

class MessageController extends Controller
{
    public function index()
    {
        return view('admin.messages.index', ['rows' => Message::latest()->paginate(30)]);
    }

    public function show(Message $message)
    {
        $message->update(['is_read' => true]);
        return view('admin.messages.show', ['m' => $message]);
    }

    public function destroy(Message $message)
    {
        $message->delete();
        return redirect()->route('admin.messages.index')->with('ok', 'Message deleted.');
    }

    public function export()
    {
        $rows = Message::latest()->get();
        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Date', 'Name', 'Email', 'Phone', 'Subject', 'Message']);
            foreach ($rows as $r) {
                fputcsv($out, [$r->created_at, $r->name, $r->email, $r->phone, $r->subject, $r->message]);
            }
            fclose($out);
        }, 'messages-' . now()->format('Ymd') . '.csv', ['Content-Type' => 'text/csv']);
    }
}
