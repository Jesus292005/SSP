# Índice de diseños

**Actualizado:** 2026-12-14

Relaciona cada imagen de `docs/disenos/` con su funcionalidad (ver `docs/funcionalidades.md`). Las imágenes son la referencia visual; el comportamiento lo define la especificación de cada funcionalidad.

## Reglas

- Carpetas por rol: `admin/`, `padres/` y `staff/`.
- **Prefijos:** escritorio sin prefijo de versión (`01_`, `P01_`, `S01_`); móvil con `M` (`M01_`, `MP01_`, `MS01_`).
- Los sufijos `b`, `c`, `d`… son estados de la misma pantalla.
- **Pantallas comunes:** iniciar sesión, recuperar contraseña, avisos y confirmaciones, encabezado móvil y menú lateral sirven para los tres roles, aunque estén guardadas en la carpeta de un rol. El menú lateral es el mismo para todos; solo cambian sus opciones.
- Nombres de archivo sin ñ, acentos ni espacios.
- Si una pantalla no tiene versión móvil, se adapta a partir de la de escritorio siguiendo el layout de 001.
- Los cambios acordados después de estos diseños (suplencias, lista de asistencia, fotos, solicitud de vínculo del padre, agregar menor registrado, botón "Llegó", consulta de auditoría, eliminar cuenta) no tienen imagen; están especificados en texto.

## Por funcionalidad

### 001 · Base del proyecto

| Pantalla | Escritorio | Móvil |
|---|---|---|
| Encabezado del celular (menú, logotipos y avatar) | — | `admin/M00_Encabezado-movil.png` |
| Menú lateral abierto: administradora | — | `admin/M03b_Menu-abierto.png` |
| Menú lateral abierto: padres | — | `padres/MP04b_Menu-abierto.png` |
| Menú lateral abierto: staff | — | `staff/MS01b_Menu-abierto.png` |
| Avisos breves, confirmaciones, estado vacío y colores de estado | `admin/14_Avisos-y-confirmaciones.png` | `admin/M14_Avisos-y-confirmaciones.png` |

En escritorio, el menú lateral aparece abierto dentro de cada pantalla.

### 002 · Acceso y cuentas

| Pantalla | Escritorio | Móvil |
|---|---|---|
| Iniciar sesión (común) | `admin/01_Iniciar-sesion.png`, `padres/P01_Iniciar-sesion.png` | `admin/M01_Iniciar-sesion.png`, `padres/MP00_Iniciar-sesion.png`, `staff/MS00_Iniciar-sesion.png` |
| Recuperar contraseña (común) | `admin/02_Recuperar-contrasena.png` | `padres/MP02_Recuperar-contrasena.png`, `staff/MS02_Recuperar-contrasena.png` |
| Recuperar contraseña: correo enviado (común) | `admin/02b_Recuperar-contrasena-correo-enviado.png` | `padres/MP02b_Recuperar-contrasena-correo-enviado.png`, `staff/MS02b_Recuperar-contrasena-correo-enviado.png` |
| Crear cuenta de padre | `padres/P02_Crear-cuenta.png` | `padres/MP02_Crear-cuenta.png` |
| Revisa tu correo (verificación) | `padres/P03_Verificar-correo.png` | `padres/MP03_Verificar-correo.png` |
| Mi cuenta | `padres/P11_Mi-cuenta.png` | `padres/MP11_Mi-cuenta.png` |

Hay varias imágenes de iniciar sesión y recuperar contraseña porque se exportaron desde cada rol; son la misma pantalla común.

### 003 · Staff y suplencias

| Pantalla | Escritorio | Móvil |
|---|---|---|
| Lista de staff (estados: activa, invitación enviada, desactivada) | `admin/11_Staff.png` | `admin/M11_Staff.png` |
| Invitar staff | `admin/12_Invitar-staff.png` | `admin/M12_Invitar-staff.png` |
| Activar cuenta desde la invitación | `staff/S07_Activar-cuenta-desde-la-invitacion.png` | `staff/MS07_Activar-cuenta-desde-la-invitacion.png` |
| Cuenta activada | `staff/S08_Cuenta-activada.png` | `staff/MS08_Cuenta-activada.png` |
| Enlace vencido o ya usado | `staff/S09_Enlace-vencido-o-ya-usado.png` | `staff/MS09_Enlace-vencido-o-ya-usado.png` |

Las suplencias no tienen diseño.

### 004 · Inicio con Google

Sin imágenes propias: el botón "Continuar con Google" aparece en las pantallas de iniciar sesión, crear cuenta y activar cuenta.

### 005 · Perfiles de menores (padres)

| Pantalla | Escritorio | Móvil |
|---|---|---|
| Mis hijos | `padres/P04_Mis-hijos.png` | `padres/MP04_Mis-hijos.png` |
| Agregar hijo | `padres/P05_Agregar-hijo.png` | `padres/MP05_Agregar-hijo.png` |
| Datos del consentimiento del hijo | `padres/P06_Consentimiento.png` | `padres/MP06_Consentimiento.png` |
| Mi cuenta (aquí se agregan la foto del Tutor 1 y eliminar la cuenta) | `padres/P11_Mi-cuenta.png` | `padres/MP11_Mi-cuenta.png` |

Las fotos y la eliminación de perfiles y cuentas no tienen diseño.

### 006 · Directorio de menores

| Pantalla | Escritorio | Móvil |
|---|---|---|
| Directorio de menores | `admin/08_Directorio-de-menores.png` | pendiente |
| Directorio sin solicitudes de vínculo | `admin/08c_Directorio-sin-solicitudes.png` | pendiente |
| Expediente del menor | `admin/09_Expediente-del-menor.png` | `admin/M09_Expediente-del-menor.png` |
| Editar perfil del menor | `admin/09b_Editar-perfil-del-menor.png` | `admin/M09b_Editar-menor.png` |
| Registrar menor vinculado a una cuenta | `admin/10_Registrar-menor-con-cuenta.png` | `admin/M10_Registrar-menor-con-cuenta.png` |
| Registrar menor sin cuenta | `admin/10b_Registrar-menor-sin-cuenta.png` | `admin/M10b_Registrar-menor-sin-cuenta.png` |

### 007 · Eventos

| Pantalla | Escritorio | Móvil |
|---|---|---|
| Lista de eventos: todos | `admin/04_Eventos-Todos.png` | pendiente |
| Lista de eventos: próximos y en curso | `admin/04b_Eventos-Proximos-y-en-curso.png` | pendiente |
| Lista de eventos: finalizados | `admin/04c_Eventos-Finalizados.png` | pendiente |
| Crear evento | `admin/05_Crear-evento.png` | `admin/M05_Crear-evento.png` |
| Editar evento | `admin/05b_Editar-evento.png` | `admin/M05b_Editar-evento.png` |
| Detalle del evento (estados; ver también 008 y 009) | `admin/06_Detalle-del-evento.png` a `admin/06g_Detalle-del-evento.png` | `admin/M06_Detalle-del-evento.png` |
| Mis eventos del staff | `staff/S01_Mis-eventos.png` | `staff/MS01_Mis-eventos.png` |
| Mis eventos del staff, sin eventos asignados | `staff/S10_Mis-eventos-primera-vez.png` | `staff/MS10_Mis-eventos-primera-vez.png` |
| Eventos para padres | `padres/P07_Eventos.png` | `padres/MP07_Eventos.png` |

Los diseños de crear evento no incluyen el campo "Qué llevar"; se agrega según la especificación.

### 008 · Inscripciones y lista de espera

| Pantalla | Escritorio | Móvil |
|---|---|---|
| Detalle del evento con inscripciones abiertas | `padres/P08_Detalle-del-evento.png` | `padres/MP08_Detalle-del-evento.png` |
| Detalle del evento con un hijo confirmado | `padres/P08b_Detalle-del-evento.png` | `padres/MP08b_Detalle-del-evento-confirmada.png` |
| Detalle del evento con ambos hijos confirmados | `padres/P08c_Detalle-del-evento-ambos-hijos-confirmados.png` | `padres/MP08c_Detalle-del-evento-ambos-hijos-confirmados.png` |
| Evento lleno | `padres/P09_Evento-lleno.png` | `padres/MP09_Evento-lleno.png` |
| Evento lleno, un hijo en lista de espera | `padres/P09b_Evento-lleno-lista-de-espera.png` | `padres/MP09b_Evento-lleno-en-lista-de-espera.png` |
| Evento lleno, ambos hijos en lista de espera | `padres/P09c_Evento-lleno-ambos-en-lista-de-espera.png` | `padres/MP09c_Evento-lleno-ambos-en-lista-de-espera.png` |

### 009 · Día del evento

| Pantalla | Escritorio | Móvil |
|---|---|---|
| Detalle del evento en curso (administradora, estados) | `admin/06_Detalle-del-evento.png` a `admin/06g_Detalle-del-evento.png` | `admin/M06_Detalle-del-evento.png` |
| Registrar llegada (administradora) | — | `admin/M06b_Registrar-llegada-valida-consentimiento-y-quien-trae.png` |
| Detalle con llegada marcada (administradora) | — | `admin/M06c_Detalle-llegada-marcada.png`, `admin/M06e_Detalle-llegada-marcada.png` |
| Registrar salida (administradora) | — | `admin/M06d_Registrar-salida-persona-elegida.png` |
| Finalizar evento (con menores sin salida) | `admin/07_Finalizar-evento.png`, `admin/07b_Finalizar-evento.png` | `admin/M07_Finalizar-evento.png`, `admin/M07b_Finalizar-evento.png` |
| Bloque del evento en curso en el Inicio | `admin/03_Inicio.png` | `admin/M03_Inicio.png` |
| Lista del evento en curso (staff) | `staff/S02_Lista-del-evento-en-curso.png` | `staff/MS02_Lista-del-evento-en-curso.png` |
| Registrar llegada: valida consentimiento y quién trae (staff) | `staff/S02b_Registrar-llegada-valida-consentimiento-y-quien-trae.png` | `staff/MS02b_Registrar-llegada-valida-consentimiento-y-quien-trae.png` |
| Lista con la llegada registrada (staff) | `staff/S02c_Lista-llegada-registrada.png` | `staff/MS02c_Lista-llegada-registrada.png` |
| Registrar salida: persona elegida (staff) | `staff/S02d_Registrar-salida-persona-elegida.png` | `staff/MS02d_Registrar-salida-persona-elegida.png` |
| Lista con la salida registrada (staff) | `staff/S02f_Lista-salida-registrada.png` | `staff/MS02e_Lista-salida-registrada.png` |
| Ficha rápida del menor | `staff/S03_Ficha-rapida-del-menor.png` | `staff/MS03_Ficha-rapida-del-menor.png` |
| Registrar en la puerta | `staff/S04_Registrar-en-la-puerta.png` | `staff/MS04_Registrar-en-la-puerta.png` |
| El evento terminó: acceso cerrado | `staff/S06_Acceso-cerrado.png` | `staff/MS06_Acceso-cerrado.png` |

En la salida se agregan las fotos de quienes pueden recoger, según la especificación.

### 010 · Vínculo de menores

| Pantalla | Escritorio | Móvil |
|---|---|---|
| Directorio con solicitudes de vínculo | `admin/08_Directorio-de-menores.png` | pendiente |
| Solicitud de vínculo resuelta | `admin/08b_Directorio-vinculo-resuelto.png` | pendiente |
| Sin solicitudes pendientes | `admin/08c_Directorio-sin-solicitudes.png` | pendiente |

La pantalla del padre para pedir el vínculo no tiene diseño.

### 011 · Lista de asistencia

Sin diseño; se especifica en texto.

### 012 · Códigos QR

| Pantalla | Escritorio | Móvil |
|---|---|---|
| Código de salida que muestra el staff | `staff/S05_Codigo-de-salida.png` | `staff/MS05_Codigo-de-salida.png` |
| Día del evento: registrar llegada | `padres/P10_Dia-del-evento.png` | `padres/MP10_Dia-del-evento.png` |
| Escanear el código de entrada | `padres/P10b_Dia-del-evento-escanear-llegada.png` | `padres/MP10b_Dia-del-evento-escanear-llegada.png` |
| Día del evento: registrar salida | `padres/P10c_Dia-del-evento.png` | `padres/MP10c_Dia-del-evento.png` |
| Escanear el código de salida | `padres/P10d_Dia-del-evento-escanear-salida.png` | `padres/MP10d_Dia-del-evento-escanear-salida.png` |
| Menor entregado | `padres/P10e_Dia-del-evento-entregada.png` | `padres/MP10e_Dia-del-evento-entregada.png` |

### 013 · Formato prellenado

| Pantalla | Escritorio | Móvil |
|---|---|---|
| Botón para descargar el formato prellenado | `padres/P06_Consentimiento.png` | `padres/MP06_Consentimiento.png` |
| Descarga desde el expediente | `admin/09_Expediente-del-menor.png` | `admin/M09_Expediente-del-menor.png` |

### 014 · Reportes

| Pantalla | Escritorio | Móvil |
|---|---|---|
| Reportes (se ajusta a una lista de eventos con filtro por mes) | `admin/13_Reportes.png` | `admin/M13_Reportes.png` |

### 015 · Panel de inicio

| Pantalla | Escritorio | Móvil |
|---|---|---|
| Inicio de la administradora | `admin/03_Inicio.png` | `admin/M03_Inicio.png` |

### 016 · Consulta de auditoría

Sin diseño; se especifica en texto.

## Pendientes de exportar

- Versión móvil de la lista de eventos de la administradora (`M04`, `M04b`, `M04c`).
- Versión móvil del directorio de menores (`M08`, `M08b`, `M08c`).
