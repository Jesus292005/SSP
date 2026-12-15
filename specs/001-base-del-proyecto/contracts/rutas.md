# Contrato: rutas HTTP de la 001

Todas pasan por el grupo de middleware `web` (sesión y CSRF). Las URLs y los nombres de ruta van en español. Ninguna URL lleva datos personales.

## Rutas generales

| Método | URL | Nombre | Middleware y autorización | Respuesta |
|---|---|---|---|---|
| GET | `/` | `raiz` | — | Con sesión: redirige a `Rol::rutaInicio()` del usuario. Sin sesión: redirige a `entrada`. |
| GET | `/acceso` | `entrada` | `guest` | Modo demo activo: redirige a `demo.selector`. Inactivo: página provisional "El acceso aún no está disponible" (layout público). Con sesión: el middleware `guest` redirige a la página del rol. |
| GET | `/administracion` | `administracion.inicio` | `auth`, `can:acceder-como-rol,rol` con `->defaults('rol', 'administradora')` | Página provisional con estado vacío (layout con menú). |
| GET | `/staff` | `staff.inicio` | `auth`, `can:acceder-como-rol,rol` con `->defaults('rol', 'staff')` | Igual que la anterior. |
| GET | `/familias` | `familias.inicio` | `auth`, `can:acceder-como-rol,rol` con `->defaults('rol', 'padre')` | Igual que la anterior. |
| POST | `/cerrar-sesion` | `cerrar-sesion` | `auth` | `CerrarSesionController` solo llama a la acción `CerrarSesionDemo` (registra `sesion.cerrada` con `campos: {origen: modo_demo}`, cierra la sesión, la invalida y regenera el token) y redirige a `entrada`. **Provisional**: la 002 lo reemplaza por `logout` de Fortify. |
| * | (cualquier otra) | — | `Route::fallback` | Página 404 (con menú si hay sesión), con cualquier método. Sin verificación CSRF: solo responde 404. |

El middleware `can` interpreta sus argumentos como nombres de parámetros de la ruta (o de clases), no como texto. Por eso cada página fija el parámetro `rol` con `defaults()` y el Gate `acceder-como-rol` lo recibe como texto.

**Accesos denegados que deben tener prueba** (FR-019):

| Ruta | Roles que reciben 403 | Sin sesión |
|---|---|---|
| `administracion.inicio` | staff, padre | Redirige a `entrada` |
| `staff.inicio` | administradora, padre | Redirige a `entrada` |
| `familias.inicio` | administradora, staff | Redirige a `entrada` |
| `cerrar-sesion` | — | Redirige a `entrada` |

## Rutas del modo demo

Archivo `routes/demo.php`. Se carga **solo** si `ModoDemo::estaActivo()`; en cualquier otro caso estas URLs dan 404.

| Método | URL | Nombre | Middleware | Respuesta |
|---|---|---|---|---|
| GET | `/demo/entrar-como` | `demo.selector` | — (con o sin sesión) | Lista de usuarios agrupados por rol: nombre completo, rol y botón "Entrar". Si no hay usuarios, estado vacío con la indicación de ejecutar `demo:preparar`. |
| POST | `/demo/entrar-como` | `demo.entrar` | — | Cuerpo: `user_id` (obligatorio, debe existir en `users`; lo valida `EntrarComoRequest`). `EntrarComoController` solo llama a la acción `IniciarSesionDemo` (`Auth::login` y `sesion.iniciada` con `campos: {origen: modo_demo}` en una transacción, y después `session()->regenerate()`). Redirige a `Rol::rutaInicio()`. Si el usuario no existe: vuelve al selector con un aviso breve de error. |

## Ruta de desarrollo

Archivo `routes/desarrollo.php`. Se carga solo si `app()->environment('local')`.

| Método | URL | Nombre | Respuesta |
|---|---|---|---|
| GET | `/desarrollo/componentes` | `desarrollo.componentes` | Página con todos los componentes y sus variantes (FR-030), con el layout público. |

## Páginas de error

| Código | Vista | Layout | Enlace para seguir |
|---|---|---|---|
| 403 | `errors/403` | Con menú si hay sesión; público si no | Página inicial del rol o `entrada`. |
| 404 | `errors/404` | Igual que la 403 | Igual que la 403. |
| 419 | `errors/419` | Siempre público | `entrada` ("Vuelve a entrar"). |
| 500 | `errors/500` | Siempre público, sin consultar la base de datos | `raiz`. |

Ninguna imprime el mensaje de la excepción ni datos de la petición.

## Excepción de auditoría

`AuditoriaNoRegistrada`: se renderiza como `back()` con el aviso flash `{tipo: TipoAviso::Error, titulo: "No se pudo guardar", texto: "Ocurrió un error y no se guardó ningún cambio. Inténtalo de nuevo."}`. Si la petición espera JSON, responde 500 con el mismo texto.
