#!/bin/sh
set -e

PORT="${PORT:-8080}"
export APACHE_RUN_PORT="${PORT}"

cat <<EOF >/etc/apache2/ports.conf
Listen ${PORT}
<IfModule ssl_module>
    Listen 443
</IfModule>
<IfModule mod_gnutls.c>
    Listen 443
</IfModule>
EOF

for site_conf in /etc/apache2/sites-available/*.conf; do
    if [ -f "$site_conf" ]; then
        sed -ri "s/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/g" "$site_conf"
    fi
done

exec apache2-foreground "$@"
