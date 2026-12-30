<?php

// Mensajes de inicio de sesión (FR-002 y FR-003). El de "failed" es el mismo para un correo
// inexistente, una contraseña incorrecta o una cuenta sin contraseña.
return [

    'failed' => 'El correo o la contraseña no son correctos.',
    'password' => 'La contraseña no es correcta.',
    'throttle' => 'Demasiados intentos. Intenta de nuevo en :seconds segundos.',

    // Solo con la contraseña correcta (003, research §3): con una incorrecta sale "failed".
    'desactivada' => 'Tu cuenta está desactivada. Comunícate con la administradora del programa.',

];
