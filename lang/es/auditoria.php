<?php

// Nombres en español de los campos y valores que guarda la auditoría (016, FR-007). Cada funcionalidad
// agrega los suyos. Lo que falte se muestra como se guardó.
return [

    'campos' => [
        // Cuentas
        'nombre' => 'Nombre',
        'apellido_paterno' => 'Apellido paterno',
        'apellido_materno' => 'Apellido materno',
        'telefono' => 'Teléfono',
        'email' => 'Correo electrónico',
        'rol' => 'Rol',
        'origen' => 'Forma de entrar o registrarse',
        'metodo' => 'Método',
        'motivo' => 'Motivo',
        'sesiones_cerradas' => 'Sesiones cerradas',
        'recibe_avisos' => 'Recibe avisos de nuevos eventos',

        // Staff y suplencias
        'user_id' => 'Persona',
        'expira_en' => 'La invitación vence',
        'inicio' => 'Inicio',
        'fin' => 'Fin',

        // Eventos
        'fecha' => 'Fecha',
        'hora_inicio' => 'Hora de inicio',
        'hora_fin' => 'Hora de fin',
        'lugar' => 'Lugar',
        'tematica' => 'Temática y actividades',
        'que_llevar' => 'Qué llevar',
        'cupo' => 'Cupo',
        'mensaje' => 'Mensaje para las familias',
    ],

    // Valores fijos, por campo.
    'valores' => [
        'rol' => [
            'administradora' => 'Administradora',
            'suplente' => 'Suplente',
            'staff' => 'Staff',
            'padre' => 'Padre',
        ],
        'origen' => [
            'modo_demo' => 'Modo demo',
            'contrasena' => 'Con contraseña',
            'google' => 'Con Google',
            'registro' => 'Al crear la cuenta',
            'activacion' => 'Al activar la cuenta',
        ],
        'metodo' => [
            'contrasena' => 'Con contraseña',
            'google' => 'Con Google',
        ],
        'motivo' => [
            'cuenta_desactivada' => 'La cuenta está desactivada',
            'invitacion_sin_aceptar' => 'La invitación no se ha aceptado',
            'sin_cuenta' => 'No hay una cuenta con ese correo',
            'otra_cuenta_de_google' => 'La cuenta está vinculada a otra cuenta de Google',
            'correo_sin_verificar' => 'El correo nunca se verificó',
            'cancelado' => 'La persona lo canceló',
            'correo_en_uso' => 'Otra cuenta ya usa ese correo',
            'contrasena_restablecida' => 'Se restableció la contraseña',
            'quitada' => 'La quitó la administradora',
        ],
    ],

];
