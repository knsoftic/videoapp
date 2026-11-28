# Scrollix

A short-video app built with Laravel 12. People can create an account, log in, upload videos and scroll through them one at a time.

- **On a phone** it looks like an Android app: full-screen vertical videos, swipe up/down, and a bottom navigation bar.
- **On a computer** it looks like a website: a header, a left sidebar and the video in the middle.

## Features

- Sign up (name, username, email, password) and log in with email or username
- Upload videos (MP4, MOV, WEBM, up to 100 MB) with a preview, caption and progress bar
- Vertical scroll feed with autoplay, tap to pause, sound on/off, share link and infinite loading
- Profile page with a grid of the user's videos, and delete for your own videos

## Requirements

- PHP 8.2+ with `fileinfo` and `pdo_mysql`
- Composer
- MySQL or MariaDB (XAMPP works)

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
