#!/bin/sh
# Demo start: database, wp-config.php, WordPress install, WPML, demo accounts and
# content, then Apache. Safe to run on every start (each step checks what's there).
set -e
cd /var/www/html
WP="wp --allow-root --path=/var/www/html"

# Railway's MySQL service exposes its connection as separate variables.
if [ -z "$DATABASE_URL" ] && [ -n "$MYSQLHOST" ]; then
    export DATABASE_URL="mysql://${MYSQLUSER:-root}:${MYSQLPASSWORD:-}@${MYSQLHOST}:${MYSQLPORT:-3306}/${MYSQLDATABASE:-wordpress}"
fi
if [ -z "$DATABASE_URL" ]; then
    echo "DATABASE_URL (or MYSQLHOST etc.) is not set" >&2
    exit 1
fi
if [ -z "$DEMO_ADMIN_EMAIL" ] || [ -z "$DEMO_ADMIN_PASSWORD" ]; then
    echo "DEMO_ADMIN_EMAIL and DEMO_ADMIN_PASSWORD must be set" >&2
    exit 1
fi

# Split the URL with PHP (handles URL-encoded passwords).
eval "$(php -r '
$u = parse_url(getenv("DATABASE_URL"));
$db = getenv("WORDPRESS_DB_NAME") ?: ltrim($u["path"] ?? "", "/") ?: "wordpress";
foreach (["DB_HOST" => ($u["host"] ?? "") . ":" . ($u["port"] ?? 3306), "DB_USER" => urldecode($u["user"] ?? ""), "DB_PASS" => urldecode($u["pass"] ?? ""), "DB_NAME" => $db] as $k => $v) {
    echo $k, "=", escapeshellarg($v), "\n";
}')"

# Apache's "Listen" uses the PORT variable; it must be visible to Apache.
echo "export PORT=${PORT:-8080}" >> /etc/apache2/envvars

echo "Waiting for the database..."
i=0
until php -r '$u = parse_url(getenv("DATABASE_URL")); new PDO(sprintf("mysql:host=%s;port=%d", $u["host"], $u["port"] ?? 3306), urldecode($u["user"] ?? ""), urldecode($u["pass"] ?? ""));' >/dev/null 2>&1; do
    i=$((i + 1))
    if [ "$i" -ge 60 ]; then
        echo "Database not reachable after 120 s" >&2
        exit 1
    fi
    sleep 2
done
# Several demos share one MySQL server: each gets its own database.
DB_NAME="$DB_NAME" php -r '$u = parse_url(getenv("DATABASE_URL")); $p = new PDO(sprintf("mysql:host=%s;port=%d", $u["host"], $u["port"] ?? 3306), urldecode($u["user"] ?? ""), urldecode($u["pass"] ?? "")); $p->exec("CREATE DATABASE IF NOT EXISTS `" . str_replace("`", "", getenv("DB_NAME")) . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");'

# wp-config.php is rebuilt on every start from the variables. The salts are derived from
# DATABASE_URL so logins survive redeploys (override with WORDPRESS_SALT).
rm -f wp-config.php
$WP config create --dbname="$DB_NAME" --dbuser="$DB_USER" --dbpass="$DB_PASS" --dbhost="$DB_HOST" \
    --skip-check --skip-salts --extra-php <<'PHP'
require '/usr/local/share/wordpress-demo/wp-config-extra.php';
PHP
SALT_SEED="${WORDPRESS_SALT:-$DATABASE_URL}"
for key in AUTH_KEY SECURE_AUTH_KEY LOGGED_IN_KEY NONCE_KEY AUTH_SALT SECURE_AUTH_SALT LOGGED_IN_SALT NONCE_SALT; do
    $WP config set "$key" "$(printf '%s:%s' "$SALT_SEED" "$key" | sha256sum | cut -d' ' -f1)" --quiet
done

SITE_URL="${DEMO_SITE_URL:-}"
[ -z "$SITE_URL" ] && [ -n "$RAILWAY_PUBLIC_DOMAIN" ] && SITE_URL="https://$RAILWAY_PUBLIC_DOMAIN"
[ -z "$SITE_URL" ] && SITE_URL="http://localhost:${PORT:-8080}"

if ! $WP core is-installed 2>/dev/null; then
    # The admin is created here from DEMO_ADMIN_* (setup.php then leaves it unchanged).
    $WP core install --url="$SITE_URL" --title="Supertext Demo (WordPress + WPML)" \
        --admin_user=admin --admin_email="$DEMO_ADMIN_EMAIL" --admin_password="$DEMO_ADMIN_PASSWORD" --skip-email --quiet
fi
$WP option update siteurl "$SITE_URL" --quiet
$WP option update home "$SITE_URL" --quiet

# Pretty permalinks (WPML puts the language in the URL).
$WP rewrite structure '/%postname%/' --quiet
cat > .htaccess <<'HT'
# BEGIN WordPress
<IfModule mod_rewrite.c>
RewriteEngine On
RewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]
RewriteBase /
RewriteRule ^index\.php$ - [L]
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule . /index.php [L]
</IfModule>
# END WordPress
HT

# Commercial plugins from private URLs (not on wordpress.org). A file in a private GitHub
# repository (e.g. supertext/integrations-demo-assets) needs WPML_ZIP_TOKEN, a read-only
# token; the URL is then the API URL https://api.github.com/repos/<owner>/<repo>/contents/<path>.
#   WPML_ZIP_URL   "WPML Multilingual CMS" (sitepress-multilingual-cms). Without it the
#                  plugin shows its "requires WPML" notice.
#   ACF_ZIP_URL    "Advanced Custom Fields PRO" (advanced-custom-fields-pro), optional:
#                  the demo's ACF block page.
#   ACFML_ZIP_URL  "Advanced Custom Fields Multilingual" (acfml), optional.
#   WPML_ST_ZIP_URL       "WPML String Translation" (wpml-string-translation), optional:
#                         Supertext → String translations.
#   WPML_WPFORMS_ZIP_URL  "WPForms Multilingual" (wpml-wpforms), optional: with it, WPForms
#                         Lite (wordpress.org) and the demo's newsletter form.
install_zip() { # variable-name plugin-folder label
    url=$(printenv "$1" || true)
    if [ -z "$url" ] || [ -d "wp-content/plugins/$2" ]; then
        return 0
    fi
    echo "Installing $3..."
    if [ -n "$WPML_ZIP_TOKEN" ]; then
        set -- "$@" -H "Authorization: Bearer $WPML_ZIP_TOKEN" -H "Accept: application/vnd.github.raw"
    fi
    label=$3
    shift 3
    if curl -fsSL "$@" -o /tmp/plugin.zip "$url"; then
        unzip -q -o /tmp/plugin.zip -d wp-content/plugins && rm -f /tmp/plugin.zip
    else
        echo "Could not download $label, running without it" >&2
    fi
}
install_zip WPML_ZIP_URL sitepress-multilingual-cms WPML
install_zip ACF_ZIP_URL advanced-custom-fields-pro "ACF PRO"
install_zip ACFML_ZIP_URL acfml "ACF Multilingual"
install_zip WPML_ST_ZIP_URL wpml-string-translation "WPML String Translation"
install_zip WPML_WPFORMS_ZIP_URL wpml-wpforms "WPForms Multilingual"
if [ -d wp-content/plugins/wpml-wpforms ] && [ ! -d wp-content/plugins/wpforms-lite ]; then
    $WP plugin install wpforms-lite --quiet || echo "Could not install WPForms Lite, running without it" >&2
fi
for plugin in sitepress-multilingual-cms wpml-string-translation advanced-custom-fields-pro acfml wpforms-lite wpml-wpforms; do
    if [ -d "wp-content/plugins/$plugin" ]; then
        $WP plugin activate "$plugin" --quiet
    fi
done
# DEMO_SKIP_PLUGIN=1: a site without this plugin, for the install movie (tests/e2e/movie-install.mjs).
if [ "${DEMO_SKIP_PLUGIN:-0}" = "1" ]; then
    rm -rf wp-content/plugins/supertext-wpml
else
    $WP plugin activate supertext-wpml --quiet
fi

# Languages, accounts, settings and sample content.
$WP eval-file /usr/local/share/wordpress-demo/setup.php
# A new request: WPML String Translation only runs once WPML is set up, and its string packages
# only in admin, REST and cron requests, so this one runs as cron (see setup-forms.php).
$WP --exec='define( "DOING_CRON", true );' eval-file /usr/local/share/wordpress-demo/setup-forms.php

# Language packs for the back end in the demo languages (best effort, needs internet).
for locale in de_DE fr_FR it_IT; do
    $WP language core install "$locale" --quiet 2>/dev/null || true
done

chown -R www-data:www-data /var/www/html

# Exactly one Apache MPM: mod_php needs prefork. On some hosts (Railway) another MPM
# ends up enabled, and Apache refuses to start with "More than one MPM loaded".
rm -f /etc/apache2/mods-enabled/mpm_event.* /etc/apache2/mods-enabled/mpm_worker.*
[ -e /etc/apache2/mods-enabled/mpm_prefork.load ] || a2enmod -q mpm_prefork

# Apache's own redirects use the public address (apache.conf).
echo "export APACHE_SERVER_NAME=$SITE_URL" >> /etc/apache2/envvars

echo "WordPress demo ready at $SITE_URL"
exec apache2-foreground
