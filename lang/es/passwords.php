<?php

// Estados del broker de contraseñas. "sent", "user" y "throttled" no se muestran en pantalla:
// la recuperación responde siempre igual para no revelar qué correos existen (FR-021).
return [

    'reset' => 'Tu contraseña se cambió. Ya puedes iniciar sesión.',
    'sent' => 'Si el correo está registrado, recibirás un enlace para crear una nueva contraseña.',
    'throttled' => 'Si el correo está registrado, recibirás un enlace para crear una nueva contraseña.',
    'token' => 'El enlace venció o ya se usó.',
    'user' => 'Si el correo está registrado, recibirás un enlace para crear una nueva contraseña.',

];
