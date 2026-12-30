<?php

use App\Enums\ElementoAuditado;

// Tipos de elemento de la auditoría (016, research §2 y §4).

it('usa el nombre corto del modelo, como lo guarda RegistrarEnAuditoria', function (ElementoAuditado $elemento) {
    expect($elemento->value)->toBe(class_basename($elemento->modelo()))
        ->and($elemento->conDemostrativo())->toStartWith('est')
        ->and($elemento->textoSiNoExiste())->toEndWith(substr($elemento->conDemostrativo(), 3, 1) === 'a' ? 'eliminada' : 'eliminado');
})->with(ElementoAuditado::cases());

it('solo los eventos guardan el valor de sus campos', function () {
    expect(ElementoAuditado::Evento->guardaValores())->toBeTrue()
        ->and(ElementoAuditado::Cuenta->guardaValores())->toBeFalse()
        ->and(ElementoAuditado::Suplencia->guardaValores())->toBeFalse();
});
