# Guía de colaboración

Cómo trabajamos en este repositorio.

## Antes de empezar

1. Actualizar la copia local: `git pull origin main`.
2. Crear una rama para cada cambio: `git switch -c feature/nombre-corto` (o `fix/...`, `docs/...`).
3. Verificar que el ambiente levanta con `docker compose up -d --build`.

## Commits

Mensajes cortos y descriptivos, con un prefijo que indica el tipo de cambio:

| Prefijo | Uso | Ejemplo |
|---|---|---|
| `feat:` | Funcionalidad nueva | `feat: agregar filtro de envíos por estado` |
| `fix:` | Corrección de un error | `fix: validar peso mayor que cero` |
| `docs:` | Documentación | `docs: documentar la tabla envios` |
| `chore:` | Configuración o mantenimiento | `chore: actualizar versión de la imagen de MySQL` |

Evitar mensajes como `cambios`, `prueba` o `commit1`. Un commit debe hacer una sola cosa.

## Integración

1. Subir la rama: `git push origin nombre-de-la-rama`.
2. Abrir un pull request hacia `main` y pedir revisión a otro integrante.
3. Fusionar solo con el pull request aprobado y la lista de `docs/pruebas-manuales.md` revisada.

Si hay conflictos, se resuelven a mano conservando los cambios de ambos cuando sean complementarios, se marca el archivo con `git add` y se termina con un commit.

## Qué no se publica

- El archivo `.env` (contiene contraseñas). Usar siempre `.env.example` como plantilla.
- Datos reales de clientes.
- Contraseñas, claves o tokens en el código, en los commits o en los mensajes.

## Cambios en la base de datos

`database/init.sql` solo se ejecuta con el volumen vacío. Si se modifica, se avisa al equipo en el pull request y se indica que hay que ejecutar `docker compose down -v` para aplicarlo (esto borra los datos agregados).
