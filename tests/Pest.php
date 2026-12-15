<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
| Las pruebas de Feature arrancan Laravel y usan una base de datos MySQL limpia
| (la base "testing" de Sail), igual que la aplicación.
*/
pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
| Las pruebas unitarias también arrancan Laravel para poder usar enums, modelos y
| helpers del framework, pero no tocan la base de datos.
*/
pest()->extend(TestCase::class)
    ->in('Unit');
