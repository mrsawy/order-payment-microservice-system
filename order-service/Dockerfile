FROM php:8.2-cli

# Install system dependencies
RUN apt-get update && apt-get install -y \
    git \
    curl \
    libpng-dev \
    libonig-dev \
    libxml2-dev \
    zip \
    unzip \
    sqlite3 \
    libsqlite3-dev \
    && docker-php-ext-install pdo_mysql pdo_sqlite mbstring exif pcntl bcmath gd sockets \
    && docker-php-ext-enable sockets \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

# Install Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Install RabbitMQ extension dependencies
RUN apt-get update && apt-get install -y \
    librabbitmq-dev \
    && pecl install amqp \
    && docker-php-ext-enable amqp \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

# Verify sockets extension is installed
RUN php -m | grep -i sockets || (echo "Sockets extension not found!" && exit 1)

# Set working directory
WORKDIR /var/www/html

# Expose port 8001
EXPOSE 8001

# Default command
CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8001"]
