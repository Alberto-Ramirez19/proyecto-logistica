# ------------------------------------------------------------------
# Imagen personalizada del servidor web - Logística Integral Perú
# Imagen resultante: logistica-web:1.0
# ------------------------------------------------------------------
FROM php:8.4-apache

LABEL org.opencontainers.image.title="logistica-web" \
      org.opencontainers.image.version="1.0" \
      org.opencontainers.image.description="Apache + PHP 8.4 con mysqli para el sistema de envíos de Logística Integral Perú" \
      org.opencontainers.image.authors="Juan César Retuerto Ibañez"

# Dependencia requerida: extensión mysqli (se instala y habilita al construir la imagen)
RUN docker-php-ext-install mysqli \
    && docker-php-ext-enable mysqli \
    && echo "ServerName localhost" > /etc/apache2/conf-available/servername.conf \
    && a2enconf servername

# Directorio de trabajo
WORKDIR /var/www/html

# Copia del código fuente (en desarrollo se reemplaza por el Bind Mount de compose.yaml)
COPY www/ /var/www/html/

# Puerto interno del servidor web
EXPOSE 80
