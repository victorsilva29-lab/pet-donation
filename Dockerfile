FROM php:8.5-apache-bookworm

RUN apt-get update && apt-get install -y --no-install-recommends unzip \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
WORKDIR /var/www/html
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction
COPY app ./app
COPY bootstrap ./bootstrap
COPY config ./config
COPY database/migrations ./database/migrations
COPY public ./public
COPY resources ./resources
COPY routes ./routes
COPY artisan ./artisan
RUN mkdir -p storage/app/public storage/app/private storage/framework/cache/data \
    storage/framework/sessions storage/framework/views storage/logs \
    && rm -f bootstrap/cache/*.php \
    && composer dump-autoload --no-dev --optimize --no-interaction \
    && ln -s /var/www/html/storage/app/public public/storage \
    && chown -R www-data:www-data storage bootstrap/cache /var/run/apache2 /var/lock/apache2 \
    && printf 'Listen 8080\n' > /etc/apache2/ports.conf \
    && printf '<VirtualHost *:8080>\nDocumentRoot /var/www/html/public\n<Directory /var/www/html/public>\nAllowOverride All\nRequire all granted\nOptions -Indexes\n</Directory>\n<Directory /var/www/html/storage/app/public>\nAllowOverride None\nOptions -ExecCGI -Indexes\nphp_admin_flag engine Off\n<FilesMatch "\\.(php[0-9]*|phtml|phar|cgi|pl|sh|htaccess)$">\nRequire all denied\n</FilesMatch>\n</Directory>\n<LocationMatch "^/storage/.*[.](?i:php[0-9]*|phtml|phar|cgi|pl|sh|htaccess)(/|$)">\nRequire all denied\n</LocationMatch>\nHeader always set X-Content-Type-Options "nosniff"\nHeader always set X-Frame-Options "SAMEORIGIN"\nHeader always set Referrer-Policy "strict-origin-when-cross-origin"\nErrorLog /proc/self/fd/2\nCustomLog /proc/self/fd/1 combined\n</VirtualHost>\n' > /etc/apache2/sites-available/000-default.conf \
    && printf 'ServerTokens Prod\nServerSignature Off\n<IfModule mpm_prefork_module>\nStartServers 1\nMinSpareServers 1\nMaxSpareServers 2\nMaxRequestWorkers 4\nMaxConnectionsPerChild 500\n</IfModule>\n' > /etc/apache2/conf-available/pet-donation.conf \
    && a2enconf pet-donation \
    && printf 'upload_max_filesize=500M\npost_max_size=550M\nmemory_limit=192M\nmax_execution_time=180\nexpose_php=Off\nopcache.enable=1\n' > /usr/local/etc/php/conf.d/pet-donation.ini

USER www-data
EXPOSE 8080
CMD ["apache2-foreground"]
