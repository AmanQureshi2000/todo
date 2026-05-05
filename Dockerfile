# Use PHP 8.2 with Apache and PostgreSQL support
FROM php:8.2-apache

# Install PostgreSQL PDO driver and other dependencies
RUN apt-get update && apt-get install -y \
    libpq-dev \
    && docker-php-ext-install pdo_pgsql pgsql \
    && a2enmod rewrite

# Enable PHP error logging
RUN echo "error_log = /dev/stderr" >> /usr/local/etc/php/conf.d/error-logging.ini

# Set working directory
WORKDIR /var/www/html

# Copy application files
COPY . /var/www/html/

# Set proper permissions
RUN chown -R www-data:www-data /var/www/html \
    && chmod -R 755 /var/www/html

# Configure Apache to serve from the current directory
RUN echo "ServerName localhost" >> /etc/apache2/apache2.conf

# Expose port 8080 for Render
EXPOSE 8080

# Update Apache port configuration
RUN sed -i 's/80/8080/g' /etc/apache2/ports.conf
RUN sed -i 's/:80/:8080/g' /etc/apache2/sites-available/000-default.conf

# Start Apache
CMD ["apache2-foreground"]