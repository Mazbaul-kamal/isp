# Deploying Mkodex ISP

Use the VPS instructions for the full stack. The cPanel instructions describe both a host with background services and a cron-only installation. Use the same release for PHP, built assets and workers. The staff console uses the web guard, the customer portal uses its own guard, and Reverb authorizes office subscriptions through the application.

## VPS with Docker Compose

Install Docker Engine and the Compose v2 plugin on the VPS. Point the public domain at its TLS reverse proxy. Take the project from the release commit into a private directory. The repository contains a multi-stage Dockerfile and a Compose file with PHP-FPM, MySQL 8.4, Redis, Horizon, Reverb, the Laravel scheduler and Nginx.

1. Copy `.env.example` to `.env.production` with permissions `0600`. Set `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://your-domain`, `APP_TIMEZONE=Asia/Dhaka` and `SESSION_SECURE_COOKIE=true`. Set a permanent `APP_KEY` (generate the value once with `php artisan key:generate --show` on a trusted machine). Store a separate recovery copy. Set a strong `INITIAL_ADMIN_PASSWORD` before first seeding.
2. Choose a database name, a dedicated **non-root** `DB_USERNAME` and a strong `DB_PASSWORD`. These initialize the persistent MySQL volume on first boot. Rotating the database password later requires a coordinated MySQL account change. Compose supplies the internal database and Redis hostnames.
3. Set unique values for `REVERB_APP_ID`, `REVERB_APP_KEY` and `REVERB_APP_SECRET`. Set `REVERB_PUBLIC_HOST` and `REVERB_ALLOWED_ORIGINS` to the public hostname, without a scheme, and use `REVERB_PUBLIC_SCHEME=https` and `REVERB_PUBLIC_PORT=443`. PHP publishes to Reverb over the private Compose network.
4. Configure SMTP, `MAIL_FROM_ADDRESS`, `BACKUP_MAIL_TO` and a separately stored `BACKUP_ARCHIVE_PASSWORD`. Set `RELEASE_TAG` to the release identifier and keep a stable Compose project name so upgrades reuse the same volumes. Keep every environment file and customer upload outside the build context. The checked-in Docker allowlist builds assets and dependencies from their lockfiles.
5. From the checkout, run the first-install commands below. The example uses the default `.env.production` and port `8088`. If changing the env file path, also set `ISP_ENV_FILE` to that path so the application services read it.

```bash
dc() { docker compose --env-file .env.production "$@"; }
dc config --quiet
dc build app nginx
dc up -d --wait mysql redis
dc run --rm app php artisan migrate --force --no-interaction
dc run --rm app php artisan db:seed --force --no-interaction
dc up -d --wait
dc ps
curl --fail http://127.0.0.1:8088/up
dc exec horizon php artisan horizon:status
dc exec scheduler php artisan schedule:list
```

Expose the TLS proxy on port 443. Under its TLS virtual host, forward all paths to the loopback Nginx port and preserve WebSocket upgrades. The host Nginx `http` context needs the following map.

```nginx
map $http_upgrade $isp_upgrade {
    default upgrade;
    '' close;
}
```

```nginx
location / {
    proxy_pass http://127.0.0.1:8088;
    proxy_http_version 1.1;
    proxy_set_header Host $http_host;
    proxy_set_header X-Forwarded-Proto $scheme;
    proxy_set_header X-Real-IP $remote_addr;
    proxy_set_header Upgrade $http_upgrade;
    proxy_set_header Connection $isp_upgrade;
    proxy_read_timeout 120s;
    client_max_body_size 20m;
}
```

Terminate TLS with the site's certificate and redirect HTTP to HTTPS. The inner Nginx trusts the scheme and client address set by the local proxy. Only its loopback port is published. Uploads are on persistent volumes and only the public upload volume is mounted by Nginx. Give the process handling PHP write access to these volumes. Use one scheduler per installation. The Compose scheduler already runs continuously.

## cPanel

1. In **Domains**, point the site's document root at the checkout's `public/`. Keep the application, `.env`, private media and archives above the document root. Enable AutoSSL. Confirm that the web PHP handler and the CLI binary both use PHP 8.5 with the extensions required by the lockfile, including GD, Zip, PDO MySQL, sockets and CLI PCNTL/POSIX. The hosting provider must allow the dump client and PHP process execution for database backups.
2. Create a MySQL database and application user in cPanel. Grant the user privileges on that database. Copy `.env.example` to a private `.env` and set the production, database, SMTP, key and backup values described above. Use the cPanel-prefixed database and user names. Build the frontend in a trusted checkout with Node 24 and ship the generated `public/build/`, or build it on the host. Run the following from the application root using the selected PHP binary and Composer.

```bash
composer install --no-dev --prefer-dist --optimize-autoloader
composer check-platform-reqs --no-dev
# If building assets here
npm ci
npm run build
php artisan storage:link
php artisan migrate --force --no-interaction
php artisan db:seed --force --no-interaction
php artisan optimize
```

3. In **Cron Jobs**, set the operator's email. Run the scheduler every minute. Replace the PHP binary and application paths with the values for this account. The scheduler uses the application's time zone.

```cron
* * * * * cd /home/ACCOUNT/isp && /opt/cpanel/ea-php85/root/usr/bin/php artisan schedule:run >> storage/logs/scheduler.log 2>&1
```

4. With Redis and a process supervisor, use `QUEUE_CONNECTION=redis`, `CACHE_STORE=redis`, `SESSION_DRIVER=redis` and `BROADCAST_CONNECTION=reverb`. Have the provider supervise `php artisan horizon` and `php artisan reverb:start` from the application root, with automatic restarts. Bind Reverb to loopback. Set the PHP publisher to that internal HTTP host/port and the browser to the public WSS hostname/port. Ask the host to proxy WebSocket path `/app/` to Reverb and to preserve the upgrade headers. Staff subscribe via Laravel's `/broadcasting/auth`.
5. On a cron-only account, set `QUEUE_CONNECTION=database`, `CACHE_STORE=database`, `SESSION_DRIVER=database`, and `BROADCAST_CONNECTION=log`. The shipped migrations provide the tables. The dashboard refreshes when the user reloads it. Add this separate queue cron if the host supports `flock`. It drains pending jobs and exits. A lock prevents overlapping workers.

```cron
* * * * * cd /home/ACCOUNT/isp && flock -n storage/framework/queue-worker.lock /opt/cpanel/ea-php85/root/usr/bin/php artisan queue:work database --stop-when-empty --max-time=50 --timeout=60 >> storage/logs/worker.log 2>&1
```

Check that cron logs rotate and that outbound SMTP works. Confirm the host permits the minimum cron interval and compiled extensions before choosing this deployment. See the [cPanel cron reference](https://docs.cpanel.net/cpanel/advanced/cron-jobs/) and [Laravel Horizon operations guide](https://laravel.com/docs/13.x/horizon).

## Backups and recovery

Production schedules `backup:run` at 02:00, `backup:clean` at 04:00 and `backup:monitor` at 05:00 (Asia/Dhaka by default). Each archive holds the configured application database and the contents of `storage/app/private` and `storage/app/public`. Each site has its own `BACKUP_NAME`. An external FreeRADIUS database, router configurations, `.env`, app keys and archive passwords need their own recovery copies.

Run `php artisan backup:run`, `php artisan backup:list` and `php artisan backup:monitor` once after installation. In Compose prefix these commands with `dc exec scheduler`. Check the recipient's mailbox. Archives go to `storage/app/backups/<BACKUP_NAME>/` by default. On cPanel, `BACKUP_PATH` can select a private mounted directory. Compose uses a dedicated named volume. Copy completed ZIPs to access-controlled off-host storage. Protect that copy from deletion by the application account. The default cleanup retains all archives for seven days, then daily, weekly, monthly and yearly samples under a 5,000 MB budget. Size retention and off-host storage for the actual customer media volume.

**Restore drill**

1. Pick an archive and the matching application release. Prepare an isolated MySQL database and an empty storage directory. Use the original application key so encrypted settings and network credentials remain readable. Keep SMS, payment callbacks, real router access, cron and workers disabled or isolated during the drill.
2. Open the archive with a ZIP tool supporting AES, such as 7-Zip. Extract into a private temporary directory using the password prompt. The dump is under `db-dumps/`. Uploads are under `private/` and `public/`. Restore from the trusted archive.
3. Import the SQL into the **empty recovery database**, using the actual extracted dump filename. Restore the two upload trees into the recovery install's `storage/app/private/` and `storage/app/public/`. Preserve their separation and grant the PHP process access. Recreate `public/storage` with `php artisan storage:link` when restoring on a conventional host.

```bash
mysql -h DB_HOST -u RESTORE_USER -p RECOVERY_DATABASE < db-dumps/ACTUAL_DUMP.sql
```

4. Verify migration status, staff login, subscriber and invoice counts, a known receipt, a public logo and an authorized private attachment. Compare against the source snapshot. Keep the source database and archive until the operator accepts recovery.

## Upgrade, rollback and acceptance

Back up first and record the release, app key reference and archive time. Preserve all MySQL and upload volumes. Put the public site behind a maintenance response at the proxy, drain workers, and stop the scheduler before running a migration. In Compose, stop Horizon, scheduler and Reverb gracefully, set the new release tag, rebuild both targets and run `dc run --rm app php artisan migrate --force`. Reseed roles with `dc run --rm app php artisan db:seed --class=RolePermissionSeeder --force`. Run `dc up -d --wait` to replace the services. On cPanel, deploy the matching `vendor/` and `public/build/`, migrate, re-seed roles, refresh caches and restart workers and Reverb through the supervisor.

Check HTTPS `/up`, staff login and 2FA, file access, the reports page, the queue and the latest backup. Open an authorized dashboard and confirm an update arrives over WSS. Super Admin can inspect Horizon at `/horizon` when the Redis workers are in use. For a rollback with a compatible schema, redeploy the previous code and built assets. For an incompatible schema, restore the verified pre-upgrade snapshot with an explicit plan for writes made since that snapshot. Resume workers and cron, then reopen public traffic.
