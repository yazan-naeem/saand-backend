# استخدام صورة PHP 8.2 الرسمية مع سيرفر Apache
FROM php:8.2-apache

# 1. تثبيت الاعتماديات الأساسية ومكتبات libpq-dev لدعم PostgreSQL
RUN apt-get update && apt-get install -y \
    git \
    curl \
    libpng-dev \
    libonig-dev \
    libxml2-dev \
    libzip-dev \
    libpq-dev \
    zip \
    unzip \
    && docker-php-ext-install pdo_pgsql pgsql pdo_mysql mbstring exif pcntl bcmath gd zip opcache \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

# 2. تفعيل ميزة mod_rewrite في Apache لتوجيه المسارات
RUN a2enmod rewrite

# 3. توجيه مسار خادم Apache ليقرأ من مجلد public الخاص بلارافيل
ENV APACHE_DOCUMENT_ROOT /var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf
RUN sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf

# السماح لملفات .htaccess بالعمل
RUN sed -i '/<Directory \/var\/www\/html\/public>/,/<\/Directory>/ s/AllowOverride None/AllowOverride All/' /etc/apache2/apache2.conf || true

# 4. تثبيت Composer الرسمي
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# 5. تحديد مجلد العمل
WORKDIR /var/www/html

# 6. نسخ ملفات المشروع بالكامل
COPY . /var/www/html

# 7. تثبيت مكتبات لارافيل الخاصة بالإنتاج
RUN composer install --no-dev --optimize-autoloader --no-interaction

# 8. ضبط صلاحيات التخزين والكاش
RUN chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache \
    && chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache

# 9. نسخ سكربت التشغيل، وحذف نهايات أسطر ويندوز (CRLF -> LF)، وتفعيله
COPY docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh
RUN sed -i 's/\r$//' /usr/local/bin/docker-entrypoint.sh \
    && chmod +x /usr/local/bin/docker-entrypoint.sh

# 10. تشغيل السكربت عبر مفسر bash مباشرة لتفادي خطأ exec format error
ENTRYPOINT ["/bin/bash", "/usr/local/bin/docker-entrypoint.sh"]
