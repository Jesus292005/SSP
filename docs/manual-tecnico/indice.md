# Manual técnico

Para quien desarrolla o mantiene el sistema "Explorando, creando e innovando en la FIAD". Antes de escribir código, lee `CLAUDE.md` y la constitución (`.specify/memory/constitution.md`).

| Sección | Qué encuentras |
|---|---|
| [Instalación local](instalacion.md) | Docker y Sail sin PHP local, HTTPS con mkcert, Mailpit, puertos, Boost y cómo abrir el sistema desde un celular. |
| [Arquitectura](arquitectura.md) | Cómo está organizado el código: roles y autorización, layout y menú, auditoría, modo demo, páginas de error y lo que reemplazarán las siguientes funcionalidades. |
| [Interfaz](interfaz.md) | Layouts, paleta con sus contrastes, componentes Blade y cómo usarlos. |
| [Auditoría](auditoria.md) | Cómo registrar una acción, campos cifrados, datos personales, rol efectivo, la pantalla de consulta y el catálogo de acciones. |
| [Correos en segundo plano](correos-en-segundo-plano.md) | Cómo salen los correos de eventos, `COLA_DE_CORREOS` y sus límites. |
| [Modo demo](modo-demo.md) | Cuándo existe, `demo:preparar`, "Entrar como…" y cómo agregar seeders. |
| [Calidad](calidad.md) | Pruebas con Pest, Pint, Larastan y la integración continua. |
| [Dependencias](dependencias.md) | Cada paquete de Composer y npm, imágenes de Docker y licencias de recursos de terceros. |

## Comandos más usados

```bash
./vendor/bin/sail up -d                            # levantar el entorno
./vendor/bin/sail artisan migrate                  # migraciones
./vendor/bin/sail artisan demo:preparar            # escenario demo (solo local)
./vendor/bin/sail pest                             # pruebas
./vendor/bin/sail pint --test                      # formato
./vendor/bin/sail php vendor/bin/phpstan analyse   # Larastan
```

Una tarea solo está terminada cuando pasan las pruebas, Pint y Larastan.

Documentos funcionales globales (qué hace el sistema, no cómo): `docs/permisos.md`, `docs/estados-del-evento.md`, `docs/modelo-de-datos.md`, `docs/correos.md`, `docs/glosario.md`, `docs/funcionalidades.md` y `docs/decisiones-funcionales.md`.
