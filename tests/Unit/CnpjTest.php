<?php

use App\Rules\Cnpj;

it('aceita CNPJ válido, com ou sem pontuação', function (string $cnpj) {
    expect(Cnpj::isValid($cnpj))->toBeTrue();
})->with(['11222333000181', '11.222.333/0001-81']);

it('recusa CNPJ inválido', function (string $cnpj) {
    expect(Cnpj::isValid($cnpj))->toBeFalse();
})->with(['11222333000182', '00000000000000', '123', '']);
