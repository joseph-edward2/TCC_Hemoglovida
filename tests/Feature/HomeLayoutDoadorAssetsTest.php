<?php

test('home renderiza assets locais versionados e sem cdn', function () {
    config()->set('hemoglovida.proteger_paginas', false);
    $html = $this->get('/usuario/index.html')->assertOk()->getContent();

    expect($html)
        ->toContain('/assets/vendor/css/inter.css?v=')
        ->toContain('/assets/vendor/css/phosphor.css?v=')
        ->toContain('/assets/vendor/leaflet/leaflet.css?v=')
        ->toContain('/assets/vendor/leaflet/leaflet.js?v=')
        ->toContain('/css/usuario/home.css?v=')
        ->not->toContain('unpkg.com')
        ->not->toContain('cdn.jsdelivr.net')
        ->not->toContain('fonts.googleapis.com')
        ->not->toContain('fonts.gstatic.com');
});

test('icones phosphor usados no doador existem no css vendorizado', function () {
    $css = (string) file_get_contents(public_path('assets/vendor/css/phosphor.css'));
    $icones = [];
    foreach (['resources/views/usuario', 'public/js/usuario'] as $dir) {
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir));
        foreach ($it as $f) {
            if ($f->isDir()) {
                continue;
            }
            $ext = pathinfo($f->getFilename(), PATHINFO_EXTENSION);
            if (! in_array($ext, ['php', 'js', 'blade.php'])) {
                continue;
            }
            $c = (string) file_get_contents($f->getPathname());
            preg_match_all('/\bph(?:-fill|-bold)?\s+(ph-[a-z0-9-]+)/', $c, $m);
            foreach ($m[1] as $i) {
                $icones[$i] = true;
            }
        }
    }
    $faltando = [];
    foreach (array_keys($icones) as $icone) {
        if (! str_contains($css, '.'.$icone.':before') && ! str_contains($css, '.'.$icone.',')) {
            $faltando[] = $icone;
        }
    }
    expect($faltando)->toBe([]);
});
