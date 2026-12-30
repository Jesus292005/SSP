<?php

// Solo las reglas que usan los formularios de la 002 (research §13), la 003 y la 007. Cada funcionalidad agrega
// las suyas. Si falta una clave, Laravel mostraría el nombre de la clave en lugar del mensaje.
return [

    'after' => 'El campo :attribute debe ser posterior a :date.',
    'after_or_equal' => 'El campo :attribute debe ser igual o posterior a :date.',
    'array' => 'El campo :attribute no es válido.',
    'between' => [
        'numeric' => 'El campo :attribute debe estar entre :min y :max.',
    ],
    'boolean' => 'El campo :attribute debe ser sí o no.',
    'confirmed' => 'La confirmación de :attribute no coincide.',
    'current_password' => 'La contraseña no es correcta.',
    'date' => 'El campo :attribute debe ser una fecha y hora válidas.',
    'date_format' => 'El campo :attribute no tiene un formato válido.',
    'digits' => 'El campo :attribute debe tener :digits dígitos.',
    'email' => 'Escribe un correo electrónico válido.',
    'exists' => 'La opción elegida en :attribute ya no está disponible.',
    'integer' => 'El campo :attribute debe ser un número entero.',
    'max' => [
        'string' => 'El campo :attribute no debe tener más de :max caracteres.',
    ],
    'min' => [
        'string' => 'El campo :attribute debe tener al menos :min caracteres.',
    ],
    'required' => 'El campo :attribute es obligatorio.',
    'required_with' => 'El campo :attribute es obligatorio.',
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

        // Eventos (007).
        'fecha' => [
            'after_or_equal' => 'La fecha no puede haber pasado.',
        ],
        'hora_inicio' => [
            'required_with' => 'Escribe también la hora de inicio.',
        ],
        'hora_fin' => [
            'after' => 'La hora de fin debe ser posterior a la de inicio.',
            'required_with' => 'Escribe también la hora de fin.',
        ],

        // Filtros de la auditoría (016).
        'desde' => [
            'date_format' => 'Escribe una fecha válida.',
        ],
        'hasta' => [
            'date_format' => 'Escribe una fecha válida.',
            'after_or_equal' => 'La fecha "Hasta" no puede ser anterior a "Desde".',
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
        'fecha' => 'fecha',
        'hora_inicio' => 'hora de inicio',
        'hora_fin' => 'hora de fin',
        'lugar' => 'lugar',
        'tematica' => 'temática y actividades',
        'que_llevar' => 'qué llevar',
        'cupo' => 'cupo',
        'staff' => 'staff asignado',
        'staff.*' => 'staff asignado',
        'eventos' => 'eventos',
        'eventos.*' => 'eventos',
        'abrir' => 'abrir inscripciones',
        'mensaje' => 'mensaje',
        'persona' => 'persona',
        'accion' => 'acción',
        'elemento' => 'elemento',
        'elemento_id' => 'elemento',
        'page' => 'página',
    ],

];
