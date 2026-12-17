# MCP Tools 开发容器 - 基于 Apache + PHP 8.4
FROM php:8.4-apache


# 设置工作目录
WORKDIR /var/www/html

# 配置国内镜像加速器 + 安装系统依赖（合并为单层，提高缓存效率）
RUN sed -i 's/deb.debian.org/mirrors.aliyun.com/g' /etc/apt/sources.list.d/debian.sources && \
    sed -i 's/security.debian.org/mirrors.aliyun.com/g' /etc/apt/sources.list.d/debian.sources && \
    apt-get update && \
    apt-get install -y --no-install-recommends \
        git curl libpng-dev libonig-dev libxml2-dev libzip-dev \
        zip unzip sqlite3 libsqlite3-dev libicu-dev icu-devtools && \
    rm -rf /var/lib/apt/lists/*


# 安装 PHP 扩展（合并为单层）
RUN docker-php-ext-install \
    pdo pdo_sqlite pdo_mysql mbstring exif pcntl bcmath gd zip sockets intl opcache

# 写入 PHP 配置（简化为单层）
RUN echo '; PHP Docker configuration' > /usr/local/etc/php/conf.d/custom.ini && \
    echo 'max_execution_time=600' >> /usr/local/etc/php/conf.d/custom.ini && \
    echo 'max_input_time=600' >> /usr/local/etc/php/conf.d/custom.ini && \
    echo 'default_socket_timeout=600' >> /usr/local/etc/php/conf.d/custom.ini && \
    echo 'memory_limit=1024M' >> /usr/local/etc/php/conf.d/custom.ini && \
    echo 'display_errors=Off' >> /usr/local/etc/php/conf.d/custom.ini && \
    echo 'log_errors=On' >> /usr/local/etc/php/conf.d/custom.ini && \
    echo 'error_log=/var/log/php_errors.log' >> /usr/local/etc/php/conf.d/custom.ini && \
    echo 'upload_max_filesize=64M' >> /usr/local/etc/php/conf.d/custom.ini && \
    echo 'post_max_size=64M' >> /usr/local/etc/php/conf.d/custom.ini && \
    echo 'opcache.enable=1' >> /usr/local/etc/php/conf.d/custom.ini && \
    echo 'opcache.memory_consumption=128' >> /usr/local/etc/php/conf.d/custom.ini && \
    echo 'opcache.interned_strings_buffer=8' >> /usr/local/etc/php/conf.d/custom.ini && \
    echo 'opcache.max_accelerated_files=4000' >> /usr/local/etc/php/conf.d/custom.ini && \
    echo 'opcache.revalidate_freq=60' >> /usr/local/etc/php/conf.d/custom.ini && \
    echo 'date.timezone="Asia/Shanghai"' >> /usr/local/etc/php/conf.d/custom.ini

# 启用 Apache 模块
RUN a2enmod rewrite headers

# 安装 Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# 配置 Apache VirtualHost
RUN echo '<VirtualHost *:80>\n\
    DocumentRoot /var/www/html/public\n\
    <Directory /var/www/html/public>\n\
        AllowOverride All\n\
        Require all granted\n\
    </Directory>\n\
</VirtualHost>' > /etc/apache2/sites-available/000-default.conf

# 安装 Node.js（往前移动，提高缓存稳定性）
RUN apt-get update && \
    apt-get install -y --no-install-recommends nodejs npm && \
    rm -rf /var/lib/apt/lists/*

# 先复制 composer 文件，利用 Docker 层缓存
COPY composer.json composer.lock ./

# 安装 PHP 依赖（只有 composer.json/lock 变化时才会重新执行）
RUN composer install --no-dev --optimize-autoloader --no-interaction --no-progress --no-scripts

# 复制项目代码（root 启动 Apache，www-data 处理 PHP）
COPY --chown=www-data:www-data . /var/www/html

# 确保 www-data 用户权限（合并为单层）
RUN mkdir -p /var/www/html/storage/app/public /var/www/html/storage/app/http_files \
             /var/www/html/storage/database \
             /var/www/html/storage/framework/cache/data \
             /var/www/html/storage/framework/sessions /var/www/html/storage/framework/testing \
             /var/www/html/storage/framework/views /var/www/html/storage/logs \
             /var/www/html/bootstrap/cache && \
    chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache

    
# 接收 Gitea Actions 传递的构建参数
ARG BUILD_TIME
ARG BUILD_BRANCH
ARG BUILD_COMMIT
ARG BUILD_RUNNER

# 存储构建信息到镜像标签（可追溯来源）
# 注意：容器以 root 启动 Apache，但 PHP 代码由 www-data 用户执行
LABEL build.time="${BUILD_TIME}" \
      build.branch="${BUILD_BRANCH}" \
      build.commit="${BUILD_COMMIT}" \
      build.runner="${BUILD_RUNNER}"

# 保持简洁，不运行杂七杂八的
