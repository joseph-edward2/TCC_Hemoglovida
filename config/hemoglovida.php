<?php

return [
    'proteger_paginas' => env('HEMOGLOVIDA_PROTEGER_PAGINAS', false),
    'senha_vazada' => env('HEMOGLOVIDA_SENHA_VAZADA', false),

    'url' => [
        'forcar_https' => env('APP_FORCE_HTTPS', false),
    ],

    'rede' => [
        'hosts' => array_values(array_filter(array_map('trim', explode(',', (string) env('APP_TRUSTED_HOSTS', ''))))),
        'proxies' => env('APP_TRUSTED_PROXIES', ''),
    ],

    'seguranca' => [
        'hsts' => env('HEMOGLOVIDA_HSTS_ENABLED', false),
        'hsts_max_age' => max(31536000, (int) env('HEMOGLOVIDA_HSTS_MAX_AGE', 31536000)),
        'robots' => env('HEMOGLOVIDA_ROBOTS', 'noindex, nofollow'),
        'csp_html' => "default-src 'self'; base-uri 'self'; object-src 'none'; frame-ancestors 'none'; form-action 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; font-src 'self' data:; connect-src 'self'",
        'csp_home' => "default-src 'self'; base-uri 'self'; object-src 'none'; frame-ancestors 'none'; form-action 'self'; script-src 'self'; style-src 'self'; img-src 'self' data: https://*.tile.openstreetmap.org; font-src 'self'; connect-src 'self'",
    ],

    'retencao' => [
        'notificacoes_dias' => (int) env('HEMOGLOVIDA_NOTIFICACOES_RETENCAO_DIAS', 90),
        'reset_senha_dias' => (int) env('HEMOGLOVIDA_RESET_SENHA_RETENCAO_DIAS', 1),
        'logs_auditoria_dias' => (int) env('HEMOGLOVIDA_LOGS_AUDITORIA_DIAS', 180),
    ],

    'auditoria' => [
        'canal' => env('HEMOGLOVIDA_AUDITORIA_CANAL', 'seguranca'),
    ],

    'idade_minima' => 16,
    'idade_maxima' => 69,

    'intervalo_doacao_dias' => [
        'M' => 60,
        'F' => 90,
        'O' => 90,
    ],
    'vidas_por_doacao' => 4,

    'tipos_sanguineos' => ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'],
    'cidades' => [
        'São Paulo' => ['lat' => -23.5505, 'lng' => -46.6333, 'uf' => 'SP'],
        'Guarulhos' => ['lat' => -23.4628, 'lng' => -46.5333, 'uf' => 'SP'],
        'Campinas' => ['lat' => -22.9099, 'lng' => -47.0626, 'uf' => 'SP'],
        'Santos' => ['lat' => -23.9608, 'lng' => -46.3336, 'uf' => 'SP'],
        'Rio de Janeiro' => ['lat' => -22.9068, 'lng' => -43.1729, 'uf' => 'RJ'],
        'Belo Horizonte' => ['lat' => -19.9167, 'lng' => -43.9345, 'uf' => 'MG'],
    ],
    'sexos' => ['M', 'F', 'O'],
    'tipos_notificacao' => ['pedido_doacao', 'alerta_estoque', 'campanha', 'sistema'],
    'urgencias' => ['critico', 'urgente', 'rotina'],

    'dados_permitidos' => [
        'pedido_doacao' => [
            'tipo_sanguineo',
            'instituicao',
            'motivo',
            'urgencia',
            'meta_doadores',
            'doadores_atuais',
            'cidade',
            'uf',
            'evento_id',
            'expira_em',
            'raio_km',
        ],
        'alerta_estoque' => ['tipo_sanguineo', 'urgencia', 'instituicao'],
        'campanha' => ['tipo_sanguineo', 'instituicao', 'data_hora', 'local', 'urgencia'],
        'sistema' => [],
    ],

    'status_agendado' => 'agendado',
    'status_cancelado' => 'cancelado',

    'preferencias_padrao' => [
        'alertas_hemocentros' => true,
        'lembretes_agendamento' => true,
        'campanhas_urgentes' => true,
        'novidades' => false,
    ],
    'preferencias_notificacao' => [
        'pedido_doacao' => 'alertas_hemocentros',
        'alerta_estoque' => 'alertas_hemocentros',
        'campanha' => 'campanhas_urgentes',
        'sistema' => null,
    ],

    'codigo_login' => [
        'digitos' => 6,
        'validade_segundos' => 600,
        'tentativas_maximas' => 5,
        'reenvio_intervalo_segundos' => 60,
        'reenvio_maximo' => 3,
    ],

    'qr' => [
        'ttl_segundos' => 300,
    ],

    'notificacoes' => [
        'per_page_padrao' => 10,
        'per_page_maximo' => 20,
    ],

    'foto' => [
        'tamanho_maximo_kb' => 2048,
        'dimensao_maxima' => 4096,
        'disco' => 'local',
        'force_gd_unavailable' => false,
    ],
];
