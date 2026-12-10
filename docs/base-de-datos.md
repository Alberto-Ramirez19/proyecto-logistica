# Base de datos

Motor: MySQL 8.4. Base de datos: `logistica_db` (definida por `MYSQL_DATABASE`). Conjunto de caracteres: `utf8mb4` con colación `utf8mb4_unicode_ci`.

## Tabla `envios`

Creada por `database/init.sql`.

| Columna | Tipo | Nulo | Detalle |
|---|---|---|---|
| `id` | INT | No | Clave primaria (`pk_envios`), autoincremental |
| `codigo` | VARCHAR(20) | No | Único (`uq_envios_codigo`), por ejemplo `ENV001` |
| `cliente` | VARCHAR(100) | No | Nombre del cliente |
| `origen` | VARCHAR(100) | No | Ciudad de origen |
| `destino` | VARCHAR(100) | No | Ciudad de destino |
| `peso` | DECIMAL(10,2) | No | Peso en kilogramos |
| `costo` | DECIMAL(10,2) | No | Costo en soles (S/) |
| `estado` | VARCHAR(30) | No | Valor por defecto `Pendiente` |
| `fecha_envio` | DATE | No | Fecha del envío |

Motor de almacenamiento: InnoDB.

## Estados válidos

La aplicación (`www/envios.php`) solo acepta estos tres valores:

- `Pendiente`
- `En tránsito`
- `Entregado`

## Datos iniciales

`init.sql` inserta 10 envíos (`ENV001` a `ENV010`) con fechas del 20 al 29 de noviembre de 2026:

| Estado | Cantidad |
|---|---|
| Entregado | 4 |
| En tránsito | 3 |
| Pendiente | 3 |

## Cuándo se ejecuta `init.sql`

Solo cuando el volumen `logistica-data` está vacío, es decir, la primera vez o después de `docker compose down -v`. Si se modifica el script, hay que recrear el volumen para aplicarlo, y se pierden los datos agregados desde la interfaz.

## Consultas útiles

```sql
-- Total de envíos
SELECT COUNT(*) FROM envios;

-- Envíos por estado
SELECT estado, COUNT(*) AS cantidad FROM envios GROUP BY estado;

-- Costo total por cliente
SELECT cliente, SUM(costo) AS total FROM envios GROUP BY cliente ORDER BY total DESC;

-- Envíos entre dos ciudades
SELECT codigo, cliente, peso, costo FROM envios WHERE origen = 'Arequipa' AND destino = 'Lima';
```
