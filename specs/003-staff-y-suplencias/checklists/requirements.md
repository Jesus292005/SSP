# Lista de verificación de la especificación: Staff y suplencias

**Propósito**: validar que la especificación está completa y tiene calidad antes de planear
**Creada**: 2026-12-17
**Funcionalidad**: [spec.md](../spec.md)

## Calidad del contenido

- [x] Sin detalles de implementación (lenguajes, frameworks, APIs)
- [x] Centrada en el valor para las personas usuarias y en las necesidades del programa
- [x] Escrita para personas no técnicas
- [x] Todas las secciones obligatorias completas

## Requisitos completos

- [x] No quedan marcas [NEEDS CLARIFICATION]
- [x] Los requisitos se pueden probar y no son ambiguos
- [x] Los criterios de éxito son medibles
- [x] Los criterios de éxito no dependen de la tecnología
- [x] Todos los escenarios de aceptación están definidos
- [x] Los casos límite están identificados
- [x] El alcance está bien delimitado
- [x] Dependencias y supuestos identificados

## Lista para planear

- [x] Todos los requisitos funcionales tienen criterios de aceptación claros
- [x] Los escenarios cubren los flujos principales
- [x] La funcionalidad cumple los resultados medibles de los criterios de éxito
- [x] No se filtran detalles de implementación en la especificación

## Notas

- Las 3 preguntas (gestión de suplencias, edición de cuentas de staff y suplencias al desactivar) se resolvieron el 2026-12-17; ver "Aclaraciones" en spec.md.
- Los supuestos S-01 a S-17 se confirmaron el 2026-12-17 con `/speckit-clarify`; S-02 se cambió para permitir "Cancelar invitación". Ver "Aclaraciones" y "Supuestos" en spec.md.
- Las menciones de piezas concretas (`IniciarSesion`, Gate `acceder-como-rol`, `RegistrarEnAuditoria`) están solo en "Dependencias", siguiendo la costumbre de la 002, para avisar qué piezas existentes cambian.
- `docs/modelo-de-datos.md` ya incluye `desactivada_en` y la convención de zona horaria `America/Tijuana`.
