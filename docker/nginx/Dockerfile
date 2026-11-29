FROM nginx:stable-alpine

# Certyfikat self-signed do pracy lokalnej - tworzony przy budowaniu obrazu, więc klucz nie trafia do repozytorium.
# Przeglądarka pokaże ostrzeżenie (certyfikatu nie podpisał zaufany urząd); na deployu podmieniamy go na prawdziwy.
RUN apk add --no-cache openssl \
    && mkdir -p /etc/nginx/ssl \
    && openssl req -x509 -nodes -newkey rsa:2048 -days 825 \
        -subj "/CN=localhost" -addext "subjectAltName=DNS:localhost" \
        -keyout /etc/nginx/ssl/localhost.key -out /etc/nginx/ssl/localhost.crt

COPY docker/nginx/nginx.conf /etc/nginx/conf.d/default.conf
WORKDIR /app
