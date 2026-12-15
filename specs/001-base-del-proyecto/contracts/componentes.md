# Contrato: componentes Blade comunes

Viven en `resources/views/components/`. Los que tienen lógica de presentación tienen además su clase en `app/View/Components/`. Todos imprimen el texto con `{{ }}`, nunca con `{!! !!}` (FR-029). Las otras funcionalidades los usan tal cual; agregar una variante es un cambio de la 001 que se avisa al otro desarrollador.

## Layouts

| Componente | Props | Uso |
|---|---|---|
| `<x-layouts.app>` | `titulo` (string) | Pantallas con sesión: menú lateral (fijo en escritorio, deslizable en el celular), encabezado móvil, contenedor de avisos breves y aviso "Modo demo". Contenido en `$slot`. |
| `<x-layouts.publico>` | `titulo` (string), `ancho` (`normal` o `amplio`; por defecto `normal`) | Sin sesión, páginas de error 419 y 500, y entrada provisional: logotipos, nombre del programa y contenido centrado. Incluye el aviso "Modo demo" y los avisos breves. |

## Navegación

| Componente | Props | Comportamiento |
|---|---|---|
| `<x-menu-lateral>` (clase `MenuLateral`) | — | Lee `config/menu.php` y muestra solo las opciones cuyo `roles` incluye el rol del usuario. Resalta la opción cuya ruta coincide con la actual (`aria-current="page"`). Pie: `<x-avatar>`, nombre completo, `Rol::descripcion()` y el formulario "Cerrar sesión". En el celular, Escape o un toque fuera lo cierran, y el foco vuelve al botón de menú. |
| `<x-avatar>` | `usuario` (User), `tamano` (`chico` o `normal`) | Círculo verde claro con `User::iniciales()`; `aria-hidden`, porque el nombre ya aparece al lado. |
| `<x-icono>` | `nombre` (string), `class` | Incluye `components/iconos/<nombre>.blade.php` (SVG de Lucide; licencia en `iconos/LICENSE-Lucide.txt`). Conjunto incluido (`inicio`, `calendario`, `personas`, `insignia`, `grafica`, `documento`, `usuario`, `salir`, `menu`, `cerrar`, `palomita`, `alerta`, `info`, `correo`). Decorativo (`aria-hidden`) salvo que se le pase `etiqueta`. |

## Formularios y acciones

| Componente | Props | Comportamiento |
|---|---|---|
| `<x-boton>` | `variante` (`principal`, `secundario` o `destructivo`; por defecto `principal`), `tipo` (`submit` o `button`), `href` (opcional: se pinta como enlace), `deshabilitado` (bool), `ancho-completo` (bool) | Altura mínima de 44 px, foco visible y colores del diseño. Deshabilitado: atenuado, con `disabled` o `aria-disabled`. |
| `<x-campo>` | `nombre`, `etiqueta`, `tipo` (por defecto `text`), `valor`, `ayuda` (opcional), `requerido` (bool) | `<label for>`, conserva el valor anterior con `old()`, y muestra el error de `$errors->first(nombre)` junto al campo con `aria-invalid` y `aria-describedby` (FR-023 y FR-057). |
| `<x-confirmacion>` | `id`, `titulo`, `texto`, `accion` (URL del formulario), `metodo` (`POST`, `PATCH` o `DELETE`), `boton` (texto), `destructiva` (bool) | Diálogo modal (`role="dialog"`, `aria-modal`, `aria-labelledby`): centrado en escritorio, desde abajo en el celular (la acción arriba y "Cancelar" debajo). Se abre desde cualquier botón con `x-on:click="$dispatch('abrir-confirmacion', '<id>')"`. Envía el formulario con CSRF y `@method`. Escape, "Cancelar" o un toque fuera lo cierran sin enviar, y el foco vuelve al botón que lo abrió. |

## Estado y retroalimentación

| Componente | Props | Comportamiento |
|---|---|---|
| `<x-etiqueta-estado>` | `color` (`verde`, `ambar`, `rojo`, `azul` o `gris`) | Píldora con el color de la familia indicada (FR-024). El texto va en `$slot` y cada funcionalidad decide qué color usa para su estado. |
| `<x-estado-vacio>` | `icono`, `titulo`, `texto`, `accion-texto` y `accion-href` (opcionales) | Ícono en un círculo, título, texto y un botón principal opcional (FR-028). |
| `<x-avisos-breves>` | `avisos` (opcional: lista de avisos para pintar varios a la vez) | Lo incluyen los layouts. Cada aviso es un elemento con `role="status"` y `data-duracion="5000"`, apilado en un contenedor de columna. Pinta el flash `aviso` (tipo según `TipoAviso`) y escucha el evento de navegador `aviso` con `{tipo, titulo, texto}`. Arriba en el celular. Se apilan, cada uno se quita a los 5 segundos, `aria-live="polite"` y no toman el foco (FR-025 y FR-055). |
| `<x-aviso-modo-demo>` | — | Solo se pinta si `ModoDemo::estaActivo()`: una franja con el texto "Modo demo" y un enlace "Entrar como…" a `demo.selector` (FR-041). La 002 lo incluye en iniciar sesión. |

## Cómo dejar un aviso breve desde el servidor

```php
return redirect()->route('…')->with('aviso', [
    'tipo' => TipoAviso::Exito->value,   // App\Enums\TipoAviso: exito | error | advertencia | informativo
    'titulo' => 'Llegada registrada',
    'texto' => '…',
]);
```

El texto no debe incluir datos de salud ni otros datos sensibles de menores. Los nombres que se muestren se imprimen escapados.
