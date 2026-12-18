<?php

// Solo las reglas que usan los formularios de la 002 (research §13) y la 003. Cada funcionalidad agrega
// las suyas. Si falta una clave, Laravel mostraría el nombre de la clave en lugar del mensaje.
return [

    'after' => 'El campo :attribute debe ser posterior a :date.',
    'after_or_equal' => 'El campo :attribute debe ser igual o posterior a :date.',
    'boolean' => 'El campo :attribute debe ser sí o no.',
    'confirmed' => 'La confirmación de :attribute no coincide.',
    'current_password' => 'La contraseña no es correcta.',
    'date' => 'El campo :attribute debe ser una fecha y hora válidas.',
    'digits' => 'El campo :attribute debe tener :digits dígitos.',
    'email' => 'Escribe un correo electrónico válido.',
    'max' => [
        'string' => 'El campo :attribute no debe tener más de :max caracteres.',
    ],
    'min' => [
        'string' => 'El campo :attribute debe tener al menos :min caracteres.',
    ],
    'required' => 'El campo :attribute es obligatorio.',
    'string' => 'El campo :attribute debe ser texto.',
    'unique' => 'Ese :attribute ya está registrado.',

    // Mensajes propios de la suplencia (003, research §7): sin fechas técnicas en el texto.
    'custom' => [
        'inicio' => [
            'after_or_equal' => 'El inicio no puede estar en el pasado.',
            'cruce' => 'Esta persona ya tiene permisos de administradora en parte de ese periodo.',
        ],
        'fin' => [
            'after' => 'El fin debe ser posterior al inicio.',
        ],
    ],

    'attributes' => [
        'nombre' => 'nombre(s)',
        'apellido_paterno' => 'apellido paterno',
        'apellido_materno' => 'apellido materno',
        'email' => 'correo electrónico',
        'telefono' => 'teléfono',
        'password' => 'contraseña',
        'contrasena_actual' => 'contraseña actual',
        'recibe_avisos' => 'avisos de nuevos eventos',
        'token' => 'enlace',
        'inicio' => 'inicio',
        'fin' => 'fin',
    ],

];
