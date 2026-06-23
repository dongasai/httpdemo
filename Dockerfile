# MCP Tools 开发容器 - 基于 Apache + PHP 8.4
FROM php:8.4-apache

# 接收 Gitea Actions 传递的构建参数
ARG BUILD_TIME
ARG BUILD_BRANCH
ARG BUILD_COMMIT
ARG BUILD_RUNNER

# 设置工作目录
WORKDIR /var/www/html

#配置国内镜像加速器
RUN echo "🔧 配置国内镜像加速器..." && \
    # 替换 apt 源为阿里云镜像
    sed -i 's/deb.debian.org/mirrors.aliyun.com/g' /etc/apt/sources.list.d/debian.sources && \
    sed -i 's/security.debian.org/mirrors.aliyun.com/g' /etc/apt/sources.list.d/debian.sources && \
    echo "✅ APT 源已切换为阿里云镜像"
# 分多步骤进行，增强缓存，减少重复构建
# 安装系统依赖 (仅必需的)
RUN apt-get update
RUN apt-get install -y \
    git \
    curl \
    libpng-dev \
    libonig-dev \
    libxml2-dev \
    libzip-dev \
    zip \
    unzip \
    sqlite3 \
    libsqlite3-dev \
    libzip-dev \
    libicu-dev \
    icu-devtools


# 安装 PHP 扩展 (仅必需的)
RUN docker-php-ext-install \
    pdo \
    pdo_sqlite \
    pdo_mysql \
    mbstring \
    exif \
    pcntl \
    bcmath \
    gd \
    zip \
    sockets \
    zip \
    intl \
    opcache

# 直接插入 PHP 配置（Docker 环境专用配置）
RUN echo "📝 写入 PHP 自定义配置..." && \
    echo "; PHP configuration for Docker environment" > /usr/local/etc/php/conf.d/custom.ini && \
    echo "; Custom settings for request timeout (10 minutes)" >> /usr/local/etc/php/conf.d/custom.ini && \
    echo "" >> /usr/local/etc/php/conf.d/custom.ini && \
    echo "; Maximum execution time of each script, in seconds" >> /usr/local/etc/php/conf.d/custom.ini && \
    echo "max_execution_time = 600" >> /usr/local/etc/php/conf.d/custom.ini && \
    echo "" >> /usr/local/etc/php/conf.d/custom.ini && \
    echo "; Maximum time in seconds a script is allowed to parse input data" >> /usr/local/etc/php/conf.d/custom.ini && \
    echo "max_input_time = 600" >> /usr/local/etc/php/conf.d/custom.ini && \
    echo "" >> /usr/local/etc/php/conf.d/custom.ini && \
    echo "; Default timeout for socket based streams" >> /usr/local/etc/php/conf.d/custom.ini && \
    echo "default_socket_timeout = 600" >> /usr/local/etc/php/conf.d/custom.ini && \
    echo "" >> /usr/local/etc/php/conf.d/custom.ini && \
    echo "; Maximum amount of memory a script may consume" >> /usr/local/etc/php/conf.d/custom.ini && \
    echo "memory_limit = 1024M" >> /usr/local/etc/php/conf.d/custom.ini && \
    echo "" >> /usr/local/etc/php/conf.d/custom.ini && \
    echo "; Error handling and logging" >> /usr/local/etc/php/conf.d/custom.ini && \
    echo "display_errors = Off" >> /usr/local/etc/php/conf.d/custom.ini && \
    echo "log_errors = On" >> /usr/local/etc/php/conf.d/custom.ini && \
    echo "error_log = /var/log/php_errors.log" >> /usr/local/etc/php/conf.d/custom.ini && \
    echo "" >> /usr/local/etc/php/conf.d/custom.ini && \
    echo "; File upload settings" >> /usr/local/etc/php/conf.d/custom.ini && \
    echo "upload_max_filesize = 64M" >> /usr/local/etc/php/conf.d/custom.ini && \
    echo "post_max_size = 64M" >> /usr/local/etc/php/conf.d/custom.ini && \
    echo "" >> /usr/local/etc/php/conf.d/custom.ini && \
    echo "; OPcache configuration for production" >> /usr/local/etc/php/conf.d/custom.ini && \
    echo "opcache.enable = 1" >> /usr/local/etc/php/conf.d/custom.ini && \
    echo "opcache.memory_consumption = 128" >> /usr/local/etc/php/conf.d/custom.ini && \
    echo "opcache.interned_strings_buffer = 8" >> /usr/local/etc/php/conf.d/custom.ini && \
    echo "opcache.max_accelerated_files = 4000" >> /usr/local/etc/php/conf.d/custom.ini && \
    echo "opcache.revalidate_freq = 60" >> /usr/local/etc/php/conf.d/custom.ini && \
    echo "opcache.fast_shutdown = 1" >> /usr/local/etc/php/conf.d/custom.ini && \
    echo "" >> /usr/local/etc/php/conf.d/custom.ini && \
    echo "; Other recommended settings" >> /usr/local/etc/php/conf.d/custom.ini && \
    echo "date.timezone = \"Asia/Shanghai\"" >> /usr/local/etc/php/conf.d/custom.ini && \
    echo "session.save_handler = files" >> /usr/local/etc/php/conf.d/custom.ini && \
    echo "session.save_path = \"/tmp\"" >> /usr/local/etc/php/conf.d/custom.ini && \
    echo "✅ PHP 配置写入完成"

# 启用 Apache 模块
RUN a2enmod rewrite headers

# 安装 Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# 配置 Apache 使用 php 用户运行
RUN echo '<VirtualHost *:80>\n\
    DocumentRoot /var/www/html/public\n\
    <Directory /var/www/html/public>\n\
        AllowOverride All\n\
        Require all granted\n\
    </Directory>\n\
</VirtualHost>' > /etc/apache2/sites-available/000-default.conf && \
    sed -i 's/\${APACHE_RUN_USER:=www-data}/\${APACHE_RUN_USER:=php}/g' /etc/apache2/envvars && \
    sed -i 's/\${APACHE_RUN_GROUP:=www-data}/\${APACHE_RUN_GROUP:=php}/g' /etc/apache2/envvars

#创建 php 用户和用户组
RUN echo "📝 创建 php 用户..." && \
    groupadd -r -g 1000 php && \
    useradd -r -u 1000 -g php -s /bin/bash -d /home/php php && \
    mkdir -p /home/php && \
    chown -R php:php /home/php && \
    echo "✅ php 用户创建完成 (UID:1000, 主目录:/home/php)"
# php用户,增加apt 权限
RUN echo "🔧 安装 sudo 并为 php 用户增加 apt 权限..." && \
    apt-get update && \
    apt-get install -y sudo && \
    echo "php ALL=(ALL) NOPASSWD: /usr/bin/apt-get, /usr/bin/apt, /usr/bin/dpkg" >> /etc/sudoers && \
    echo "✅ php 用户 apt 权限配置完成"


# php用户 运行php
# 确保 php 用户有访问必要目录的权限
RUN usermod -a -G www-data php && \
    mkdir -p /var/www/html/storage /var/www/html/storage/logs /var/www/html/storage/framework/cache /var/www/html/storage/framework/sessions /var/www/html/storage/framework/testing /var/www/html/storage/framework/views /var/www/html/bootstrap/cache && \
    chown -R php:php /var/www/html/storage /var/www/html/bootstrap/cache


# 安装 Node.js 和 npm（使用 Debian 官方包）
RUN echo "🔧 安装 Node.js..." && \
    apt-get install -y nodejs npm && \
    echo "✅ Node.js 安装完成" && \
    node --version && \
    npm --version

# 先复制 composer 文件，利用 Docker 层缓存
COPY composer.json composer.lock ./

# 安装 PHP 依赖（只有 composer.json/lock 变化时才会重新执行）
RUN composer install --no-dev --optimize-autoloader --no-interaction --no-progress --no-scripts

# 复制项目代码
COPY --chown=php:php . /var/www/html

USER php

# 存储构建信息到镜像标签（可追溯来源）
LABEL build.time="${BUILD_TIME}" \
      build.branch="${BUILD_BRANCH}" \
      build.commit="${BUILD_COMMIT}" \
      build.runner="${BUILD_RUNNER}"

# 保持简洁，不运行杂七杂八的
