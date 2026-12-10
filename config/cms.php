<?php

/*
|--------------------------------------------------------------------------
| CMS schema
|--------------------------------------------------------------------------
| groups    : editable text/image/colour settings, shown under Admin > Page Content.
|             field = key => [type, label, default, help?]
| resources : repeatable records (services, projects, team ...) with CRUD screens.
|             field = name => [type, label, options]   (options: required, help, options[], default)
|
| Field types: text, url, number, textarea, html, lines, image, toggle, select, color, date, parent
*/

return [

    'groups' => [

        /* ───────────────────────── GENERAL ───────────────────────── */
        'general' => [
            'label' => 'Site & Branding',
            'sections' => [
                'Branding' => [
                    'site.name'     => ['text', 'Site name', 'Móvana'],
                    'site.tagline'  => ['text', 'Tagline (added to browser title)', 'One Partner for Growth'],
                    'site.logo'     => ['image', 'Logo image (optional)', '', 'Leave empty to use the asterisk icon + site name.'],
                    'site.favicon'  => ['image', 'Favicon', ''],
                    'site.og_image' => ['image', 'Default social share image (1200×630)', '', 'Used on Facebook/LinkedIn/X when a page has no image of its own. Falls back to the logo.'],
                    'theme.accent'  => ['color', 'Accent colour (phone, arrow, highlights)', '#3b5bff'],
                    'theme.dark'    => ['color', 'Dark colour (buttons & black sections)', '#0b0b0b'],
                    'theme.hero_bg' => ['color', 'Hero background colour', '#f2f2f2'],
                ],
                'Header button' => [
                    'nav.cta_show'  => ['toggle', 'Show header button', '1'],
                    'nav.cta_label' => ['text', 'Button label', 'Contact Us'],
                    'nav.cta_url'   => ['text', 'Button link', '/contact'],
                ],
                'Custom code' => [
                    'site.head_code' => ['textarea', 'Code before </head> (analytics, pixels…)', ''],
                    'site.body_code' => ['textarea', 'Code before </body>', ''],
                ],
            ],
        ],

        /* ───────────────────────── CONTACT ───────────────────────── */
        'contact_info' => [
            'label' => 'Contact Details',
            'sections' => [
                'Details (used in footer & contact page)' => [
                    'contact.phone'   => ['text', 'Phone', '+1(891) 989-11-91'],
                    'contact.email'   => ['text', 'Email', 'hello@movana.co.id'],
                    'contact.address' => ['text', 'Address', '1901 Thornridge Cir. Shiloh, Hawaii 81063'],
                    'contact.hours'   => ['text', 'Opening hours', 'Mon – Fri, 9:00 – 18:00'],
                    'contact.notify'  => ['text', 'Send form notifications to (email, optional)', ''],
                ],
            ],
        ],

        /* ───────────────────────── FOOTER ───────────────────────── */
        'footer' => [
            'label' => 'Footer',
            'sections' => [
                'Footer' => [
                    'footer.menu_label'    => ['text', 'Main menu label', 'MAIN MENU'],
                    'footer.contact_label' => ['text', 'Contact label', 'CONTACT US'],
                    'footer.follow_label'  => ['text', 'Follow label', 'FOLLOW US'],
                    'footer.wordmark'      => ['text', 'Giant wordmark text (empty = site name)', ''],
                    'footer.copyright'     => ['text', 'Copyright text', '© 2026 — Copyright Móvana'],
                    'footer.privacy_label' => ['text', 'Privacy label', 'Privacy'],
                    'footer.privacy_url'   => ['text', 'Privacy link', '/page/privacy'],
                    'footer.rights'        => ['text', 'Rights text', 'All rights reserved'],
                ],
            ],
        ],

        /* ───────────────────────── HOME ───────────────────────── */
        'home' => [
            'label' => 'Home',
            'sections' => [
                'Hero' => [
                    'home.hero.title'       => ['textarea', 'Headline (line breaks allowed)', "One Partner\nfor Growth"],
                    'home.hero.join_prefix' => ['text', 'Join text – before avatars', 'Join 1,000+'],
                    'home.hero.join_suffix' => ['text', 'Join text – after avatars', 'growing businesses.'],
                    'home.hero.text'        => ['textarea', 'Sub text', 'Everything you need to build your brand, generate leads, and increase revenue all from one expert marketing team.'],
                    'home.hero.image'       => ['image', 'Hero background image (optional)', '', 'Leave empty to use the built-in orange dune artwork.'],
                ],
                'Trusted-by logos' => [
                    'home.logos.label' => ['text', 'Label', 'Trusted by thousand companies in the world'],
                ],
                'Statement' => [
                    'home.statement.dark'      => ['textarea', 'Statement – dark part', 'We believe the strongest brands are built through strategy, not just aesthetics. Every campaign is'],
                    'home.statement.light'     => ['textarea', 'Statement – grey part', 'designed to capture attention, inspire action, and create lasting business growth.'],
                    'home.statement.sub_dark'  => ['textarea', 'Small line – dark (line breaks allowed)', "Performance-driven marketing, from\nstrategy to execution."],
                    'home.statement.sub_light' => ['text', 'Small line – grey', 'Built for growing brands.'],
                ],
                'Black "Trusted by" panel' => [
                    'home.trust.title' => ['textarea', 'Title', "Trusted by\nHundreds of\nGrowing Businesses"],
                    'home.trust.text'  => ['textarea', 'Small text', 'Every campaign is powered by creativity, data, and execution helping brands achieve measurable success across every channel.'],
                    'home.trust.icon1' => ['image', 'Floating icon 1 (optional)', ''],
                    'home.trust.icon2' => ['image', 'Floating icon 2 (optional)', ''],
                ],
                'Call to action + services' => [
                    'home.cta.eyebrow' => ['text', 'Small eyebrow', 'One last thing'],
                    'home.cta.title'   => ['textarea', 'Heading', "Let's create marketing\nthat delivers real results."],
                    'home.cta.button'  => ['text', 'Button label', 'Start Your Project'],
                    'home.cta.url'     => ['text', 'Button link', '/contact'],
                    'home.cta.text'    => ['textarea', 'Right paragraph', "More than an agency, we're a strategic partner dedicated to helping businesses attract the right audience, increase conversions, and achieve long-term growth."],
                    'home.cta.chips'   => ['lines', 'Check chips (one per line)', "Strategy & Planning\nCreative Production\nPerformance Marketing\nSEO Optimization"],
                ],
                'Home – projects grid' => [
                    'home.projects.show' => ['toggle', 'Show projects grid', '1'],
                ],
                'SEO' => [
                    'home.meta_title'       => ['text', 'Meta title', 'Móvana — One Partner for Growth'],
                    'home.meta_description' => ['textarea', 'Meta description', 'Móvana is a performance-driven marketing agency. Brand direction, performance marketing, creative content and analytics from one expert team.'],
                ],
            ],
        ],

        /* ───────────────────────── WORKS ───────────────────────── */
        'works' => [
            'label' => 'Works page',
            'sections' => [
                'Header' => [
                    'works.title'    => ['textarea', 'Title', "Work that moves\nthe needle"],
                    'works.subtitle' => ['textarea', 'Intro', 'A look at how we plan, create and optimise campaigns that turn attention into measurable growth.'],
                ],
                'Process steps' => [
                    'works.steps' => ['lines', 'Steps – one per line: Title | Description', "Discover|We study your market, audience and numbers to find the real growth levers.\nStrategy|A clear plan with positioning, channels, budgets and measurable targets.\nCreate|Campaigns, content and creative produced in-house by one team.\nOptimise|We track every result and keep improving what works."],
                ],
                'Numbers' => [
                    'works.stats' => ['lines', 'Numbers – one per line: Value | Label', "56M+|Global collaborations\n10+|Industry awards\n1,000+|Growing businesses\n98%|Client retention"],
                ],
                'SEO' => [
                    'works.meta_title'       => ['text', 'Meta title', 'Works — Móvana'],
                    'works.meta_description' => ['textarea', 'Meta description', 'How Móvana plans, creates and optimises marketing that delivers results.'],
                ],
            ],
        ],

        /* ───────────────────────── SERVICES ───────────────────────── */
        'services_page' => [
            'label' => 'Services page',
            'sections' => [
                'Header' => [
                    'services.title'    => ['textarea', 'Title', "Everything you need\nto grow"],
                    'services.subtitle' => ['textarea', 'Intro', 'Brand, performance, content and analytics — one expert marketing team under one roof.'],
                ],
                'Bottom call to action' => [
                    'services.cta_title'  => ['text', 'Title', "Not sure where to start?"],
                    'services.cta_button' => ['text', 'Button label', 'Talk to our team'],
                ],
                'SEO' => [
                    'services.meta_title'       => ['text', 'Meta title', 'Services — Móvana'],
                    'services.meta_description' => ['textarea', 'Meta description', 'Brand direction, performance marketing, creative content and analytics.'],
                ],
            ],
        ],

        /* ───────────────────────── PROJECTS ───────────────────────── */
        'projects_page' => [
            'label' => 'Projects page',
            'sections' => [
                'Header' => [
                    'projects.title'    => ['textarea', 'Title', "Selected\nprojects"],
                    'projects.subtitle' => ['textarea', 'Intro', 'Brand, motion and digital work we are proud of.'],
                ],
                'SEO' => [
                    'projects.meta_title'       => ['text', 'Meta title', 'Projects — Móvana'],
                    'projects.meta_description' => ['textarea', 'Meta description', 'Selected brand, motion and digital projects by Móvana.'],
                ],
            ],
        ],

        /* ───────────────────────── STUDIO ───────────────────────── */
        'studio' => [
            'label' => 'Studio page',
            'sections' => [
                'Header' => [
                    'studio.title'    => ['textarea', 'Title', "The team behind\nyour growth"],
                    'studio.subtitle' => ['textarea', 'Intro', 'Strategists, designers, writers and analysts working as one team.'],
                    'studio.image'    => ['image', 'Wide studio image (optional)', '/img/photos/studio-cover.jpg'],
                ],
                'About' => [
                    'studio.about_title' => ['textarea', 'About heading', 'We are a strategic partner, not just another agency.'],
                    'studio.about_body'  => ['html', 'About text (HTML)', '<p>Founded by marketers and designers who were tired of disconnected agencies, Móvana brings brand, performance and creative under one roof. Everything we make is tied to a measurable business goal.</p><p>From early-stage startups to global brands, we plan, produce and optimise campaigns that capture attention and create lasting growth.</p>'],
                ],
                'Values' => [
                    'studio.values' => ['lines', 'Values – one per line: Title | Description', "Strategy first|Beautiful work only matters if it moves a number.\nOne team|No hand-offs between agencies — strategy to execution in one place.\nRadical clarity|Plain language, honest reporting, no vanity metrics."],
                    'studio.team_title' => ['text', 'Team heading', 'Meet the team'],
                ],
                'SEO' => [
                    'studio.meta_title'       => ['text', 'Meta title', 'Studio — Móvana'],
                    'studio.meta_description' => ['textarea', 'Meta description', 'Meet the team behind Móvana.'],
                ],
            ],
        ],

        /* ───────────────────────── PRICING ───────────────────────── */
        'pricing' => [
            'label' => 'Pricing page',
            'sections' => [
                'Header' => [
                    'pricing.title'    => ['textarea', 'Title', "Simple pricing,\nserious results"],
                    'pricing.subtitle' => ['textarea', 'Intro', 'Pick a plan that fits your stage. Change or cancel any time.'],
                    'pricing.note'     => ['text', 'Note under plans', 'All plans include a free 30-minute strategy call.'],
                ],
                'SEO' => [
                    'pricing.meta_title'       => ['text', 'Meta title', 'Pricing — Móvana'],
                    'pricing.meta_description' => ['textarea', 'Meta description', 'Transparent marketing plans for growing businesses.'],
                ],
            ],
        ],

        /* ───────────────────────── RESOURCES ───────────────────────── */
        'resources_page' => [
            'label' => 'Blog page',
            'sections' => [
                'Header' => [
                    'resources.title'    => ['textarea', 'Title', "Marketing\ninsights"],
                    'resources.subtitle' => ['textarea', 'Intro', 'Playbooks, trends and lessons from the campaigns we run every day.'],
                    'resources.crumb' => ['text', 'Breadcrumb / section name', 'Insights', 'Shown as Home › Insights › Article and in structured data.'],
                    'resources.search_placeholder' => ['text', 'Search box placeholder', 'Search articles…'],
                ],
                'Bottom call-to-action' => [
                    'resources.cta_title'  => ['textarea', 'Title', "Want results like these\nfor your brand?"],
                    'resources.cta_button' => ['text', 'Button label', 'Talk to us'],
                    'resources.cta_url'    => ['text', 'Button link', '/contact'],
                ],
                'SEO' => [
                    'resources.meta_title'       => ['text', 'Meta title', 'Blog — Móvana'],
                    'resources.meta_description' => ['textarea', 'Meta description', 'Marketing insights, playbooks and trends from Móvana.'],
                ],
            ],
        ],

        /* ───────────────────────── HELP ───────────────────────── */
        'help' => [
            'label' => 'Help page',
            'sections' => [
                'Header' => [
                    'help.title'    => ['textarea', 'Title', "How can we\nhelp?"],
                    'help.subtitle' => ['textarea', 'Intro', 'Answers to the questions we hear most. Still stuck? Write to us.'],
                    'help.cta'      => ['text', 'Bottom button label', 'Contact support'],
                ],
                'SEO' => [
                    'help.meta_title'       => ['text', 'Meta title', 'Help — Móvana'],
                    'help.meta_description' => ['textarea', 'Meta description', 'Frequently asked questions about working with Móvana.'],
                ],
            ],
        ],

        /* ───────────────────────── CONTACT PAGE ───────────────────────── */
        'contact_page' => [
            'label' => 'Contact page',
            'sections' => [
                'Header' => [
                    'contact_page.title'    => ['textarea', 'Title', "Let's talk\ngrowth"],
                    'contact_page.subtitle' => ['textarea', 'Intro', 'Tell us about your project and we will get back to you within one business day.'],
                    'contact_page.success'  => ['text', 'Success message', 'Thank you! Your message has been sent — we will reply shortly.'],
                    'contact_page.map'      => ['textarea', 'Map embed code (iframe, optional)', ''],
                ],
                'Form card' => [
                    'contact_page.form_title'   => ['text', 'Form heading', 'Send us a message'],
                    'contact_page.form_intro'   => ['textarea', 'Form intro', 'Get in touch with us using the enquiry form or the contact details beside it.'],
                    'contact_page.image'        => ['image', 'Side image (optional)', '/img/photos/contact-side.jpg', 'Leave empty to use the built-in artwork.'],
                    'contact_page.privacy_note' => ['textarea', 'Privacy note under the form', 'We are committed to protecting and respecting your privacy according to our Privacy Policy. From time to time we would like to contact you about our products and services that may be of interest.'],
                    'contact_page.consent_marketing' => ['text', 'Checkbox 1 (optional to tick)', 'I agree to receive other communication messages.'],
                    'contact_page.consent_data'      => ['text', 'Checkbox 2 (required)', 'I give my consent to store my data so you can reply to me.'],
                    'contact_page.button'       => ['text', 'Button label', 'Send message'],
                ],
                'SEO' => [
                    'contact_page.meta_title'       => ['text', 'Meta title', 'Contact — Móvana'],
                    'contact_page.meta_description' => ['textarea', 'Meta description', 'Start your project with Móvana.'],
                ],
            ],
        ],
    ],

    /* ═════════════════════════ RESOURCES (CRUD) ═════════════════════════ */
    'resources' => [

        'hero_cards' => [
            'label' => 'Hero cards', 'singular' => 'Hero card', 'model' => \App\Models\HeroCard::class,
            'hint' => 'The three white cards at the bottom of the home hero.',
            'order' => 'sort',
            'columns' => [['image', 'Image', 'image'], ['label', 'Label'], ['title', 'Title'], ['url', 'Link'], ['is_active', 'Active', 'bool']],
            'fields' => [
                'label' => ['text', 'Small label', ['required' => true]],
                'title' => ['textarea', 'Title', ['required' => true]],
                'url'   => ['text', 'Link', ['default' => '/']],
                'image' => ['image', 'Thumbnail'],
                'sort'  => ['number', 'Sort order', ['default' => 0]],
                'is_active' => ['toggle', 'Active', ['default' => 1]],
            ],
        ],

        'logos' => [
            'label' => 'Trusted-by logos', 'singular' => 'Logo', 'model' => \App\Models\Logo::class,
            'order' => 'sort',
            'columns' => [['image', 'Logo', 'image'], ['name', 'Name'], ['font_style', 'Text style'], ['is_active', 'Active', 'bool']],
            'fields' => [
                'name'  => ['text', 'Company name', ['required' => true]],
                'image' => ['image', 'Logo image (optional – otherwise the name is shown as text)'],
                'font_style' => ['select', 'Text style (when no image)', ['options' => ['sans' => 'Sans', 'serif' => 'Serif', 'mono' => 'Mono', 'rounded' => 'Rounded bold'], 'default' => 'sans']],
                'url'   => ['text', 'Link (optional)'],
                'sort'  => ['number', 'Sort order', ['default' => 0]],
                'is_active' => ['toggle', 'Active', ['default' => 1]],
            ],
        ],

        'highlights' => [
            'label' => 'Trust cards', 'singular' => 'Trust card', 'model' => \App\Models\Highlight::class,
            'hint' => 'Cards that scroll horizontally inside the black "Trusted by" panel.',
            'order' => 'sort',
            'columns' => [['image', 'Image', 'image'], ['type', 'Type'], ['value', 'Value'], ['label', 'Label'], ['is_active', 'Active', 'bool']],
            'fields' => [
                'type'  => ['select', 'Card type', ['options' => ['avatars' => 'White card with avatars', 'stat' => 'Dark stat card', 'image' => 'Photo card'], 'default' => 'stat']],
                'value' => ['text', 'Big value (e.g. 56M+)'],
                'label' => ['text', 'Label (e.g. Global Collaborations)'],
                'badge' => ['text', 'Award badge text (stat card)'],
                'text'  => ['textarea', 'Paragraph (stat card)'],
                'image' => ['image', 'Photo (photo card)'],
                'sort'  => ['number', 'Sort order', ['default' => 0]],
                'is_active' => ['toggle', 'Active', ['default' => 1]],
            ],
        ],

        'services' => [
            'label' => 'Services', 'singular' => 'Service', 'model' => \App\Models\Service::class,
            'order' => 'sort', 'public' => '/services/{slug}',
            'columns' => [['image', 'Image', 'image'], ['title', 'Title'], ['show_home', 'On home', 'bool'], ['is_active', 'Active', 'bool'], ['sort', 'Order']],
            'fields' => [
                'title'   => ['text', 'Title', ['required' => true]],
                'slug'    => ['text', 'URL slug (auto if empty)'],
                'summary' => ['textarea', 'Short description', ['required' => true]],
                'image'   => ['image', 'Image 1 (cover)'],
                'image_2' => ['image', 'Image 2'],
                'image_3' => ['image', 'Image 3'],
                'body'    => ['html', 'Full page content (HTML)'],
                'meta_description' => ['textarea', 'Meta description'],
                'show_home' => ['toggle', 'Show on home page', ['default' => 1]],
                'sort'    => ['number', 'Sort order', ['default' => 0]],
                'is_active' => ['toggle', 'Active', ['default' => 1]],
            ],
        ],

        'projects' => [
            'label' => 'Projects', 'singular' => 'Project', 'model' => \App\Models\Project::class,
            'order' => 'sort', 'public' => '/projects/{slug}',
            'columns' => [['image', 'Image', 'image'], ['title', 'Title'], ['tags', 'Tags'], ['show_home', 'On home', 'bool'], ['is_active', 'Active', 'bool'], ['sort', 'Order']],
            'fields' => [
                'title'  => ['text', 'Title', ['required' => true]],
                'slug'   => ['text', 'URL slug (auto if empty)'],
                'tags'   => ['text', 'Tags (comma separated)', ['help' => 'e.g. 3D & Motion Design, Art Direction']],
                'client' => ['text', 'Client'],
                'year'   => ['text', 'Year'],
                'image'  => ['image', 'Cover image'],
                'summary' => ['textarea', 'Short summary'],
                'body'   => ['html', 'Case study content (HTML)'],
                'url'    => ['text', 'External link (optional)'],
                'show_home' => ['toggle', 'Show on home page', ['default' => 1]],
                'sort'   => ['number', 'Sort order', ['default' => 0]],
                'is_active' => ['toggle', 'Active', ['default' => 1]],
            ],
        ],

        'team_members' => [
            'label' => 'Team', 'singular' => 'Team member', 'model' => \App\Models\TeamMember::class,
            'order' => 'sort',
            'columns' => [['photo', 'Photo', 'image'], ['name', 'Name'], ['role', 'Role'], ['is_active', 'Active', 'bool']],
            'fields' => [
                'name'  => ['text', 'Name', ['required' => true]],
                'role'  => ['text', 'Role'],
                'photo' => ['image', 'Photo'],
                'bio'   => ['textarea', 'Short bio'],
                'link'  => ['text', 'Profile link (optional)'],
                'show_avatar' => ['toggle', 'Use as avatar on home', ['default' => 1]],
                'sort'  => ['number', 'Sort order', ['default' => 0]],
                'is_active' => ['toggle', 'Active', ['default' => 1]],
            ],
        ],

        'plans' => [
            'label' => 'Pricing plans', 'singular' => 'Plan', 'model' => \App\Models\Plan::class,
            'order' => 'sort',
            'columns' => [['name', 'Name'], ['price', 'Price'], ['period', 'Period'], ['is_featured', 'Featured', 'bool'], ['is_active', 'Active', 'bool']],
            'fields' => [
                'name'   => ['text', 'Plan name', ['required' => true]],
                'price'  => ['text', 'Price (e.g. $1,490)'],
                'period' => ['text', 'Period (e.g. /month)'],
                'description' => ['textarea', 'Description'],
                'features' => ['lines', 'Features (one per line)'],
                'cta_label' => ['text', 'Button label', ['default' => 'Get started']],
                'cta_url'   => ['text', 'Button link', ['default' => '/contact']],
                'is_featured' => ['toggle', 'Highlight this plan'],
                'sort'   => ['number', 'Sort order', ['default' => 0]],
                'is_active' => ['toggle', 'Active', ['default' => 1]],
            ],
        ],

        // Articles use the dedicated editor (AdminBlogController, routes /admin/r/posts…) — the generic
        // CRUD is not used for them. This entry only provides the menu label, dashboard count and public URL.
        'posts' => [
            'label' => 'Blog articles', 'singular' => 'Article', 'model' => \App\Models\Post::class,
            'order' => '-published_at', 'public' => '/blog/{slug}',
            'columns' => [], 'fields' => [],
        ],

        'blog_categories' => [
            'label' => 'Blog categories', 'singular' => 'Category', 'model' => \App\Models\BlogCategory::class,
            'hint' => 'Each category gets an archive page at /blog/category/your-slug. Changing a slug keeps the old URL working (301).',
            'order' => 'name', 'public' => '/blog/category/{slug}',
            'columns' => [['name', 'Name'], ['slug', 'Slug'], ['noindex', 'Noindex', 'bool']],
            'fields' => [
                'name' => ['text', 'Name', ['required' => true]],
                'slug' => ['text', 'URL slug (auto if empty)'],
                'description' => ['textarea', 'Intro shown on the category page'],
                'seo_title' => ['text', 'SEO title (optional)'],
                'meta_description' => ['textarea', 'Meta description (optional)'],
                'focus_keyword' => ['text', 'Focus keyword (optional)'],
                'canonical' => ['text', 'Canonical URL (optional)'],
                'noindex' => ['toggle', 'Hide this category page from search engines'],
                'og_image_path' => ['image', 'Social share image (optional)'],
            ],
        ],

        'content_authors' => [
            'label' => 'Blog authors', 'singular' => 'Author', 'model' => \App\Models\ContentAuthor::class,
            'hint' => 'Only articles by a VERIFIED author are public. Verify an author once you have checked their name, bio and credentials — they appear on the article and in structured data.',
            'order' => 'name', 'public' => '/authors/{slug}',
            'columns' => [['name', 'Name'], ['credentials', 'Credentials'], ['schema_type', 'Type'], ['verified', 'Verified', 'bool']],
            'fields' => [
                'name' => ['text', 'Name', ['required' => true]],
                'slug' => ['text', 'URL slug (auto if empty)'],
                'schema_type' => ['select', 'Type', ['options' => ['Person' => 'Person', 'Organization' => 'Organization / team'], 'default' => 'Person']],
                'credentials' => ['text', 'Credentials / job title', ['help' => 'e.g. Head of SEO, 10 years in performance marketing']],
                'bio' => ['textarea', 'Bio'],
                'verified' => ['toggle', 'Verified (allows this author\x27s articles to go public)', ['default' => 0]],
            ],
        ],

        'faqs' => [
            'label' => 'Help / FAQ', 'singular' => 'Question', 'model' => \App\Models\Faq::class,
            'order' => 'sort',
            'columns' => [['question', 'Question'], ['is_active', 'Active', 'bool'], ['sort', 'Order']],
            'fields' => [
                'question' => ['text', 'Question', ['required' => true]],
                'answer'   => ['html', 'Answer', ['required' => true]],
                'sort'     => ['number', 'Sort order', ['default' => 0]],
                'is_active' => ['toggle', 'Active', ['default' => 1]],
            ],
        ],

        'pages' => [
            'label' => 'Custom pages', 'singular' => 'Page', 'model' => \App\Models\Page::class,
            'hint' => 'Extra pages such as Privacy, Terms, Careers… Visible at /page/your-slug.',
            'order' => 'title', 'public' => '/page/{slug}',
            'columns' => [['title', 'Title'], ['slug', 'Slug'], ['is_active', 'Published', 'bool']],
            'fields' => [
                'title' => ['text', 'Title', ['required' => true]],
                'slug'  => ['text', 'URL slug (auto if empty)'],
                'subtitle' => ['textarea', 'Intro (optional)'],
                'body'  => ['html', 'Content (HTML)'],
                'meta_title' => ['text', 'Meta title'],
                'meta_description' => ['textarea', 'Meta description'],
                'is_active' => ['toggle', 'Published', ['default' => 1]],
            ],
        ],

        'menu_items' => [
            'label' => 'Menus', 'singular' => 'Menu item', 'model' => \App\Models\MenuItem::class,
            'hint' => 'Controls the header, footer and social links. Pick a parent to create a dropdown.',
            'order' => 'location,sort',
            'columns' => [['location', 'Location'], ['label', 'Label'], ['url', 'Link'], ['parent_label', 'Parent'], ['sort', 'Order'], ['is_active', 'Active', 'bool']],
            'fields' => [
                'location' => ['select', 'Location', ['options' => ['header' => 'Header – left', 'header_right' => 'Header – right', 'footer' => 'Footer – big links', 'footer_small' => 'Footer – small links', 'social' => 'Footer – follow us'], 'default' => 'header']],
                'label'    => ['text', 'Label', ['required' => true]],
                'url'      => ['text', 'Link', ['required' => true, 'default' => '/']],
                'parent_id' => ['parent', 'Parent item (dropdown, header only)'],
                'new_tab'  => ['toggle', 'Open in new tab'],
                'sort'     => ['number', 'Sort order', ['default' => 0]],
                'is_active' => ['toggle', 'Active', ['default' => 1]],
            ],
        ],
    ],
];
