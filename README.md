# Móvana — Laravel site + admin panel

PHP 8.2 · Laravel 12 · Blade · plain CSS/JS (no build step needed)

## Run it
```
php artisan serve          # or double-click start.bat
```
- Website: http://127.0.0.1:8000
- Admin:   http://127.0.0.1:8000/admin   (login: `admin@movana.test` / `password`)
  **Change the password first** (Admin → Profile & password).

## Fresh install on another machine / server
```
composer install
copy .env.example .env      # then: php artisan key:generate
php artisan migrate --seed  # creates tables + demo content + admin user
```
Database defaults to SQLite (`database/database.sqlite`). For MySQL (XAMPP) set in `.env`:
`DB_CONNECTION=mysql`, `DB_DATABASE=movana`, `DB_USERNAME=root`, `DB_PASSWORD=` and create the database first.
Uploads go to `public/uploads` (make sure it is writable on the server). Point the web root at `public/`.

## What the admin controls
| Admin menu | Controls |
|---|---|
| Page content → Site & Branding | name, logo, favicon, 3 theme colours, header button, custom head/body code |
| Page content → Contact / Footer | phone, email, address, footer labels & copyright |
| Page content → Home, Works, Services, Projects, Studio, Pricing, Resources, Help, Contact | every heading, paragraph, image and meta title/description on those pages |
| Content blocks → Hero cards, Trusted-by logos, Trust cards | home hero cards, logo strip, black panel cards |
| Content blocks → Services, Projects, Team, Pricing plans, Resources/blog, Help/FAQ | full CRUD with images, slugs, sort order, show/hide |
| Content blocks → Custom pages | any extra page (Privacy, Terms…) at `/page/slug` |
| Content blocks → Menus | header (with dropdowns), footer, small links, social links |
| Messages | contact-form inbox, mark read, reply, CSV export |

## Where things live
- `config/cms.php` – the schema of every editable field (add a field here and it appears in admin + `cms('key')` in Blade)
- `app/Http/Controllers/SiteController.php` – public pages · `Admin/` – admin controllers
- `resources/views/site` and `layouts/site.blade.php` – public templates · `resources/views/admin` – admin UI
- `public/css/site.css`, `public/js/site.js` – public styling/behaviour
- `public/img/photos/` – Unsplash photos used for team, services, projects, blog and page images (sources in `SOURCES.txt`); replace via admin uploads
- `resources/svg/tabler/` – Tabler Icons (MIT); use `<x-icon name="rocket" />` in Blade
- `public/img/*.svg` – leftover placeholder artwork (the old defaults)
