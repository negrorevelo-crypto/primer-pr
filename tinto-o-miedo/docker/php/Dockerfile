FROM php:8.4-apache
RUN docker-php-ext-install pdo_mysql \
 && a2enmod rewrite headers \
 && sed -ri 's!/var/www/html!/var/www/tinto/public!g' /etc/apache2/sites-available/000-default.conf \
 && printf '<Directory /var/www/tinto/public>\n  AllowOverride All\n  Require all granted\n</Directory>\n' > /etc/apache2/conf-available/tinto.conf \
 && a2enconf tinto
COPY docker/php/php.ini /usr/local/etc/php/conf.d/app.ini
WORKDIR /var/www/tinto
