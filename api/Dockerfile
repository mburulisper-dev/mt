FROM php:8.1-apache

WORKDIR /var/www/html

# Enable mod_rewrite for API routing
RUN a2enmod rewrite

# Copy your PHP files
COPY . .

# Set permissions
RUN chown -R www-data:www-data /var/www/html

EXPOSE 80

CMD ["apache2-foreground"]
