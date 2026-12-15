# Official unprivileged nginx (runs as uid 101, listens on 8080), stable line, pinned by digest.
FROM nginxinc/nginx-unprivileged:1.30.6-alpine@sha256:f5116ed4606f3eb015dd4a8e28cb9b351476dc0ad4bc6e9f93b19cec130cdf03

COPY --chown=nginx:nginx ./nginx/conf.d/default.conf /etc/nginx/conf.d/default.conf

COPY --chown=nginx:nginx ./app/public /var/www/html/public

USER nginx
EXPOSE 8080

HEALTHCHECK --interval=30s --timeout=5s --start-period=10s --retries=3 \
    CMD wget --no-verbose --tries=1 --spider http://127.0.0.1:8080/ || exit 1
