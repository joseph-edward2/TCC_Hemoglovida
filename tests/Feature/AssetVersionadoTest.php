<?php

use Illuminate\Support\Facades\Blade;

test('diretiva assetv versiona arquivo publico existente', function () {
    $html = Blade::render("@assetv('js/usuario/dashboard.js')");

    expect($html)->toMatch('~^https?://[^/]+/js/usuario/dashboard\.js\?v=\d+$~');
});

test('diretiva assetv usa fallback para arquivo inexistente', function () {
    $html = Blade::render("@assetv('js/usuario/inexistente-para-teste.js')");

    expect($html)->toMatch('~^https?://[^/]+/js/usuario/inexistente-para-teste\.js\?v=\d+$~');
});
