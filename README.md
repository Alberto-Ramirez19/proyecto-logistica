# Logística Integral Perú – Ambiente de desarrollo con Docker

Sistema web para consultar y gestionar los envíos de **Logística Integral Perú**, empresa dedicada a la distribución de mercancías a nivel nacional. El ambiente completo (servidor web y base de datos) se levanta con Docker Compose, sin instalar Apache, PHP ni MySQL en la computadora del desarrollador.

**Curso:** Herramientas de Desarrollo – Evaluación final
**Autor:** Juan César Retuerto Ibañez

---

## 1. Arquitectura

```
                 Computadora local
   ┌───────────────────────────────────────────────────┐
   │  http://localhost:8090            localhost:3308  │
   │          │                               │        │
   │  ┌───────▼─────────┐  logistica-  ┌──────▼──────┐  │
   │  │  web-logistica  │   network    │ mysql-      │  │
   │  │  Apache+PHP 8.4 │─────────────▶│ logistica   │  │
   │  │  logistica-web  │  host: mysql │ MySQL 8.4   │  │
   │  │      :1.0       │   puerto 3306│             │  │
   │  └───────▲─────────┘              └──────▲──────┘  │
   │          │ Bind Mount                    │ Volumen │
   │        ./www                     logistica-data    │
   └───────────────────────────────────────────────────┘
```

| Componente | Implementación |
|---|---|
| Servidor web | Apache + PHP 8.4, imagen personalizada `logistica-web:1.0` (Dockerfile) |
| Base de datos | MySQL 8.4 (`mysql:8.4`) |
| Comunicación | Red Docker personalizada `logistica-network` (bridge) |
| Código fuente | Bind Mount `./www` → `/var/www/html` |
| Persistencia | Volumen nombrado `logistica-data` → `/var/lib/mysql` |
| Inicialización | `database/init.sql` en `/docker-entrypoint-initdb.d/` |
| Automatización | `compose.yaml` con healthcheck y `depends_on` |
| Configuración | Variables de entorno en `.env` (plantilla `.env.example`) |

### Estructura del proyecto

```
proyecto-logistica/
├── Dockerfile          # Imagen personalizada logistica-web:1.0 (php:8.4-apache + mysqli)
├── compose.yaml        # Servicios web y mysql, red, volumen y healthcheck
├── .dockerignore       # Exclusiones del contexto de construcción
├── .gitignore          # Exclusiones del repositorio (incluye .env)
├── .env.example        # Plantilla de variables de entorno
├── .env                # Configuración local (no se publica)
├── README.md
├── database/
│   └── init.sql        # Tabla envios + 10 registros iniciales
└── www/
    ├── index.html      # Página principal
    └── envios.php      # Consulta y registro de envíos (HTML o JSON)
```

## 2. Requisitos

- Docker Desktop (Windows/macOS) o Docker Engine + plugin Compose (Linux), con Compose v2.
- Git.
- Puertos **8090** y **3308** libres (se pueden cambiar en `.env`).

Verificación:

```bash
docker --version
docker compose version
git --version
```

## 3. Configuración

1. Clonar el repositorio:

   ```bash
   git clone https://github.com/Alberto-Ramirez19/proyecto-logistica.git
   cd proyecto-logistica
   ```

2. Crear el archivo `.env` a partir de la plantilla:

   ```bash
   cp .env.example .env              # Linux, macOS o Git Bash
   Copy-Item .env.example .env       # Windows PowerShell
   ```

3. Editar `.env` y definir las contraseñas:

   | Variable | Propósito | Valor por defecto |
   |---|---|---|
   | `MYSQL_ROOT_PASSWORD` | Contraseña administrativa (root) | *definir* |
   | `MYSQL_DATABASE` | Nombre de la base de datos | `logistica_db` |
   | `MYSQL_USER` | Usuario de la aplicación | `developer` |
   | `MYSQL_PASSWORD` | Contraseña de la aplicación | *definir* |
   | `WEB_PORT` | Puerto publicado del servidor web | `8090` |
   | `MYSQL_PORT` | Puerto publicado de MySQL | `3308` |

   PHP no tiene credenciales escritas en el código: `compose.yaml` pasa estas variables al contenedor web como `DB_HOST`, `DB_NAME`, `DB_USER` y `DB_PASSWORD`, y `envios.php` las lee con `getenv()`.

## 4. Levantamiento

```bash
docker compose up -d --build
```

Este comando construye la imagen `logistica-web:1.0`, crea la red `logistica-network` y el volumen `logistica-data`, inicia MySQL, espera a que el healthcheck lo marque como `healthy` y luego inicia el servidor web.

La primera vez MySQL tarda entre 20 y 60 segundos porque ejecuta `init.sql`. Para seguir el avance:

```bash
docker compose ps
docker compose logs -f mysql
```

## 5. Direcciones de acceso

| Recurso | Dirección |
|---|---|
| Página principal | http://localhost:8090 |
| Consulta de envíos | http://localhost:8090/envios.php |
| Envíos en JSON | http://localhost:8090/envios.php?formato=json |
| MySQL desde la computadora (Workbench, DBeaver) | Host `127.0.0.1`, puerto `3308`, usuario `developer` |
| MySQL desde el contenedor web | Host `mysql`, puerto `3306` |

## 6. Comandos de administración

```bash
# Estado de los servicios
docker compose ps

# Registros
docker compose logs web
docker compose logs mysql

# Imagen personalizada
docker images logistica-web
docker exec web-logistica php -m | grep mysqli          # Linux/macOS/Git Bash
docker exec web-logistica php -m | findstr mysqli       # Windows PowerShell/CMD

# Red y volumen
docker network inspect logistica-network
docker volume inspect logistica-data

# Consola de MySQL (pide la contraseña de developer)
docker exec -it mysql-logistica mysql --default-character-set=utf8mb4 -u developer -p logistica_db

# Consultar los registros
docker exec -it mysql-logistica mysql --default-character-set=utf8mb4 -u developer -p logistica_db -e "SELECT codigo, cliente, estado FROM envios;"

# Detener sin eliminar
docker compose stop
docker compose start

# Reconstruir la imagen tras cambiar el Dockerfile
docker compose build --no-cache web
docker compose up -d
```

## 7. Persistencia de datos

### Bind Mount (código fuente)

La carpeta `www/` está montada en `/var/www/html`. Cualquier cambio en `index.html` o `envios.php` se ve al recargar el navegador, sin reconstruir la imagen ni reiniciar el contenedor.

### Volumen nombrado (datos de MySQL)

Los datos de MySQL se guardan en el volumen `logistica-data`, que es independiente del ciclo de vida del contenedor.

Prueba de persistencia:

```bash
# 1. Levantar y verificar los 10 registros
docker compose up -d --build
docker exec -it mysql-logistica mysql --default-character-set=utf8mb4 -u developer -p logistica_db -e "SELECT COUNT(*) FROM envios;"

# 2. Insertar un nuevo envío (también se puede usar el formulario de envios.php)
docker exec -it mysql-logistica mysql --default-character-set=utf8mb4 -u developer -p logistica_db -e "INSERT INTO envios (codigo, cliente, origen, destino, peso, costo, estado, fecha_envio) VALUES ('ENV011','Transportes Chancay','Chancay','Lima',40,180,'Pendiente','2026-11-30');"

# 3. Eliminar el ambiente conservando el volumen
docker compose down
docker volume ls          # logistica-data sigue existiendo

# 4. Levantar nuevamente y verificar 11 registros
docker compose up -d
docker exec -it mysql-logistica mysql --default-character-set=utf8mb4 -u developer -p logistica_db -e "SELECT COUNT(*) FROM envios;"
```

### `docker compose down` vs `docker compose down -v`

| Comando | Contenedores | Red | Volumen `logistica-data` | Resultado al volver a levantar |
|---|---|---|---|---|
| `docker compose down` | Se eliminan | Se elimina | **Se conserva** | MySQL encuentra datos y **no** ejecuta `init.sql`; se mantienen los 11 registros |
| `docker compose down -v` | Se eliminan | Se elimina | **Se elimina** | MySQL inicia con volumen vacío y **vuelve a ejecutar** `init.sql`; quedan solo los 10 registros iniciales |

> `init.sql` solo se ejecuta cuando el volumen está vacío. Si se modifica el script, hay que usar `docker compose down -v` para que se aplique (se pierden los datos agregados).

## 8. Solución de problemas

| Problema | Solución |
|---|---|
| `port is already allocated` | Cambiar `WEB_PORT` o `MYSQL_PORT` en `.env` |
| La web muestra error de conexión | Esperar a que `docker compose ps` muestre `mysql-logistica` como `healthy` |
| Cambié `init.sql` y no se refleja | `docker compose down -v` y `docker compose up -d --build` |
| Cambié la contraseña en `.env` y MySQL no acepta | Las credenciales se fijan al crear el volumen: usar `docker compose down -v` |
| Variables vacías al levantar | Verificar que exista `.env` en la raíz del proyecto |
