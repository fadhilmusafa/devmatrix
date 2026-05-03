FROM node:22-alpine AS assets

WORKDIR /app

COPY package*.json ./
RUN npm ci

COPY assets ./assets
RUN npm run build:css
RUN npm run check:js


FROM php:8.2-cli

WORKDIR /app

RUN docker-php-ext-install pdo_mysql mysqli

COPY . .
COPY --from=assets /app/assets/framework.css ./assets/framework.css

EXPOSE 8080

CMD sh -c "php -S 0.0.0.0:${PORT:-8080} -t /app router.php"