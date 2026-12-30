# Plan de implementación: Consulta de auditoría

**Rama**: `016-consulta-de-auditoria` | **Fecha**: 2026-12-29 | **Especificación**: [spec.md](spec.md)

## Resumen

La 016 agrega una sola pantalla de lectura, "Auditoría", con filtros y el detalle de cada registro, solo para la administradora. Además hace cumplir la regla de que la auditoría no guarda datos personales.

**Enfoque técnico** (detalles en [research.md](research.md)):

- Dos catálogos como enums: el nombre en español de cada acción y el de cada tipo de elemento. Una prueba impide que una funcionalidad olvide agregar los suyos.
- Una acción consulta y otra convierte los registros en textos, con un número fijo de consultas por página.
- Los filtros van en la dirección como identificadores, nunca como nombres.
- `RegistrarEnAuditoria` quita por sí misma los valores de los campos personales que declara cada modelo.

## Contexto técnico

**Lenguaje y versión**: PHP 8.5; Blade con Tailwind.
**Dependencias**: Laravel 13. **Ninguna nueva.**
**Almacenamiento**: MySQL 8.4; tabla `registros_auditoria` de la 001, **sin migraciones**.
**Pruebas**: Pest contra MySQL; Pint y Larastan.
**Plataforma objetivo**: Chrome y Safari en iOS; 360 px y escritorio.
**Rendimiento**: menos de 2 s con 100,000 registros.
**Restricciones**: solo lectura; sin datos personales en direcciones.
**Escala**: 1 pantalla, 1 ruta.

## Revisión de la constitución (v1.4.1)

| Principio o regla | Cómo lo cumple | Estado |
|---|---|---|
| I. Datos de menores | La auditoría deja de poder guardar datos personales (research §5). Así se cumplen a la vez el borrado definitivo y la auditoría inmutable, sin enmendar la constitución. | ✅ |
| II. Seguridad | Gate y Policy en el servidor, Form Request y pruebas de 403 para suplente, staff y padre. | ✅ |
| III. Especificación primero | Aprobada, sin marcas pendientes. | ✅ |
| IV. Código en español y simple | Una ruta, tres acciones, sin abstracciones extra. | ✅ |
| V. Dependencias mínimas | Ningún paquete. | ✅ |
| VI. Pruebas | Tabla por historia en [quickstart.md](quickstart.md). | ✅ |
| VII. Diseños | No hay diseño; usa los componentes existentes (FR-021). | ✅ |
| VIII. Documentación | Manuales, modelo de datos, decisiones, glosario y "Piezas ya disponibles". | ✅ |
| Registro de auditoría | Sigue siendo solo de inserción. Quién la consulta y cuánto se conserva quedan definidos (FR-001 y FR-018). | ✅ |

**Resultado**: pasa, antes y después del diseño.

## Estructura del código

＋ se crea, ～ cambia.

```text
app/
├── Acciones/ConsultarAuditoria, DescribirRegistrosDeAuditoria, NombrarElementosAuditados  ＋
├── Acciones/RegistrarEnAuditoria                                  ～ campos personales (001)
├── Enums/AccionAuditada, GrupoDeAcciones, ElementoAuditado        ＋
├── Http/Controllers/Administracion/AuditoriaController            ＋
├── Http/Requests/Administracion/ConsultarAuditoriaRequest         ＋
├── Models/ConDatosPersonales ＋, User ～, RegistroAuditoria ～
├── Policies/RegistroAuditoriaPolicy                               ＋
└── View/Components/Seleccion                                      ＋
config/{menu,demo}.php · lang/es/validation.php · routes/web.php   ～
lang/es/auditoria.php                                              ＋
database/ RegistroAuditoriaFactory, DemoAuditoriaSeeder            ＋
resources/views/administracion/auditoria/ (index y partes)         ＋
resources/views/components/seleccion                               ＋
tests/Feature/Auditoria/, tests/Unit/                              ＋
```

## Puntos de atención

1. **Piezas de otras funcionalidades que cambian**: `RegistrarEnAuditoria` y `RegistroAuditoria` (001) y `User`. Lo que ya se registra no cambia. Una prueba de la 001 usaba un nombre como valor de ejemplo y pasa a usar un campo que no es personal; otra cuenta una opción más en el menú.
2. **Avisos para `CLAUDE.md`**: 005 (`Menor` y `PersonaRecogida` implementan `ConDatosPersonales`; agregar `Menor` a `ElementoAuditado`), y 005 a 014 (agregar sus acciones a `AccionAuditada` y sus campos a `lang/es/auditoria.php`; la prueba falla si faltan).
3. **Rafael**: conviene que sepa del punto 2 antes de empezar la 005.
4. **Issue #9** (auditoría del bloqueo): fuera del alcance.

## Seguimiento de la complejidad

| Decisión | Por qué | Alternativa más simple descartada |
|---|---|---|
| Interfaz `ConDatosPersonales` | FR-019: un descuido no se podría corregir después | Solo documentar la regla |
