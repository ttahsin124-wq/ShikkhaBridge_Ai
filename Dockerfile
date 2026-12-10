# ShikkhaBridge on Railway (or any Docker host): PHP 8.2 + Apache, web root = public/.
# Settings come from environment variables: see docs/DEPLOY_RAILWAY.md.
FROM php:8.2-apache

RUN docker-php-ext-install pdo_mysql \
 && a2enmod rewrite \
 && sed -ri 's!DocumentRoot /var/www/html!DocumentRoot /var/www/html/public!' /etc/apache2/sites-available/000-default.conf \
 && printf '<Directory /var/www/html/public>\n  Options -Indexes +FollowSymLinks\n  AllowOverride All\n  Require all granted\n</Directory>\n' > /etc/apache2/conf-available/shikkhabridge.conf \
 && a2enconf shikkhabridge

# access log lives in docker/apache-logs.conf (hides MCP connector keys); drop the default per-site and other-vhosts logs
COPY docker/apache-logs.conf /etc/apache2/conf-available/apache-logs.conf
RUN sed -i '/CustomLog/d' /etc/apache2/sites-available/000-default.conf  && (a2disconf other-vhosts-access-log || true)  && a2enconf apache-logs

COPY docker/php.ini /usr/local/etc/php/conf.d/shikkhabridge.ini
COPY . /var/www/html
RUN sed -i 's/\r$//' /var/www/html/docker/start.sh && chmod +x /var/www/html/docker/start.sh

CMD ["/var/www/html/docker/start.sh"]
