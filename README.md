# Nepal Job Portal

See [AI_CAREER_HUB_ROADMAP.md](AI_CAREER_HUB_ROADMAP.md) for the phased AI Career Hub plan and current implementation status.

## Local admin setup

The public job portal is served at `/`. Administrators sign in at `/admin/login`; the dashboard is at `/admin`, and an authenticated administrator visiting `/` is redirected to it. The Next.js template in `admin/` is separate from Laravel; the Laravel panel uses the template's indigo and neutral visual theme.

1. In phpMyAdmin, create a database named `nepal_job_portal` using `utf8mb4` / `utf8mb4_unicode_ci`. The local `.env` defaults to WAMP's `root` account with a blank password; update `DB_USERNAME` and `DB_PASSWORD` if your MySQL credentials differ.
2. Set `ADMIN_EMAIL` and a strong `ADMIN_PASSWORD` in `.env`.
3. Use PHP 8.3 or newer, then run:

   ```sh
   php artisan migrate
   php artisan db:seed --class=AdminUserSeeder
   php artisan db:seed --class=TrainingSeeder
   npm install
   npm run build
   ```

4. Open the project through its configured local web server and visit `/admin/login`.

The migration adds administrator access to the existing `users` table. Newly created accounts are not administrators by default. The `AdminUserSeeder` creates or updates the configured administrator account; keep its password out of source control.

### Public job portal and SEO

The public homepage is server-rendered at `/`, with job search at `/jobs`, company profiles at `/companies`, and training listings at `/trainings`. Search filters use query parameters; filtered result pages are marked `noindex` with a canonical URL. Public job and company pages use stable slugs, and job detail pages include `JobPosting` structured data. `/robots.txt` and `/sitemap.xml` are generated from published portal records.

Administrators can update the public website name, tagline, logo, homepage hero eyebrow/headline/banner, contact details, footer text, and default SEO title/description from **Website settings** at `/admin/settings`. The banner is attached to the website setting in Spatie's existing `media` table and served through a controlled public image route. Upload a banner you own or are licensed to use; the homepage has original color artwork when no banner is selected. The portal uses original styling and does not hotlink Merojob's site images. Employer names, descriptions, and logos continue to be managed through the Companies module.

All uploads use Spatie Laravel Media Library's single `media` table and attach directly to their owning website setting, company, trainer, training, user or application using named collections. The **Media library** at `/admin/media` stores reusable uploads in the admin user's `library` collection. Public images from that collection can be selected in branding and profile forms; selecting one copies it into the target record's collection. Uploaded files are stored on the private `media` disk and served through controlled routes. Resumes and documents remain private and downloadable only by administrators. The migration registers existing logo, trainer photo, training banner and resume paths in Spatie without moving their files. Media attached to a record is managed through that record; library files can be downloaded or removed from the media library.

### Admin modules

The admin navigation provides CRUD screens for company profiles, job categories, vacancies, job applications, and user accounts. Each resource has a dedicated model, controller, form request, and grid header definition. Resource tables support server-side search, status/type filters, sorting, and adjustable page sizes; each record includes a Show action alongside Edit and Delete. Job vacancies use the `job_listings` table because Laravel already uses `jobs` for its queue. Deleting a company, category, vacancy, or user with dependent records is blocked until those records are resolved. Session records can be searched and revoked; their payloads are not displayed.

Trainers have a separate CRUD module and can be reused by training programs. Trainings include an editable Markdown summary, banner, schedule, capacity and registration deadline; published programs appear at `/trainings` with a public student registration form. Admins can review and update registrations under **Training students**. The `TrainingSeeder` inserts the supplied AI-tools training and its trainer idempotently. To preview a populated public homepage, run `php artisan db:seed --class=DemoPortalSeeder` after migrating. This adds clearly named demo companies with generated original logo marks stored in the existing Spatie media collection, categories, jobs, and the sample training; it is deliberately not run by the default seeder. Replace or remove demo listings before launching the site.

The dashboard summarizes registered users, companies, vacancies, and applications. The Next.js dashboard template under `admin/` remains a separate app; the Laravel panel follows its indigo and neutral visual theme.

Resume attachments accept PDF, DOC/DOCX, RTF, ODT, TXT and common raster image formats up to 10 MB. Company logos, trainer photos, and the website logo accept JPG, PNG, GIF, WEBP and BMP images up to 5 MB; training and homepage hero banners accept the same image formats up to 10 MB. Uploads use the private Spatie `media` disk and controlled preview routes. To accept files larger than PHP's configured upload limit, increase `upload_max_filesize` and `post_max_size` in the `php.ini` used by Apache (for example, `12M` and `16M`) and restart Apache. The admin upload forms display the active web PHP limits; the CLI PHP configuration can be different from Apache's.

Apply the media migration and legacy backfill locally with `php artisan migrate`. Spatie creates the sole `media` table; the backfill records existing files without moving or exposing private resume files. No migrations are run automatically as part of this setup.

## Laravel

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework. You can also check out [Laravel Learn](https://laravel.com/learn), where you will be guided through building a modern Laravel application.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com)**
- **[Tighten Co.](https://tighten.co)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Redberry](https://redberry.international/laravel-development)**
- **[Active Logic](https://activelogic.com)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
