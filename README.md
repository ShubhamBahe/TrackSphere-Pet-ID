# TrackSphere Pet ID

## Run locally (XAMPP)
1. Put this folder in `htdocs`.
2. Copy `includes/config.example.php` to `includes/config.php` (default XAMPP values already work).
3. Open http://localhost/TrackSphere-Pet-ID/setup.php once, then use the site.

## Deploy (InfinityFree or any FTP host)
First time only:
1. Create the MySQL database in the host's control panel.
2. Upload `includes/config.php` with the host's DB details, and `setup.php`, by File Manager.
3. Open https://your-site/setup.php, then delete setup.php from the server.

Auto-deploy from GitHub:
1. Repo → Settings → Secrets and variables → Actions → New repository secret:
   - `FTP_SERVER`   (e.g. ftpupload.net)
   - `FTP_USERNAME` (e.g. if0_12345678)
   - `FTP_PASSWORD` (your hosting password)
2. Every push to `main` uploads changed files to `/htdocs/`.
   config.php, uploaded photos and setup.php are never overwritten.
