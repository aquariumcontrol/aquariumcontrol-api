# Use the official PHP image with Apache
FROM php:8.2-apache

# Install the mysqli extension for database connection
RUN docker-php-ext-install mysqli && docker-php-ext-enable mysqli

# Enable Apache mod_rewrite (often useful for APIs)
RUN a2enmod rewrite
