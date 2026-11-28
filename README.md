# Scrollix

A short-video app built with Laravel 12. People can create an account, log in, upload videos and scroll through them one at a time.

- **On a phone** it looks like an Android app: full-screen vertical videos, swipe up/down, and a bottom navigation bar.
- **On a computer** it looks like a website: a header, a left sidebar and the video in the middle.

## Features

- Sign up / log in (email or username), edit profile with photo and bio
- **For You** and **Following** feeds: full-screen vertical videos, autoplay, tap to pause, double-tap to like, infinite scroll
- Side buttons on every video: **follow**, **like**, **views**, **comments**, **favorites**, **share** (WhatsApp, Facebook, X, Telegram, email, copy link)
- Comments in a bottom sheet, #hashtags and @mentions become links
- Discover: search people, videos and hashtags, trending hashtags, popular videos, creators to follow
- Inbox: notifications for likes, comments and new followers
- Profiles with Following / Followers / Likes counts and Videos, Favorites and Liked tabs
- **Video compression** with ffmpeg: H.264 MP4, shorter side 720px, max 30 fps, fast-start, thumbnail. Uploads usually get 70-90% smaller. Runs in a background queue.
- **Admin panel** (`/admin`): dashboard with totals and a 14-day chart, storage saved by compression, users (followers, likes, views, suspend, make admin, delete), videos (hide, delete, who liked/saved, comments), comments, and settings for the product name, tagline, colour scheme, dark/light theme, sign-ups and an optional APK link
- **Installable app (PWA)**: on Android/iPhone the site installs to the home screen and opens full screen. It always loads the live website, so changes show in the app at once. `/app` explains how to install.

## Requirements

- PHP 8.2+ with `fileinfo`, `pdo_mysql` (and `gd` for app icons and profile photos)
- Composer
- MySQL or MariaDB (XAMPP works)
- ffmpeg with libx264 for compression (optional; without it videos are kept as uploaded)

## Admin

Make someone an admin (or create an admin account):

```bash
php artisan scrollix:admin someone@example.com
ADMIN_PASSWORD='a-strong-password' php artisan scrollix:admin admin@example.com
```

The aaPanel deploy script asks for an admin email the first time.

## Background worker (compression)

Uploads are compressed by the queue worker. The aaPanel deploy script adds a cron job that runs it every minute. On other servers run:

```bash
php artisan queue:work --stop-when-empty
```

every minute (cron), or keep `php artisan queue:work` running with supervisor. For local development you can set `QUEUE_CONNECTION=sync` in `.env` so videos are compressed during the upload.

## Setup

```bash
git clone https://github.com/knsoftic/videoapp.git
cd videoapp
composer install
cp .env.example .env
php artisan key:generate
```

Create a database called `scroll_video` in MySQL (or change `DB_*` in `.env`), then run:

```bash
php artisan migrate
php artisan storage:link
php artisan serve
```

Open http://127.0.0.1:8000.

## Deploy on aaPanel (one command)

Create the website (`hunario.com`) and a MySQL database in aaPanel first. Then run this in the aaPanel terminal as root:

```bash
bash <(curl -fsSL https://raw.githubusercontent.com/knsoftic/videoapp/main/deploy-aapanel.sh)
```

It downloads the code to `/www/wwwroot/hunario.com`, installs packages, asks for the database name, username and password, runs migrations, points the site to `/public`, sets the Laravel rewrite and a 100 MB upload limit, and reloads Nginx/Apache. Run the same command again to update the site to the latest code. For another domain or folder, set `DOMAIN=` and `APP_DIR=` in front of `bash`.

### Removing an old site from the same domain

If the domain had an older site, this finds everything still tied to it (old files, running processes, PM2/supervisor/systemd apps, cron jobs, reverse proxies and redirects, other configs for the same domain, extra domains), lists it, and after you type `yes` moves it all to `/www/backup/<domain>-cleanup-<time>/`. It then runs the deploy script so only this app is left.

```bash
bash <(curl -fsSL https://raw.githubusercontent.com/knsoftic/videoapp/main/cleanup-aapanel.sh)
```

Add `DRY_RUN=1` in front of `bash` to only see the list. Old databases are not touched; delete them in aaPanel > Databases.

## Upload size

Videos up to 100 MB are allowed. PHP must allow that too, so in `php.ini` set `upload_max_filesize` and `post_max_size` to at least `110M`.

## Main files

| Path | What it does |
| --- | --- |
| `routes/web.php` | All routes |
| `app/Http/Controllers/AuthController.php` | Sign up, log in, log out |
| `app/Http/Controllers/VideoController.php` | Feed, upload, delete |
| `app/Http/Controllers/ProfileController.php` | Profile page |
| `resources/views/` | Blade pages (feed, upload, profile, auth) |
| `public/css/app.css` | All styles (mobile app look + desktop website look) |
| `public/js/app.js` | Feed scrolling/autoplay and upload progress |
