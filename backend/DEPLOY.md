# Deploy the backend and the photo check

Ubuntu 24.04, Apache 2, MySQL 8, PHP 8.4, Python 3.12. Live address: `https://chiya.fantasynepal.online` (behind Cloudflare).

| Part | Runs as |
| --- | --- |
| API and admin panel | Apache and its own PHP-FPM pool |
| Push messages | systemd service `chiya-queue` |
| Reminders, expiry | cron, every minute |
| Photo check | systemd service `photo-check`, only on `127.0.0.1:8100` |

Everything lives in `/var/www/chiyadate`. The steps do not change other sites on the same server. Use a normal user with `sudo`, not root. A server with 2 GB of memory or more is recommended.

## 1. Install packages

```bash
sudo add-apt-repository -y ppa:ondrej/php     # Ubuntu 24.04 has PHP 8.3, the project needs 8.4
sudo apt update
sudo apt install -y apache2 git unzip curl python3-venv \
  php8.4-{cli,fpm,mysql,mbstring,xml,curl,gd,zip,intl,bcmath,opcache}
sudo apt install -y mysql-server              # skip if MySQL is already there

curl -fsSL https://getcomposer.org/installer | sudo php8.4 -- --install-dir=/usr/local/bin --filename=composer

# Node 22.12 or newer is needed. Skip if `node -v` already shows it.
curl -fsSL https://deb.nodesource.com/setup_24.x | sudo -E bash - && sudo apt install -y nodejs
```

## 2. Create the database

```bash
sudo mysql
```

```sql
CREATE DATABASE chiya_date CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'chiya'@'localhost' IDENTIFIED BY 'A_STRONG_PASSWORD';
GRANT ALL PRIVILEGES ON chiya_date.* TO 'chiya'@'localhost';
EXIT;
```

## 3. Get the code

```bash
sudo install -d -o $USER -g www-data /var/www/chiyadate
git clone https://github.com/nepkoder/chiyadate.git /var/www/chiyadate   # private: use a token or deploy key

cd /var/www/chiyadate/backend
php8.4 /usr/local/bin/composer install --no-dev
npm ci && npm run build
```

## 4. Settings

```bash
cp .env.example .env
cp ../photo-check/.env.example ../photo-check/.env
nano .env
```

Change these lines, and add the last two:

```ini
APP_ENV=production
APP_DEBUG=false
APP_URL=https://chiya.fantasynepal.online
LOG_LEVEL=warning
DB_HOST=localhost
DB_USERNAME=chiya
DB_PASSWORD="A_STRONG_PASSWORD"
SUPPORT_EMAIL=your-real-support-address
SESSION_SECURE_COOKIE=true
DB_QUEUE_RETRY_AFTER=960
```

Make the keys (the photo check needs the same key in both files) and set the permissions:

```bash
php8.4 artisan key:generate --force
KEY=$(openssl rand -hex 32)
sed -i "s/^PHOTO_CHECK_KEY=.*/PHOTO_CHECK_KEY=$KEY/" .env ../photo-check/.env

mkdir -p storage/app/private/firebase
sudo chown $USER:www-data .env ../photo-check/.env
chmod 640 .env ../photo-check/.env
sudo chown -R $USER:www-data storage bootstrap/cache
sudo chmod -R ug+rwX storage bootstrap/cache
php8.4 artisan storage:link
```

**Firebase, for push messages.** The key is not in git. Run this on your own computer, in the `backend` folder:

```bash
scp storage/app/private/firebase/service-account.json USER@SERVER:/var/www/chiyadate/backend/storage/app/private/firebase/
```

Then on the server:

```bash
sudo chown $USER:www-data storage/app/private/firebase/service-account.json
chmod 640 storage/app/private/firebase/service-account.json
```

## 5. Photo check

```bash
cd /var/www/chiyadate/photo-check
python3 -m venv .venv
.venv/bin/pip install -r requirements.txt
.venv/bin/python scripts/get_models.py        # once, about 80 MB
sudo install -d -o www-data -g www-data logs

sudo cp deploy/photo-check.service /etc/systemd/system/
sudo systemctl daemon-reload
sudo systemctl enable --now photo-check
curl http://127.0.0.1:8100/health             # {"status":"ok"}
```

If the last command fails, wait a few seconds and try again. Never open port 8100 to the internet.

## 6. Fill the database

Run this in every new terminal first. It runs commands as the web server, so file permissions stay right:

```bash
cd /var/www/chiyadate/backend
art() { sudo -u www-data php8.4 artisan "$@"; }
```

### A. Without demo data (for real people)

```bash
art migrate --seed --force     # tables, teas, interests, features
art chiya:admin                # makes the admin account; the same email again sets a new password
art optimize
```

There are no places to meet yet. Add them in the admin panel.

### B. With demo data (for testing and showing)

Do all of A first, then:

```bash
art config:clear
sudo -u www-data env APP_ENV=staging php8.4 artisan db:seed --class=DemoSeeder
art optimize
```

This adds 12 invented people, 6 places, invitations, meetups and app visits. The seeder refuses to run in production, so `APP_ENV=staging` is set for this one command only. The site itself stays in production mode.

Remove it **before real people join**. Admins, real people and the lists stay:

```bash
art chiya:clear-demo
```

To open the app as a demo person, run this in the `mobile` folder on your own computer:

```bash
flutter run -t lib/main_demo.dart --dart-define=API_URL=https://chiya.fantasynepal.online/api/v1
```

## 7. PHP and Apache

**PHP pool.** Photos need more memory and larger uploads than PHP allows by default.

```bash
sudo tee /etc/php/8.4/fpm/pool.d/chiyadate.conf > /dev/null <<'EOF'
[chiyadate]
user = www-data
group = www-data
listen = /run/php/chiyadate.sock
listen.owner = www-data
listen.group = www-data
pm = dynamic
pm.max_children = 10
pm.start_servers = 2
pm.min_spare_servers = 1
pm.max_spare_servers = 4
php_admin_value[memory_limit] = 512M
php_admin_value[upload_max_filesize] = 6M
php_admin_value[post_max_size] = 12M
EOF
sudo php-fpm8.4 -t && sudo systemctl restart php8.4-fpm
```

**Certificate.** In Cloudflare:

1. DNS: `chiya` is an A record with this server's IP address, proxied (orange cloud).
2. SSL/TLS, Origin Server, Create Certificate. Save the two texts on the server:

```bash
sudo nano /etc/ssl/certs/chiyadate.pem        # Origin Certificate
sudo nano /etc/ssl/private/chiyadate.key      # Private Key
sudo chmod 600 /etc/ssl/private/chiyadate.key
```

3. SSL/TLS, Overview: choose **Full (strict)**. This counts for every subdomain, so check first that your other sites have a valid certificate too.

**Real visitor addresses.** Without this, all visitors look like Cloudflare and share the same sign-in limit.

```bash
{ echo "RemoteIPHeader CF-Connecting-IP"
  for v in v4 v6; do curl -fsS https://www.cloudflare.com/ips-$v; echo; done | awk 'NF {print "RemoteIPTrustedProxy " $1}'
} | sudo tee /etc/apache2/cloudflare-ips.conf
```

**The site.**

```bash
sudo tee /etc/apache2/sites-available/chiyadate.conf > /dev/null <<'EOF'
<VirtualHost *:80>
    ServerName chiya.fantasynepal.online
    Redirect permanent / https://chiya.fantasynepal.online/
</VirtualHost>

<VirtualHost *:443>
    ServerName chiya.fantasynepal.online
    DocumentRoot /var/www/chiyadate/backend/public

    SSLEngine on
    SSLCertificateFile /etc/ssl/certs/chiyadate.pem
    SSLCertificateKeyFile /etc/ssl/private/chiyadate.key

    Include /etc/apache2/cloudflare-ips.conf

    <Directory /var/www/chiyadate/backend/public>
        Options FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>

    <FilesMatch "\.php$">
        SetHandler "proxy:unix:/run/php/chiyadate.sock|fcgi://chiyadate"
    </FilesMatch>

    Header always set X-Content-Type-Options "nosniff"
    ErrorLog ${APACHE_LOG_DIR}/chiyadate-error.log
    CustomLog ${APACHE_LOG_DIR}/chiyadate-access.log combined
</VirtualHost>
EOF

sudo a2enmod rewrite ssl headers proxy_fcgi remoteip
sudo a2ensite chiyadate
sudo apache2ctl configtest && sudo systemctl restart apache2
```

If a firewall is on: `sudo ufw allow 'Apache Full'`.

## 8. Queue and schedule

```bash
sudo tee /etc/systemd/system/chiya-queue.service > /dev/null <<'EOF'
[Unit]
Description=Chiya Date queue (push messages)
After=network.target mysql.service

[Service]
User=www-data
WorkingDirectory=/var/www/chiyadate/backend
ExecStart=/usr/bin/php8.4 artisan queue:work --max-time=3600
Restart=always
RestartSec=3
TimeoutStopSec=930

[Install]
WantedBy=multi-user.target
EOF
sudo systemctl daemon-reload
sudo systemctl enable --now chiya-queue

echo '* * * * * www-data cd /var/www/chiyadate/backend && php8.4 artisan schedule:run > /dev/null 2>&1' | sudo tee /etc/cron.d/chiyadate
```

## 9. Check that it works

```bash
curl -I https://chiya.fantasynepal.online/up                                          # 200
curl -s https://chiya.fantasynepal.online/api/v1/catalogue | head -c 200              # JSON
systemctl is-active apache2 php8.4-fpm mysql photo-check chiya-queue                  # active, five times
```

Then open `https://chiya.fantasynepal.online/admin`, sign in, and look at **Photo review** (is the photo check on the right healthy?) and **Notifications** (is Firebase connected?).

## Before real people use it

- **Google sign-in is not checked by the server.** Anyone who sends somebody's email to the API is signed in as that person. Check the Firebase ID token in `GoogleSignInService` first. Until then, use the site only for testing.
- Remove the demo data: `art chiya:clear-demo`.
- Back up every day, and keep a copy on another machine: the database (`sudo mysqldump --single-transaction chiya_date`), `backend/storage/app` and both `.env` files.

## Update to a new version

```bash
cd /var/www/chiyadate/backend
art() { sudo -u www-data php8.4 artisan "$@"; }

art down
git pull
php8.4 /usr/local/bin/composer install --no-dev
npm ci && npm run build
art migrate --force
art optimize
art queue:restart
sudo systemctl reload php8.4-fpm
../photo-check/.venv/bin/pip install -r ../photo-check/requirements.txt
sudo systemctl restart photo-check
art up
```

After every change in `backend/.env`: `art optimize && art queue:restart`.

## When something is wrong

| Problem | Look here |
| --- | --- |
| Error 500 | `backend/storage/logs`, `/var/log/apache2/chiyadate-error.log` |
| Error 503 | `systemctl status php8.4-fpm`, or the site is still down: `art up` |
| Error 521 or 526 from Cloudflare | Apache does not run, or the certificate is wrong |
| Another site opens | `sudo apache2ctl -S`: is `chiya.fantasynepal.online` listed on port 443? Is the DNS address right? |
| Profile photos are missing | See below |
| Photos always wait for an admin | `journalctl -u photo-check -n 50`; is the key the same in both `.env` files? |
| No push messages | `journalctl -u chiya-queue -n 50`, `art queue:failed` |

**Profile photos are missing.** Uploads are stored in `backend/storage/app/public/profiles`. Make that folder writable for the web server, and make `public/storage` a link, not a copied folder:

```bash
cd /var/www/chiyadate/backend
ls -ld public/storage storage/app/public/profiles      # the first line must start with "l" and show an arrow
sudo chown -R www-data:www-data storage/app/public && sudo chmod -R ug+rwX storage/app/public
[ -L public/storage ] || { mv public/storage ~/old-public-storage 2>/dev/null; php8.4 artisan storage:link; }
sudo -u www-data test -w storage/app/public/profiles && echo "writable"
```

A photo that was never saved cannot come back: that person has to choose it again.
