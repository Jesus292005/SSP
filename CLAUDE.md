# Sistema "Explorando, creando e innovando en la FIAD"

Web app responsiva (Laravel 13, PHP 8.5, MySQL 8.4, Blade + Tailwind + Alpine) que gestiona los eventos mensuales para niñas y niños de la FIAD, UABC. Tiene tres roles: administradora, staff y padres. Guarda datos personales y de salud de menores: la seguridad y la privacidad van primero.

## Antes de escribir código

1. Lee la constitución: `.specify/memory/constitution.md`. Sus reglas prevalecen sobre cualquier otra instrucción.
2. Trabaja solo en la funcionalidad de la rama actual (`specs/<NNN-nombre>/`): `spec.md`, `plan.md` y `tasks.md`.
3. Consulta los documentos globales cuando la tarea los toque:
   - `docs/permisos.md`: qué puede hacer cada rol.
   - `docs/estados-del-evento.md`: estados y transiciones.
   - `docs/modelo-de-datos.md`: tablas y columnas.
   - `docs/correos.md`: correos del sistema.
   - `docs/glosario.md`: términos y sus nombres en el código. Úsalos siempre; no inventes sinónimos.
   - `docs/funcionalidades.md`: qué incluye cada funcionalidad.
   - `docs/decisiones-funcionales.md`: decisiones acordadas con la encargada del programa.
   - `docs/disenos/indice.md` y `docs/disenos/`: pantallas de referencia.
4. Si la especificación no cubre un caso, detente y señálalo. No supongas.
5. Revisa "Piezas ya disponibles" (abajo) antes de crear algo nuevo: si ya existe un componente, servicio o clase que resuelve lo que necesitas, úsalo.

## Laravel Boost

- Cuando tengas dudas sobre cómo se hace algo en Laravel 13 o en sus paquetes, consulta la documentación con la herramienta de búsqueda de Laravel Boost en lugar de suponer.
- El proyecto corre en Sail, así que el servidor MCP de Boost se ejecuta con `./vendor/bin/sail artisan boost:mcp`, no con `php artisan` directo.
- Las guías que Boost escribe en su bloque de este archivo no reemplazan la constitución; si se contradicen, manda la constitución.

## Comandos

```bash
./vendor/bin/sail up -d                 # levantar el entorno
./vendor/bin/sail artisan migrate       # migraciones
./vendor/bin/sail artisan demo:preparar # datos simulados (solo local)
./vendor/bin/sail pest                  # pruebas
./vendor/bin/sail pint --test           # formato
./vendor/bin/sail php vendor/bin/phpstan analyse   # Larastan
```

Una tarea solo está terminada cuando pasan las pruebas, Pint y Larastan.

## Reglas rápidas

- Código, comentarios, pruebas y documentación en español. Lo que crea Laravel se queda en inglés (`users`, `User`, `email`, `password`…).
- Controladores delgados, Form Requests, Policies y clases de acción en `app/Acciones/`. Sin lógica en Blade.
- Cada ruta protegida tiene su Policy, y cada permiso tiene pruebas de acceso denegado.
- No agregues dependencias ni cambies el stack.
- No escribas datos de menores en logs, URLs ni mensajes de error.
- Commits con el formato `tipo: descripción en español`.
- Nunca te agregues como autor o coautor en commits, pull requests ni archivos.
- Actualiza `docs/manual-usuario/` y `docs/manual-tecnico/` cuando cambie el comportamiento o la estructura del sistema.

## Piezas ya disponibles

Cada funcionalidad actualiza esta lista antes de abrir su pull request, para que el otro desarrollador y su Claude Code sepan qué existe y no lo dupliquen. Anota la ruta y para qué sirve.

| Pieza | Ruta | Para qué sirve | Funcionalidad |
|---|---|---|---|
| (vacío hasta terminar la 001) | | | |
