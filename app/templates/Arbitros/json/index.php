<?php

$res = ['arbitros' => []];

foreach ($arbitros as $arbitro) {
    $res['arbitros'][] = [
        'alcume' => $arbitro->alcume,
        'nome_publico' => $arbitro->nome_publico,
        'activo' => (bool)$arbitro->activo
    ];
}

echo json_encode($res, JSON_UNESCAPED_UNICODE);
