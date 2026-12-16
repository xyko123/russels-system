FROM php:8.2-apache

# Install PDO MySQL extension and CA certificates (for TiDB Cloud TLS)
RUN apt-get update \
    && apt-get install -y --no-install-recommends ca-certificates \
    && docker-php-ext-install pdo pdo_mysql mysqli \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/*

# Configure Apache to listen on Render's $PORT (defaults to 8080)
ENV PORT=8080
RUN sed -i 's/80/${PORT}/g' /etc/apache2/sites-available/000-default.conf /etc/apache2/ports.conf

WORKDIR /var/www/html
COPY . /var/www/html/

# Remove unnecessary dev/deploy artifacts from the web root
RUN rm -rf /var/www/html/deploy /var/www/html/study-notepad-app /var/www/html/.git \
    && chown -R www-data:www-data /var/www/html

EXPOSE 8080
CMD ["apache2-foreground"]
