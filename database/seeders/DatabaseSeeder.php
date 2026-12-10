<?php

namespace Database\Seeders;

use App\Models\Faq;
use App\Models\HeroCard;
use App\Models\Highlight;
use App\Models\Logo;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\Plan;
use App\Models\Post;
use App\Models\Project;
use App\Models\Service;
use App\Models\TeamMember;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(['email' => 'admin@movana.test'], [
            'name' => 'Admin',
            'password' => Hash::make('password'),
        ]);

        // ── Hero cards
        if (! HeroCard::count()) {
            foreach ([
                ['Marketing Insights', "Stay Ahead of\nDigital Trends", '/blog', '/img/photos/card-insights.jpg'],
                ['About Us', "Meet the Team\nBehind Your Growth", '/studio', '/img/photos/card-about.jpg'],
                ['Our Services', "Performance &\nBranding", '/services', '/img/photos/card-services.jpg'],
            ] as $i => [$label, $title, $url, $image]) {
                HeroCard::create(compact('label', 'title', 'url', 'image') + ['sort' => $i]);
            }
        }

        // ── Logos
        if (! Logo::count()) {
            foreach ([['Evernote', 'serif'], ['amazon', 'rounded'], ['Airtable', 'sans'], ['Gumroad', 'rounded'], ['Notion', 'sans']] as $i => [$name, $style]) {
                Logo::create(['name' => $name, 'font_style' => $style, 'sort' => $i]);
            }
        }

        // ── Trust cards
        if (! Highlight::count()) {
            Highlight::create(['type' => 'avatars', 'value' => '56M+', 'label' => 'Global Collaborations', 'sort' => 0]);
            Highlight::create(['type' => 'stat', 'value' => '10+', 'label' => 'Industry Awards', 'badge' => "BEST\nGROWTH\nPARTNER\n2026", 'text' => 'Helping businesses grow through creative strategy and proven performance.', 'sort' => 1]);
            Highlight::create(['type' => 'image', 'image' => '/img/photos/trust-team.jpg', 'sort' => 2]);
        }

        // ── Services
        if (! Service::count()) {
            $services = [
                ['Brand Direction', 'Build a strong foundation with clear positioning, messaging, and visual identity that helps your brand stand out and stay memorable.', 'brand'],
                ['Performance Marketing', 'Launch data-driven campaigns that attract qualified audiences, increase conversions, and maximize your marketing ROI.', 'perf'],
                ['Creative Content', 'Create engaging visuals and compelling content that capture attention, strengthen your brand, and inspire action.', 'creative'],
                ['Analytics & Optimization', 'Measure campaign performance, uncover actionable insights, and continuously optimize every marketing effort for better results.', 'analytics'],
            ];
            foreach ($services as $i => [$title, $summary, $set]) {
                Service::create([
                    'title' => $title,
                    'slug' => \Illuminate\Support\Str::slug($title),
                    'summary' => $summary,
                    'image' => "/img/photos/svc-{$set}-1.jpg", 'image_2' => "/img/photos/svc-{$set}-2.jpg", 'image_3' => "/img/photos/svc-{$set}-3.jpg",
                    'body' => "<h2>What you get</h2><p>{$summary}</p><ul><li>Dedicated strategist and specialist team</li><li>Clear goals, timelines and reporting</li><li>Transparent pricing with no lock-in</li></ul><h2>How it works</h2><p>We start with a discovery workshop, agree on measurable goals, then plan, produce and optimise in short cycles so you see results quickly.</p>",
                    'sort' => $i,
                ]);
            }
        }

        // ── Projects
        if (! Project::count()) {
            foreach ([
                ['Wild Morph', '3D & Motion Design, Art Direction', 'wild-morph'],
                ['Flux', 'Web Design & Development, Brand Design', 'flux'],
                ['Chiptato', 'Product, Brand Design', 'chiptato'],
                ['Liquid Flo', '3D & Motion Design, Art Direction', 'liquid-flo'],
            ] as $i => [$title, $tags, $img]) {
                Project::create([
                    'title' => $title, 'slug' => \Illuminate\Support\Str::slug($title), 'tags' => $tags,
                    'client' => $title, 'year' => '2026', 'image' => "/img/photos/project-{$img}.jpg",
                    'summary' => "A {$tags} project created with the {$title} team.",
                    'body' => '<h2>The brief</h2><p>A short overview of the challenge, the audience and the goals for this project.</p><h2>The solution</h2><p>Describe the strategy, creative direction and results delivered. Edit this text from Admin → Projects.</p>',
                    'sort' => $i,
                ]);
            }
        }

        // ── Team
        if (! TeamMember::count()) {
            foreach ([
                ['Amara Okafor', 'Founder & Strategy Lead', 'amara'],
                ['Daniel Reyes', 'Creative Director', 'daniel'],
                ['Sofia Lindqvist', 'Head of Performance', 'sofia'],
                ['Kofi Mensah', 'Data & Analytics Lead', 'kofi'],
                ['Mia Chen', 'Content Lead', 'mia'],
                ['Jonas Weber', 'Senior Designer', 'jonas'],
                ['Priya Nair', 'Account Director', 'priya'],
                ['Luca Romano', 'Motion Designer', 'luca'],
            ] as $i => [$name, $role, $img]) {
                TeamMember::create(['name' => $name, 'role' => $role, 'photo' => "/img/photos/team-{$img}.jpg", 'bio' => 'Passionate about helping brands grow through creativity and data.', 'sort' => $i]);
            }
        }

        // ── Plans
        if (! Plan::count()) {
            Plan::create(['name' => 'Starter', 'price' => '$1,490', 'period' => '/month', 'description' => 'For young brands that need a clear foundation.', 'features' => "Brand audit & positioning\nOne paid channel\nMonthly performance report\nEmail support", 'sort' => 0]);
            Plan::create(['name' => 'Growth', 'price' => '$3,490', 'period' => '/month', 'description' => 'Our most popular plan for scaling businesses.', 'features' => "Everything in Starter\nUp to three channels\nCreative content production\nConversion optimisation\nWeekly strategy calls", 'is_featured' => true, 'sort' => 1]);
            Plan::create(['name' => 'Scale', 'price' => 'Custom', 'period' => '', 'description' => 'A full marketing team, embedded with yours.', 'features' => "Everything in Growth\nDedicated team\nCustom analytics dashboard\nQuarterly planning workshops\nPriority support", 'cta_label' => 'Talk to us', 'sort' => 2]);
        }

        // ── Posts
        if (! Post::count()) {
            foreach ([
                ['Why strategy beats aesthetics in modern branding', 'Branding', 'blog-1'],
                ['A practical guide to performance marketing in 2026', 'Performance', 'blog-2'],
                ['How to measure creative: metrics that actually matter', 'Analytics', 'blog-3'],
            ] as $i => [$title, $cat, $img]) {
                Post::create([
                    'title' => $title, 'slug' => \Illuminate\Support\Str::slug($title), 'category' => $cat,
                    'excerpt' => 'Why the strongest brands start with a clear plan, and how to turn that plan into campaigns that grow the business.',
                    'image' => "/img/photos/{$img}.jpg", 'author' => 'Móvana Team', 'published_at' => now()->subDays($i * 9),
                    'body' => '<p>This is sample article content. Replace it with your own from the admin panel.</p><h2>Key takeaways</h2><ul><li>Start with the business goal</li><li>Measure what matters</li><li>Iterate quickly</li></ul><p>Performance-driven marketing starts with strategy and ends with measurable growth.</p>',
                ]);
            }
        }

        // ── FAQs
        if (! Faq::count()) {
            foreach ([
                ['How quickly can we get started?', 'Most projects kick off within one week of signing. We begin with a discovery workshop to align on goals.'],
                ['Do you work with early-stage startups?', 'Yes. Our Starter plan is designed for young brands that need a clear foundation and a first growth channel.'],
                ['What does a typical engagement look like?', 'We plan, produce and optimise in monthly cycles with weekly check-ins and a transparent performance report.'],
                ['Are there long-term contracts?', 'No lock-in. Plans run month to month and you can pause or cancel at any time.'],
                ['Which channels do you manage?', 'Paid social, search, SEO, email, content and creative production — whichever mix fits your goals.'],
                ['How do you report results?', 'You get a live dashboard and a monthly review focused on revenue, leads and return on spend — not vanity metrics.'],
            ] as $i => [$q, $a]) {
                Faq::create(['question' => $q, 'answer' => "<p>{$a}</p>", 'sort' => $i]);
            }
        }

        // ── Custom pages
        if (! Page::count()) {
            Page::create(['title' => 'Privacy Policy', 'slug' => 'privacy', 'subtitle' => 'How we handle your information.', 'body' => '<h2>Information we collect</h2><p>We collect the details you submit through our contact form, such as your name, email and message.</p><h2>How we use it</h2><p>We use your information only to respond to your enquiry and improve our services. We never sell personal data.</p><h2>Contact</h2><p>Questions? Email us any time.</p>']);
            Page::create(['title' => 'Terms of Service', 'slug' => 'terms', 'subtitle' => 'The rules of working together.', 'body' => '<h2>Services</h2><p>Each engagement is governed by the proposal and plan you agree with us.</p><h2>Payment</h2><p>Plans are billed monthly in advance and can be cancelled at any time.</p>']);
        }

        // ── Menus
        if (! MenuItem::count()) {
            $mk = fn ($loc, $label, $url, $sort, $parent = null) => MenuItem::create(['location' => $loc, 'label' => $label, 'url' => $url, 'sort' => $sort, 'parent_id' => $parent]);

            $works = $mk('header', 'Works', '/works', 0);
            $mk('header', 'Our process', '/works', 0, $works->id);
            $mk('header', 'Case studies', '/projects', 1, $works->id);

            $svc = $mk('header', 'Services', '/services', 1);
            foreach (Service::orderBy('sort')->get() as $i => $s) {
                $mk('header', $s->title, "/services/{$s->slug}", $i, $svc->id);
            }

            $prj = $mk('header', 'Projects', '/projects', 2);
            $mk('header', 'All projects', '/projects', 0, $prj->id);
            foreach (Project::orderBy('sort')->limit(2)->get() as $i => $p) {
                $mk('header', $p->title, "/projects/{$p->slug}", $i + 1, $prj->id);
            }

            $studio = $mk('header', 'Studio', '/studio', 3);
            $mk('header', 'About us', '/studio', 0, $studio->id);
            $mk('header', 'Contact', '/contact', 1, $studio->id);

            $mk('header_right', 'Pricing', '/pricing', 0);
            $mk('header_right', 'Resources', '/blog', 1);
            $mk('header_right', 'Help', '/help', 2);

            foreach ([['Works', '/works'], ['Services', '/services'], ['Projects', '/projects'], ['Studio', '/studio'], ['Pricing', '/pricing']] as $i => [$l, $u]) {
                $mk('footer', $l, $u, $i);
            }
            $mk('footer_small', 'Blog', '/blog', 0);
            $mk('footer_small', 'Contacts', '/contact', 1);
            $mk('social', 'Whatsapp', 'https://wa.me/', 0)->update(['new_tab' => true]);
            $mk('social', 'Telegram', 'https://t.me/', 1)->update(['new_tab' => true]);
        }
    }
}
