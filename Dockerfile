FROM php:8.3-fpm

# Install system dependencies
RUN apt-get update && apt-get install -y \
    git \
    curl \
    libpng-dev \
    libonig-dev \
    libxml2-dev \
    libpq-dev \
    libzip-dev \
    zip \
    unzip \
    supervisor \
    nginx \
    libicu-dev

# Clear cache
RUN apt-get clean && rm -rf /var/lib/apt/lists/*

# Install PHP extensions
RUN docker-php-ext-install pdo pdo_pgsql pgsql mbstring exif pcntl bcmath gd zip intl

# Install Redis extension
RUN pecl install redis && docker-php-ext-enable redis

# Set working directory
WORKDIR /var/www

# Copy composer files and install dependencies
COPY composer.json composer.lock ./
RUN curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer
RUN composer install --no-scripts --no-autoloader

# Copy application code
COPY . .

# Generate optimized autoloader
RUN composer dump-autoload --optimize

# Create necessary directories with proper permissions
RUN mkdir -p /var/www/storage/logs \
    /var/www/storage/framework/cache \
    /var/www/storage/framework/sessions \
    /var/www/storage/framework/views \
    /var/run/php \
    /var/log/supervisor

# Set permissions
RUN chmod -R 775 /var/www/storage \
    /var/www/bootstrap/cache \
    /var/run/php \
    /var/log/supervisor

# Configure Nginx
COPY docker/nginx/app.conf /etc/nginx/sites-available/default
RUN ln -sf /dev/stdout /var/log/nginx/access.log \
    && ln -sf /dev/stderr /var/log/nginx/error.log

# Configure PHP-FPM
COPY docker/php/php.ini /usr/local/etc/php/conf.d/custom.ini
COPY docker/php/www.conf /usr/local/etc/php-fpm.d/www.conf

# Configure Supervisor
COPY docker/supervisor/supervisord.conf /etc/supervisor/conf.d/supervisord.conf

# Create necessary directories for supervisor
RUN mkdir -p /var/run/supervisor /var/log/supervisor \
    && chmod 755 /var/run/supervisor

RUN chown -R www-data:www-data /var/www/storage /var/www/bootstrap/cache \
    && chmod -R 775 /var/www/storage /var/www/bootstrap/cache

# Set up startup script for handling environment variables
RUN echo '#!/bin/bash\n\
# Generate environment file if it doesn'\''t exist\n\
if [ ! -f /var/www/.env ]; then\n\
  if [ -f /var/www/.env.external ]; then\n\
    cp /var/www/.env.external /var/www/.env\n\
  elif [ -f /var/www/.env.example ]; then\n\
    cp /var/www/.env.example /var/www/.env\n\
  fi\n\
fi\n\
\n\
# Clear config cache and set up storage link\n\
php artisan config:clear\n\
php artisan storage:link || true\n\
\n\
# Optimize for production if not in development mode\n\
if [ "$APP_ENV" != "development" ] && [ "$APP_ENV" != "local" ]; then\n\
  php artisan config:cache\n\
  php artisan route:cache\n\
fi\n\
\n\
# Start supervisor\n\
exec /usr/bin/supervisord -c /etc/supervisor/conf.d/supervisord.conf\n\
' > /var/www/docker-entrypoint.sh \
&& chmod +x /var/www/docker-entrypoint.sh

# Expose port 80
EXPOSE 80

# Start services
CMD ["/var/www/docker-entrypoint.sh"]
