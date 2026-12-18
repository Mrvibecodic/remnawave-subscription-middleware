FROM php:8.6-fpm-bookworm
RUN set -eux; \
    apt-get update; \
    apt-get install -y --no-install-recommends nginx; \
    docker-php-ext-install -j"$(nproc)" pdo_mysql; \
    if ! php -r 'exit(extension_loaded("mbstring") ? 0 : 1);'; then \
        apt-get install -y --no-install-recommends libonig-dev; \
        docker-php-ext-install -j"$(nproc)" mbstring; \
    fi; \
    php -r 'foreach (["pdo_sqlite", "pdo_mysql", "curl", "mbstring", "dom", "sodium", "openssl", "zlib"] as $e) if (!extension_loaded($e)) { fwrite(STDERR, "нет расширения PHP: $e\n"); exit(1); }'; \
    rm -rf /var/lib/apt/lists/* /var/www/html/index.nginx-debian.html
ARG SUBMW_VERSION=dev
ARG SUBMW_REF=
ENV SUBMW_DOCKER=1 SUBMW_VERSION=${SUBMW_VERSION} SUBMW_REF=${SUBMW_REF}
COPY --chown=www-data:www-data . /var/www/html
COPY docker/nginx.conf /etc/nginx/conf.d/default.conf
COPY docker/entrypoint.sh /entrypoint.sh
COPY docker/healthcheck.php /usr/local/share/submw-healthcheck.php
RUN set -eux; \
    rm -rf /var/www/html/docker; \
    rm -f /etc/nginx/sites-enabled/default; \
    printf '[www]\nlisten = 127.0.0.1:9000\npm = ondemand\npm.max_children = 8\npm.process_idle_timeout = 10s\npm.max_requests = 500\n' > /usr/local/etc/php-fpm.d/zz-submw.conf; \
    printf '[health]\nuser = www-data\ngroup = www-data\nlisten = 127.0.0.1:9001\npm = ondemand\npm.max_children = 1\n' > /usr/local/etc/php-fpm.d/zz-submw-health.conf; \
    php-fpm -t; \
    printf 'display_errors = Off\ndisplay_startup_errors = Off\nlog_errors = On\nmax_execution_time = 300\n' > /usr/local/etc/php/conf.d/zz-submw.ini; \
    mkdir -p /var/www/html/data; \
    chown www-data:www-data /var/www/html/data; \
    chmod +x /entrypoint.sh
EXPOSE 80
# The probe is strictly local; deployment proxy variables must not route it elsewhere.
HEALTHCHECK --interval=30s --timeout=5s --start-period=15s --retries=3 \
  CMD php -r '$c=curl_init("http://127.0.0.1:8081/"); curl_setopt_array($c,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_NOPROXY=>"*",CURLOPT_TIMEOUT=>3]); $body=curl_exec($c); exit(curl_getinfo($c,CURLINFO_RESPONSE_CODE)===200 && $body==="ok" ? 0 : 1);'
ENTRYPOINT ["/entrypoint.sh"]
