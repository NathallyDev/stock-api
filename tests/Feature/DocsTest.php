<?php

it('publica a documentação OpenAPI com todas as rotas', function () {
    $spec = $this->getJson('/docs/api.json')->assertOk()->json();

    expect($spec['paths'])->toHaveKeys([
        '/v1/auth/login',
        '/v1/products',
        '/v1/stock-movements',
        '/v1/reports/stock-value',
    ]);
});

it('mostra a página da documentação e a página inicial', function () {
    $this->get('/docs/api')->assertOk();
    $this->get('/')->assertOk()->assertSee('Estoque API');
});
