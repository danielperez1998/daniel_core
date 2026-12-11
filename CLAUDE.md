# CLAUDE.md


# esto es desarrollo no produccion

## Forma de trabajo
- Antes de cambiar algo, presenta un plan detallado
- No modifiques ningún archivo sin autorización explícita del usuario.

## Propósito
App Laravel que aloja varios sistemas independientes (módulos) bajo una única autenticación compartida.

## Estructura
- No se usa la estructura estándar de Laravel: todo el código vive dentro de `app/`, organizado por módulo.
- Cada módulo contiene sus propias vistas, controladores y modelos.
- Cada módulo tiene su propio archivo de rutas, registrado mediante el provider del módulo.
- Cada módulo tiene un prefijo propio que aparece en sus URLs.

## Dependencias entre módulos
- `Core` es el módulo de autenticación.
- Un módulo no puede usar clases ni funciones de otro módulo, excepto de `Core`.
- La dependencia es en un solo sentido: los módulos pueden llamar a `Core`; `Core` nunca llama a otros módulos.

## Permisos (esquema de acciones)
- Los permisos se definen como acciones, identificadas por un ID.
- Las acciones de cada usuario están asociadas en la base de datos y se cargan en la sesión al autenticarse.
- Una acción controla una o más rutas.
- El usuario puede acceder a una ruta solo si tiene en su sesión el ID de la acción que la controla.
- La validación la hace el middleware `Action:<id>`, aplicado a grupos de rutas en el archivo de rutas del módulo. Todas las rutas del grupo quedan bajo esa acción:

```php
Route::middleware(['auth', "Action:2"])->group(function () {
    Route::get('/usuarios', [UsuarioController::class, 'viewCrudUsuario'])->name('coreUsuarios');
});
```

- Se pueden pasar varias acciones separadas por coma (`Action:4,5`): basta con tener una. En el request, `action_id` queda con la primera de la lista que el usuario tenga.
