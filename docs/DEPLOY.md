# Deploy (VPS + Cloudflare)

1. **Server**: Ubuntu 22/24, PHP 8.3 (fpm, mbstring, intl, gd, zip, pdo_mysql, curl, xml, bcmath), MySQL 8, Nginx, Node 20 (build only), Composer, `unzip`, `mysql-client`.
2. `git clone` to `/var/www/khulo`, `cp .env.example .env`, set `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://khulo.pk`, MySQL credentials, `MAIL_*`, `QUEUE_CONNECTION=database`, `SESSION_SECURE_COOKIE=true`.
3. `php artisan key:generate && php artisan khulo:install --email=you@khulo.pk` then `bash deploy/deploy.sh` (also used for every later release).
4. Nginx: `deploy/nginx.conf`. Point DNS through **Cloudflare** (proxied, SSL *Full strict*, cache static assets, enable Turnstile and put the keys in `.env`). HSTS is sent by the app on HTTPS.
5. **Queue worker**: `deploy/khulo-worker.service` (`systemctl enable --now khulo-worker`). **Cron**: `deploy/crontab.txt`.
6. **Backups** (daily 01:30, cleanup 01:00, monitor 05:00): add an S3-compatible disk (e.g. Backblaze/R2/Wasabi) to `config/filesystems.php`, set `BACKUP_DISKS=s3` (or `local,s3`) — DB dump **and** `storage/app/private` (artwork, proofs, payment slips) + public uploads are zipped and sent off-server. Run once manually: `php artisan backup:run`.
7. **Restore test** (do it before launch and quarterly): `bash deploy/restore-test.sh /path/to/backup.zip` restores into a scratch DB and prints the order count.
8. **Monitoring**: put the Sentry DSN in `SENTRY_LARAVEL_DSN`; add an uptime monitor on `https://khulo.pk/up`.
9. Permissions: `storage` and `bootstrap/cache` writable by `www-data`; never serve `storage/app/private` from the web root.
10. Optional: `apt install clamav-daemon` and `CLAMAV_ENABLED=true` to virus-scan uploads.
