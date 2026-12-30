# Interfaz: layout, paleta y componentes

Cómo se construyen las pantallas. El contrato completo de cada componente (props y comportamiento) está en `specs/001-base-del-proyecto/contracts/componentes.md`; aquí se explica cómo usarlos y por qué son así.

Para verlos todos con sus variantes, abre en local `https://localhost/desarrollo/componentes`. Esa página solo existe con `APP_ENV=local`.

## Reglas generales

- **Primero el celular.** Todo se diseña para 360 px y después se amplía con los prefijos `sm:` y `lg:` de Tailwind. Las tablas de "Eventos" y "Staff" cambian de tarjetas a columnas en `xl:`: con el menú lateral, a 1024 px las columnas no caben.
- **Sin lógica en Blade.** Si un componente necesita calcular algo, lleva su clase en `app/View/Components/` (por ejemplo `MenuLateral`, `Campo` y `AvisosBreves`).
- **Siempre `{{ }}`, nunca `{!! !!}`** con datos de usuario: Blade escapa el texto y así se evita la inyección de HTML (FR-029).
- **Accesibilidad (FR-054 a FR-057):** contraste AA, foco visible (`focus-visible:`), áreas táctiles de 44 × 44 px (`min-h-11 min-w-11`) y atributos ARIA en lo interactivo.
- **Alpine solo para la interacción** (menú móvil, avisos y confirmaciones). Las reglas de negocio viven en el servidor.

## Layouts

| Layout | Cuándo | Qué trae |
|---|---|---|
| `<x-layouts.app titulo="…">` | Pantallas con sesión | Menú lateral (fijo en escritorio, deslizable en el celular), encabezado móvil y avisos breves. |
| `<x-layouts.publico titulo="…">` | Sin sesión: errores 403 y 404 sin sesión, 419 y 500 | Logotipos, nombre del programa, contenido centrado y avisos breves. `ancho="amplio"` para páginas anchas. |
| `<x-layouts.acceso titulo="…">` (002) | Pantallas de acceso: iniciar sesión, crear cuenta, recuperar contraseña, "Revisa tu correo" | Panel verde a la izquierda en escritorio y franja verde arriba en el celular, con logotipos y nombre del programa; contenido de hasta `max-w-md`; avisos breves y la franja "Modo demo". |

El menú lateral es un solo `<aside id="menu-lateral">`: en escritorio está fijo y en el celular se desplaza fuera de la pantalla. Al abrirlo, el foco pasa a la primera opción; con Escape, la "X" o un toque en el fondo oscurecido se cierra y el foco vuelve al botón de menú. No se usa ningún plugin de Alpine para el foco (sería una dependencia nueva).

### Agregar una opción al menú

Solo se toca `config/menu.php` (FR-017):

```php
'opciones' => [
    ['texto' => 'Eventos', 'icono' => 'calendario', 'ruta' => 'eventos.index', 'roles' => ['administradora']],
],
```

- `roles` lleva los valores del enum `RolEfectivo` como texto (así funciona `config:cache`). Desde la 003 incluye `suplente`.
- `indicador` (opcional) es el nombre de una clase invocable que recibe al `User` y devuelve `bool`; si devuelve `true`, aparece el punto verde.
- Ocultar una opción **no protege** la ruta: cada ruta lleva su propia autorización (FR-019).

### Pantallas de la 003

- **Staff** (`administracion/staff/index`): una sola lista que en escritorio se acomoda en columnas bajo un encabezado y en el celular es una tarjeta por cuenta, para no repetir los formularios de cada fila. Las acciones de cada fila están en `partes/acciones-de-la-fila.blade.php`, cada una con su `@can`; la suplente ve la lista sin botones.
- **Ventana "Invitar staff"** (`partes/ventana-invitar.blade.php`): centrada en escritorio y como hoja inferior en el celular. Los errores van en la bolsa `invitar`. Se vuelve a abrir sola (`$abrirInvitar`, que decide el controlador) si hubo errores o si falló el correo (valor *flash* `abrir_invitar`), y el foco va al primer campo con error.
- **Activación** (`staff/activar-cuenta`, `staff/cuenta-activada` y `staff/enlace-no-valido`): con `<x-layouts.acceso>`. "Continuar con Google" es de la 004 y "Te asignaron a", de la 007.
- `<x-estado-vacio>` acepta desde la 003 un *slot* para la acción (por ejemplo, un botón que abre una ventana), además de `accion-texto` y `accion-href`.

## Paleta

Declarada una sola vez en el `@theme` de `resources/css/app.css`, con nombres en español. Se usa como cualquier color de Tailwind: `bg-verde-fiad`, `text-texto-secundario`, `border-borde`…

| Nombre | Valor | Uso |
|---|---|---|
| `verde-fiad` | `#00502e` | Menú, encabezado móvil y botón principal |
| `verde-fiad-activo` | `#296c50` | Opción actual del menú |
| `verde-fiad-suave` | `#c9f2d8` | Avatar |
| `menu-texto-tenue` | `#a8d5bb` | Subtítulo y "MENÚ" sobre el verde |
| `fondo` | `#f3f4f6` | Fondo de las páginas |
| `texto` / `texto-secundario` | `#191c1e` / `#545a56` | Texto principal y secundario |
| `borde` | `#e2e5e3` | Bordes de tarjetas y campos |
| `exito-*`, `error-*`, `advertencia-*`, `informativo-*`, `neutro-*` | ver `app.css` | Avisos y etiquetas de estado (`-suave` fondo, `-oscuro` texto) |

### Contrastes verificados (AA exige 4.5:1)

```
 9.60 OK  blanco sobre verde-fiad (texto del menú y botón principal)
 6.26 OK  blanco sobre verde-fiad-activo (opción activa)
 5.90 OK  menu-texto-tenue sobre verde-fiad (subtítulo y etiqueta MENÚ)
 7.85 OK  verde-fiad sobre verde-fiad-suave (iniciales del avatar)
15.56 OK  texto sobre fondo (texto de la página)
 6.42 OK  texto-secundario sobre fondo (texto secundario en fondo)
 7.06 OK  texto-secundario sobre blanco (texto secundario en tarjeta)
17.13 OK  texto sobre blanco (texto en tarjeta)
 6.46 OK  blanco sobre error (botón destructivo)
 7.90 OK  exito-oscuro sobre exito-suave (éxito)
 7.24 OK  error-oscuro sobre error-suave (error)
 6.63 OK  advertencia-oscuro sobre advertencia-suave (advertencia)
 8.76 OK  informativo-oscuro sobre informativo-suave (informativo)
 8.05 OK  neutro-oscuro sobre neutro-suave (neutro)
```

### Desviaciones de los diseños

| Qué | Diseño | En el sistema | Por qué |
|---|---|---|---|
| Texto de advertencia | `#9b7532` (3.9:1) | `#6e4a00` (6.6:1) | No alcanzaba AA. |
| Texto secundario | `#9fa4a0` (2.4:1) | `#545a56` (6.4:1) | No alcanzaba AA. |
| Subtítulo y "MENÚ" del menú | texto tenue antialiasado | `#a8d5bb` (5.9:1) | Se fijó un tono que cumple AA. |
| Página provisional de cada rol y entrada provisional | sin diseño | layout + `<x-estado-vacio>` | La especificación lo indica así (supuestos de la 001). |
| "Completa tus datos" y "Crear contraseña" en "Mi cuenta" | sin diseño | adaptadas de "Crea tu cuenta" y "Cambiar contraseña" | 004, FR-020 y FR-032. |
| "Auditoría" | sin diseño | lista de "Eventos" y "Staff", con el detalle en un `<details>` | 016, FR-021. |
| Avisos breves en escritorio | sin posición definida | arriba a la derecha | En el celular van arriba, como en `M14`. |

## Componentes

| Componente | Para qué |
|---|---|
| `<x-boton>` | Botón o enlace (`variante`: `principal`, `secundario`, `destructivo`; `href`, `deshabilitado`, `ancho-completo`). |
| `<x-campo>` | Campo con etiqueta, ayuda, error (`aria-invalid` y `aria-describedby`) y valor anterior con `old()`. Con `nombre="datos[x]"` usa la clave `datos.x`. Nunca devuelve el valor de un campo `password`. La 002 agrega `autocompletar` (atributo `autocomplete`), el *slot* `junto_a_etiqueta` (un enlace a la derecha de la etiqueta) y `bolsa` (bolsa de errores con nombre, para repetir un campo en dos formularios de la misma página; también va en el `id`). La 007 agrega `tipo="textarea"` y `ejemplo` (`placeholder`). |
| `<x-seleccion>` | Lista desplegable con etiqueta, error y valor anterior (`nombre`, `etiqueta`, `opciones`, `valor`, `vacia`). Un arreglo dentro de `opciones` pinta un grupo. 016. |
| `<x-confirmacion>` | Ventana de confirmación que envía un formulario con CSRF y `@method`. |
| `<x-etiqueta-estado color="…">` | Píldora de estado: `verde`, `ambar`, `rojo`, `azul` o `gris`. |
| `<x-estado-vacio>` | Ícono, título, texto y una acción opcional. |
| `<x-avisos-breves>` | Avisos que se quitan solos a los 5 segundos. Ya lo incluyen los dos layouts. |
| `<x-icono nombre="…">` | Ícono de Lucide. Decorativo salvo que reciba `etiqueta`. La 002 agrega `flecha-izquierda` y la 003, `triangulo-alerta` (el `alerta` de los avisos breves es solo "!"). La 007 agrega `mas`, `puntos` y `candado`; la 016, `desplegar`. |
| `<x-fecha-de-evento>` | Bloque con el mes y el día (`fecha`, `tono`: `fuerte`, `suave` o `gris`; el tono sale de `EstadoEvento::tono()`). 007. |
| `<x-menu-de-acciones>` | Menú "···" con las opciones en el *slot* (`id`, `etiqueta`). Se usa con teclado: Escape lo cierra y devuelve el foco. Dentro, `cerrar()` lo cierra antes de abrir una confirmación. 007. |
| `<x-casillas-de-staff>` | Casillas para asignar staff a un evento, con "Invitación enviada" donde aplica. 007. |
| `<x-boton-google>` | "Continuar con Google": formulario POST con CSRF (`accion`, `origen`, `ayuda`). No pinta nada sin credenciales. 004. |
| `<x-rechazo-google>` | Bloque fijo con el motivo del rechazo (flash `rechazo_google`). 004. |
| `<x-separador>` | Línea con un texto al centro ("o"). 004. |
| `<x-avatar>` y `<x-logotipos>` | Iniciales de la persona y logotipos de la UABC y la FIAD. |

### Correos

Los correos usan `resources/views/correos/layout.blade.php` con `@component`, más el botón `correos/boton`:

```blade
@component('correos.layout', ['titulo' => 'Confirma tu correo', 'message' => $message ?? null])
    <p>…</p>
    @include('correos.boton', ['url' => $enlace, 'texto' => 'Verificar mi correo'])
@endcomponent
```

El layout incrusta los logotipos con `$message->embed()` (sin recursos externos), usa estilos en línea y termina con la firma del programa. Hay que pasarle `message`: `@component` no comparte las variables de la vista que lo llama.

### Abrir una confirmación

```blade
<x-boton tipo="button" variante="destructivo" x-data x-on:click="$dispatch('abrir-confirmacion', 'desactivar-{{ $cuenta->id }}')">
    Desactivar
</x-boton>

<x-confirmacion
    id="desactivar-{{ $cuenta->id }}"
    titulo="¿Desactivar la cuenta de {{ $cuenta->nombreCompleto() }}?"
    texto="No podrá iniciar sesión ni ver eventos. Puedes reactivarla después."
    :accion="route('cuentas.desactivar', $cuenta)"
    metodo="PATCH"
    boton="Desactivar"
    destructiva
/>
```

En escritorio aparece centrada con "Cancelar" a la izquierda; en el celular sube desde abajo con la acción arriba. Escape, "Cancelar" o un clic fuera la cierran sin enviar, y el foco vuelve al botón que la abrió.

### Dejar un aviso breve desde el servidor

```php
use App\Enums\TipoAviso;

return redirect()->route('eventos.show', $evento)->with('aviso', [
    'tipo' => TipoAviso::Exito->value,   // exito | error | advertencia | informativo
    'titulo' => 'Llegada registrada',
    'texto' => 'A las 09:04',
]);
```

Desde el navegador: `$dispatch('aviso', { tipo: 'exito', titulo: '…', texto: '…' })`.

**Nunca** pongas datos de salud ni otros datos sensibles de menores en un aviso. Un aviso con un tipo desconocido se descarta sin romper la página.

## Cómo se prueba

Los comportamientos que solo existen con JavaScript (animaciones, foco, temporizadores y teclas) se prueban por su HTML y atributos en `tests/Feature/Interfaz/`, y su interacción se revisa a mano con la lista "Verificación manual de comportamientos con JavaScript" de `specs/001-base-del-proyecto/quickstart.md` (constitución v1.4.0).
