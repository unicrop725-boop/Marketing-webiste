<?php

namespace App\Http\Controllers;

use App\Models\Faq;
use App\Models\HeroCard;
use App\Models\Highlight;
use App\Models\Logo;
use App\Models\Message;
use App\Models\Page;
use App\Models\Plan;
use App\Models\Project;
use App\Models\Service;
use App\Models\TeamMember;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class SiteController extends Controller
{
    public function home()
    {
        return view('site.home', [
            'heroCards'  => HeroCard::where('is_active', true)->orderBy('sort')->get(),
            'logos'      => Logo::where('is_active', true)->orderBy('sort')->get(),
            'highlights' => Highlight::where('is_active', true)->orderBy('sort')->get(),
            'services'   => Service::where('is_active', true)->where('show_home', true)->orderBy('sort')->get(),
            'projects'   => Project::where('is_active', true)->where('show_home', true)->orderBy('sort')->get(),
            'avatars'    => TeamMember::where('is_active', true)->where('show_avatar', true)->orderBy('sort')->limit(8)->get(),
            'meta'       => ['title' => cms('home.meta_title'), 'description' => cms('home.meta_description')],
        ]);
    }

    public function works()
    {
        return view('site.works', ['meta' => $this->meta('works')]);
    }

    public function services()
    {
        return view('site.services', [
            'services' => Service::where('is_active', true)->orderBy('sort')->get(),
            'meta' => $this->meta('services'),
        ]);
    }

    public function service(string $slug)
    {
        $service = Service::where('slug', $slug)->where('is_active', true)->firstOrFail();
        return view('site.service', [
            'service' => $service,
            'others' => Service::where('is_active', true)->where('id', '!=', $service->id)->orderBy('sort')->get(),
            'meta' => ['title' => $service->title . ' — ' . cms('site.name'), 'description' => $service->meta_description ?: $service->summary],
        ]);
    }

    public function projects()
    {
        return view('site.projects', [
            'projects' => Project::where('is_active', true)->orderBy('sort')->get(),
            'meta' => $this->meta('projects'),
        ]);
    }

    public function project(string $slug)
    {
        $project = Project::where('slug', $slug)->where('is_active', true)->firstOrFail();
        $ordered = Project::where('is_active', true)->orderBy('sort')->orderBy('id')->get();
        $pos = $ordered->search(fn ($p) => $p->id === $project->id);
        return view('site.project', [
            'project' => $project,
            'prev' => $pos > 0 ? $ordered[$pos - 1] : null,
            'next' => $ordered[$pos + 1] ?? null,
            'others' => $ordered->where('id', '!=', $project->id)->take(2)->values(),
            'meta' => ['title' => $project->title . ' — ' . cms('site.name'), 'description' => $project->summary],
        ]);
    }

    public function studio()
    {
        return view('site.studio', [
            'team' => TeamMember::where('is_active', true)->orderBy('sort')->get(),
            'meta' => $this->meta('studio'),
        ]);
    }

    public function pricing()
    {
        return view('site.pricing', [
            'plans' => Plan::where('is_active', true)->orderBy('sort')->get(),
            'meta' => $this->meta('pricing'),
        ]);
    }

    // Old /resources URLs keep working
    public function resources(Request $request)
    {
        return redirect()->route('blog', $request->query(), 301);
    }

    public function resource(string $slug)
    {
        return redirect()->route('blog.post', $slug, 301);
    }

    public function help()
    {
        return view('site.help', [
            'faqs' => Faq::where('is_active', true)->orderBy('sort')->get(),
            'meta' => $this->meta('help'),
        ]);
    }

    public function contact()
    {
        // Only real profile URLs (https with a path) — never placeholders like https://t.me/
        $socials = \App\Models\MenuItem::where('location', 'social')->where('is_active', true)->orderBy('sort')->get()
            ->filter(function ($m) {
                $p = parse_url((string) $m->url);
                return ($p['scheme'] ?? '') === 'https' && trim($p['path'] ?? '', '/') !== '';
            });

        return view('site.contact', ['meta' => $this->meta('contact_page'), 'socials' => $socials]);
    }

    public function contactSend(Request $request)
    {
        // Honeypot: real visitors never fill this hidden field.
        if ($request->filled('website')) {
            return back();
        }

        $in = $request->validate([
            'first_name'       => 'required|string|max:80',
            'last_name'        => 'nullable|string|max:80',
            'email'            => 'required|email|max:160',
            'message'          => 'required|string|max:5000',
            'consent_data'     => 'accepted',
            'marketing_opt_in' => 'nullable|boolean',
        ], [
            'consent_data.accepted' => 'Please tick this box so we can store your details and reply.',
        ]);

        $message = Message::create([
            'name'             => trim($in['first_name'] . ' ' . ($in['last_name'] ?? '')),
            'email'            => $in['email'],
            'message'          => $in['message'],
            'consent_at'       => now(),
            'marketing_opt_in' => (bool) ($in['marketing_opt_in'] ?? false),
            'ip'               => $request->ip(),
        ]);

        if ($to = cms('contact.notify')) {
            try {
                Mail::raw("New message from {$message->name} <{$message->email}>\n\n{$message->message}", fn ($m) => $m->to($to)->subject('New enquiry: ' . ($message->subject ?: cms('site.name'))));
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return redirect()->route('contact')->with('sent', true);
    }

    public function page(string $slug)
    {
        $page = Page::where('slug', $slug)->where('is_active', true)->firstOrFail();
        return view('site.page', [
            'page' => $page,
            'meta' => ['title' => $page->meta_title ?: $page->title . ' — ' . cms('site.name'), 'description' => $page->meta_description],
        ]);
    }

    private function meta(string $key): array
    {
        return ['title' => cms("$key.meta_title"), 'description' => cms("$key.meta_description")];
    }
}
