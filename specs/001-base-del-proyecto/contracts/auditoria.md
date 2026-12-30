# Contrato: servicio de auditoría

Clase de acción `App\Acciones\RegistrarEnAuditoria`, con un único método público. Es la única forma de escribir en `registros_auditoria` (FR-032).

## Firma

```php
/**
 * Registra una acción en la auditoría.
 *
 * @param  string  $accion  Formato entidad.accion en español (p. ej. "menor.consultado").
 * @param  Model|null  $entidad  Modelo afectado; de él salen entidad_tipo, entidad_id y los casts cifrados.
 * @param  array<string, mixed>  $campos  Campos modificados o datos de contexto (p. ej. ['origen' => 'modo_demo']).
 * @param  User|null  $usuario  Quién actúa; si es nulo se usa el usuario con sesión (o ninguno).
 *
 * @throws AuditoriaNoRegistrada si el registro no se pudo guardar.
 */
public function ejecutar(string $accion, ?Model $entidad = null, array $campos = [], ?User $usuario = null): RegistroAuditoria
```

## Reglas

1. **Atomicidad**: quien llama envuelve su operación y la auditoría en la misma transacción.
   ```php
   DB::transaction(function () use (…) {
       $menor->update($datos);
       $this->registrarEnAuditoria->ejecutar('menor.editado', $menor, $menor->getChanges());
   });
   ```
   Si la inserción falla, se lanza `AuditoriaNoRegistrada`, la transacción se revierte y la persona ve el aviso genérico (ver `rutas.md`).
2. **Campos cifrados**: cualquier clave de `$campos` cuyo *cast* en `$entidad` sea `encrypted` o `encrypted:*` se guarda como `clave => null`. El valor nunca llega a la tabla. Desde la 016, también los campos que el modelo declara en `ConDatosPersonales::camposPersonales()`, estén cifrados o no.
3. **Rol efectivo**: `$usuario->rolEfectivo()`; nulo si no hay usuario.
4. **IP**: `request()->ip()` cuando hay una petición HTTP; nula en consola.
5. **Validación**: `$accion` debe cumplir `^[a-z_]+\.[a-z_]+$`; si no, se lanza `InvalidArgumentException` (error de programación, no de la persona).
6. **Sin datos personales fuera de la tabla**: la acción no escribe nada en los registros técnicos (`Log`), y el mensaje de `AuditoriaNoRegistrada` es genérico.
7. **Inmutable**: actualizar o borrar un `RegistroAuditoria` lanza `RegistroAuditoriaInmutable`.

## Catálogo de acciones registradas por la 001

| Acción | Cuándo | `campos` |
|---|---|---|
| `sesion.iniciada` | Entrar con "Entrar como…" (acción `IniciarSesionDemo`) | `{"origen": "modo_demo"}` |
| `sesion.cerrada` | "Cerrar sesión" (acción `CerrarSesion` desde la 002, que reemplazó a `CerrarSesionDemo`; también en el modo demo) | `null` (ya no lleva `origen`) |

### Acciones de sesión del modo demo

Las dos siguen la regla de controladores delgados: el controlador valida y autoriza, llama a la acción y responde.

```php
// app/Acciones/IniciarSesionDemo.php
public function ejecutar(User $usuario, Session $sesion): void
// DB::transaction: Auth::login($usuario) + RegistrarEnAuditoria('sesion.iniciada', null, ['origen' => 'modo_demo'], $usuario);
// después: $sesion->regenerate();

// app/Acciones/CerrarSesion.php (002; reemplazó a CerrarSesionDemo)
public function ejecutar(User $cuenta, Session $sesion): void
// DB::transaction: RegistrarEnAuditoria('sesion.cerrada', null, [], $cuenta);
// después: Auth::logout(); $sesion->invalidate(); $sesion->regenerateToken();
```

`Session` es `Illuminate\Contracts\Session\Session`. `IniciarSesionDemo` se conserva; el cierre de sesión es el mismo con o sin modo demo (`CerrarSesion`, contrato de auditoría de la 002).

Cada funcionalidad agrega sus acciones a este catálogo en `docs/manual-tecnico/auditoria.md`. La 002 reemplaza los dos registros de la tabla por los del inicio y cierre de sesión reales (con otro `origen`).
