FROM php:8.2-apache

# Instalar extensiones necesarias para SQLite y PDO
RUN apt-get update && apt-get install -y \
    libsqlite3-dev \
    && docker-php-ext-install pdo pdo_sqlite \
    && rm -rf /var/lib/apt/lists/*

# Habilitar mod_rewrite (por si se agregan URLs amigables en el futuro)
RUN a2enmod rewrite

# Copiar todos los archivos de la app al directorio web
COPY . /var/www/html/

# Crear el directorio data/ con permisos de escritura para SQLite
RUN mkdir -p /var/www/html/data \
    && chown -R www-data:www-data /var/www/html \
    && chmod -R 755 /var/www/html \
    && chmod -R 777 /var/www/html/data

EXPOSE 80
