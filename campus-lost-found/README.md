# Found at RBU

A lightweight campus lost-and-found board built with PHP, HTML, and CSS. Campus staff can add, resolve, and remove posts; open items are visible to everyone on the public board.

## Run locally

1. Install PHP 8.0 or newer with the Fileinfo extension enabled.
2. From this folder, run `php -S localhost:8000`.
3. Open `http://localhost:8000` and choose **Staff sign in → Create the admin account**.
4. Create an admin username and a password of at least 12 characters.
5. Sign in, add an item photo and details, and publish it to the public board.

The first administrator account and item data are stored as JSON in the private sibling folder `campus-lost-found-data` (outside the website directory). Keep this folder writable by PHP and include it in backups. Uploaded photos are stored in `uploads/`.

## Deployment

Use PHP 8.0+, enable Fileinfo and sessions, and configure the web server to serve this folder over HTTPS. Ensure PHP can write to the sibling data folder and to `uploads/`. The one-time setup page becomes unavailable after the first admin account is created. The upload handler accepts only JPG, PNG, and WebP files up to 5 MB.

The visual theme uses forest green, warm cream, and soft lime accents because no supplied palette was present in the workspace.

## Deploy to Render

This project includes a `Dockerfile` for Render's Docker web service. The JSON listings and uploaded photos are stored under `APP_STORAGE`; the default is convenient for local development. Render's container filesystem is ephemeral, so attach a persistent disk before using the live site.

1. Push the contents of this project folder to a GitHub repository.
2. In Render, choose **New → Web Service**, connect the repository, and select **Docker** as the runtime.
3. Use a paid instance plan that supports persistent disks. Add a disk mounted at `/var/data` (1 GB is a reasonable starting point).
4. Add the environment variable `APP_STORAGE=/var/data` and deploy. The Dockerfile configures Apache to listen on Render's `PORT`.
5. Open your Render URL and go to `/setup.php` to create the first admin account.

The uploaded images are served through `image.php` from the disk-backed storage directory. Back up the disk regularly; it contains the admin password hash, listings, and photos. Do not rely on an ephemeral/free service for data you need to keep.

## Run the end-to-end checks

On Windows, run `powershell -ExecutionPolicy Bypass -File tests\smoke.ps1` from this folder. The test script starts a local PHP server against a temporary copy of the site, exercises setup, authentication, photo validation and upload, public visibility, claiming, removal, and logout, then removes its temporary files. It requires PHP 8.0+ and `curl.exe`.
