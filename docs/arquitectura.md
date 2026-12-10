# Arquitectura del ambiente

Resumen de cómo se conectan los servicios definidos en `compose.yaml`.

## Servicios

| Servicio | Contenedor | Imagen | Puerto en la computadora | Puerto en el contenedor |
|---|---|---|---|---|
| `web` | `web-logistica` | `logistica-web:1.0` (se construye con el `Dockerfile`) | `WEB_PORT` (8090 por defecto) | 80 |
| `mysql` | `mysql-logistica` | `mysql:8.4` | `MYSQL_PORT` (3308 por defecto) | 3306 |

## Red y almacenamiento

- **Red:** `logistica-network` (tipo bridge). Dentro de ella, el servidor web encuentra la base de datos con el nombre de host `mysql`.
- **Bind mount:** `./www` se monta en `/var/www/html`. Los cambios en el código se ven al recargar el navegador, sin reconstruir la imagen.
- **Volumen nombrado:** `logistica-data` guarda los datos de MySQL en `/var/lib/mysql` y sobrevive a `docker compose down`.
- **Inicialización:** `database/init.sql` se monta en `/docker-entrypoint-initdb.d/` en modo solo lectura y se ejecuta únicamente cuando el volumen está vacío.

## Orden de arranque

1. Se inicia `mysql`.
2. Su healthcheck ejecuta `mysqladmin ping` por TCP (`127.0.0.1`) cada 10 segundos, con un período de gracia de 30 segundos y hasta 10 reintentos. Por usar TCP, falla mientras MySQL todavía ejecuta `init.sql`.
3. Cuando `mysql` queda `healthy`, se inicia `web` (`depends_on` con `condition: service_healthy`).

## Variables de entorno

Las define el archivo `.env` (plantilla en `.env.example`) y `compose.yaml` las entrega al contenedor web:

| Variable del contenedor web | Origen |
|---|---|
| `DB_HOST` | fija en `mysql` |
| `DB_PORT` | fija en `3306` |
| `DB_NAME` | `MYSQL_DATABASE` |
| `DB_USER` | `MYSQL_USER` |
| `DB_PASSWORD` | `MYSQL_PASSWORD` |

El código PHP no contiene contraseñas: las lee con `getenv()`. El archivo `.env` está en `.gitignore` y no se publica.

## Reinicio

Ambos servicios usan `restart: unless-stopped`, por lo que vuelven a levantarse solos si el contenedor se detiene por un error o si se reinicia Docker.
