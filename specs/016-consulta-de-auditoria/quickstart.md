# Guía de verificación: Consulta de auditoría

## Preparar

```bash
npm run build
./vendor/bin/sail artisan demo:preparar --force     # incluye registros de ejemplo
```

No hay migraciones, variables ni dependencias nuevas.

## Verificación automática

```bash
./vendor/bin/sail pest
./vendor/bin/sail pint --test
./vendor/bin/sail php vendor/bin/phpstan analyse
```

| Historia | Archivo | Qué cubre |
|---|---|---|
| 1 | `tests/Feature/Auditoria/ConsultarAuditoriaTest` | Orden, textos en español, suplente, cambios con antes y después, campos sin valor, persona mencionada, IP, páginas, cuenta eliminada, sin cuenta, sistema, elemento eliminado, código desconocido, texto escapado, número fijo de consultas, solo lectura, menú, 403 y sin sesión. |
| 2 | `tests/Feature/Auditoria/FiltrosDeAuditoriaTest` | Cada filtro, combinados, extremos del día en Tijuana, errores, estado vacío, "Quitar filtros", filtros al cambiar de página y sin datos personales en la dirección. |
| 3 | `tests/Feature/Auditoria/HistoriaDeUnElementoTest` | Solo los registros del elemento, combinado con filtros, elemento eliminado. |
| — | `tests/Feature/Auditoria/DatosPersonalesEnAuditoriaTest` | FR-019: los campos personales se guardan sin valor aunque se pasen; los de eventos, con valor. |
| — | `tests/Feature/Auditoria/CatalogoDeAccionesTest` | Todos los códigos del código y del manual están en el enum. |
| — | `tests/Unit/AccionAuditadaTest` y `ElementoAuditadoTest` | Etiquetas, grupos y textos. |

## Verificación a mano

En 360, 1024 y 1440 px, con el escenario demo:

1. **Administradora**: abre "Auditoría". Los registros se entienden sin conocer el sistema. Abre un detalle con el dedo y con el teclado.
2. Edita el lugar de un evento y vuelve: el cambio aparece arriba, con el lugar anterior y el nuevo.
3. Filtra por la suplente, por "Eventos" y por la fecha de hoy. Cambia de página, usa "atrás" y recarga: los filtros siguen. Escribe un "Hasta" anterior al "Desde": aparece el error.
4. En un registro del evento, presiona "Ver todo lo de este evento".
5. **Suplente, staff y padre**: la opción no está en el menú, y la dirección responde "No tienes permiso".
6. Con 100,000 registros, la lista aparece en menos de 2 segundos con cada filtro.

## Resultado de la revisión (T021)

2026-12-29, Chromium con el escenario demo, en 360, 1024 y 1440 px. No se probó en un celular físico.

| Punto | Resultado |
|---|---|
| 1 | Correcto. El detalle se abre con el teclado. |
| 2 | Correcto. "Antes: E40 Sala A. Después: Laboratorio 5". |
| 3 | Correcto con el grupo "Eventos": se conserva al recargar y con "atrás" y "adelante"; el error aparece junto a "Hasta" y conserva lo elegido. La persona, la fecha y el cambio de página se comprueban en las pruebas automáticas. |
| 4 | Correcto. |
| 5 | Correcto. Suplente, staff y padre: sin la opción en el menú y 403. |
| 6 | Correcto. Con 100,000 registros, 300 familias y un año de fechas, la respuesta del servidor tardó entre 16 y 69 ms con cada filtro, varios combinados y la última página. |

Sin errores en la consola, salvo los 403 esperados, ni desplazamiento horizontal.
