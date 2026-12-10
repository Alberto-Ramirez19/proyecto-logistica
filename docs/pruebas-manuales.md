# Lista de pruebas manuales

Pasos para comprobar que el ambiente y la aplicación funcionan. Marcar cada punto al ejecutarlo.

## A. Ambiente

- [ ] Existe el archivo `.env` creado desde `.env.example`, con las contraseñas definidas.
- [ ] `docker compose up -d --build` termina sin errores.
- [ ] `docker compose ps` muestra `mysql-logistica` como `healthy` y `web-logistica` como `running`.
- [ ] `docker images logistica-web` muestra la imagen con la etiqueta `1.0`.
- [ ] `docker network inspect logistica-network` muestra los dos contenedores conectados.
- [ ] `docker volume inspect logistica-data` muestra el volumen.

## B. Aplicación

- [ ] `http://localhost:8090` abre la página principal.
- [ ] `http://localhost:8090/envios.php` muestra 10 envíos y los indicadores: total 10, entregados 4, en tránsito 3, pendientes 3.
- [ ] `http://localhost:8090/envios.php?formato=json` devuelve JSON con `"total": 10`.
- [ ] El pie de página indica que `mysqli` está habilitado.

## C. Registro de envíos

- [ ] Registrar un envío con datos válidos: aparece el mensaje de confirmación y el total sube a 11.
- [ ] Intentar registrar otra vez el mismo código: aparece "El código ... ya existe."
- [ ] Enviar peso o costo en 0 (saltándose la validación del navegador): aparece "Completa todos los campos con valores válidos."
- [ ] Recargar la página después de registrar no duplica el envío.

## D. Persistencia

- [ ] Con el envío nuevo registrado, ejecutar `docker compose down` y luego `docker compose up -d`.
- [ ] `docker volume ls` sigue mostrando `logistica-data`.
- [ ] Los 11 envíos siguen en la tabla.
- [ ] Ejecutar `docker compose down -v` y levantar de nuevo: quedan solo los 10 envíos iniciales.

## E. Cambios en el código

- [ ] Editar un texto de `www/index.html` y recargar el navegador: el cambio se ve sin reconstruir la imagen (bind mount).

## Registro de resultados

| Fecha | Persona | Secciones probadas | Observaciones |
|---|---|---|---|
|  |  |  |  |
