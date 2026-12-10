# Página y respuesta JSON de `envios.php`

El archivo `www/envios.php` atiende tres casos. Con el ambiente levantado, la dirección base es `http://localhost:8090`.

## 1. Consultar envíos en HTML

`GET /envios.php`

Muestra cuatro indicadores (total, entregados, en tránsito y pendientes), la tabla de envíos ordenada por `id` y el formulario de registro.

## 2. Consultar envíos en JSON

`GET /envios.php?formato=json`

Respuesta correcta:

```json
{
    "empresa": "Logística Integral Perú",
    "total": 10,
    "envios": [
        {
            "id": 1,
            "codigo": "ENV001",
            "cliente": "Comercial Sur",
            "origen": "Arequipa",
            "destino": "Lima",
            "peso": "25.00",
            "costo": "150.00",
            "estado": "Entregado",
            "fecha_envio": "2026-11-20"
        }
    ]
}
```

(El ejemplo muestra solo el primer envío; la respuesta real incluye todos.) Si hay un problema, por ejemplo la base de datos no responde, devuelve:

```json
{
    "error": "Error de conexión con MySQL (mysql): ..."
}
```

## 3. Registrar un envío

`POST /envios.php` con datos de formulario (`application/x-www-form-urlencoded`).

| Campo | Regla |
|---|---|
| `codigo` | Obligatorio, se convierte a mayúsculas, máximo 20 caracteres, no puede repetirse |
| `cliente` | Obligatorio, máximo 100 caracteres |
| `origen` | Obligatorio, máximo 100 caracteres |
| `destino` | Obligatorio, máximo 100 caracteres |
| `peso` | Obligatorio, mayor que 0 |
| `costo` | Obligatorio, mayor que 0 |
| `estado` | `Pendiente`, `En tránsito` o `Entregado` |
| `fecha_envio` | Obligatorio, formato `AAAA-MM-DD` |

Resultados:

- **Correcto:** redirige a `envios.php?msg=...` y muestra "Envío CÓDIGO registrado correctamente."
- **Campos inválidos o vacíos:** muestra "Completa todos los campos con valores válidos." y no guarda nada.
- **Código repetido:** muestra "El código CÓDIGO ya existe."

## Seguridad

- La inserción usa una consulta preparada (`prepare` y `bind_param`), por lo que los valores no se concatenan en el SQL.
- Todo lo que se imprime en HTML pasa por `htmlspecialchars` (función `e()`).
- Tras registrar un envío se redirige, así que recargar la página no reenvía el formulario.
