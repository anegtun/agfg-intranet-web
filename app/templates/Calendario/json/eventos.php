<?php
use App\Model\EventosTipo;

if (isset($erro)) {
    echo json_encode(['erro' => $erro], JSON_UNESCAPED_UNICODE);
    return;
}

$res = [];
$eventos_vistos = [];

foreach($eventos as $e) {
    if(!empty($omitirParam) && in_array($e->tipo, $omitirParam)) {
        continue;
    }

    $data = [
        'nome' => $e->nome,
        'lugar' => $e->lugar,
        'imaxe' => $e->imaxe,
        'tipo' => [
            'codigo' => $e->tipo,
            'descricion' => $tipos[$e->tipo]
        ],
        'resumo' => $e->resumo,
        'observacions' => $e->observacions,
        'datas' => []
    ];
    if(!empty($e->datas)) {
        foreach($e->datas as $d) {
            if(empty($iniParam) || strcmp($d->data_fin->format('Y-m-d'), $iniParam) >= 0) {
                $data['datas'][] = ['data_ini' => $d->data_ini, 'data_fin' => $d->data_fin];   
            }
        }
    } else if(empty($iniParam) || strcmp($e->data->format('Y-m-d'), $iniParam) >= 0) {
        $data['datas'][] = ['data_ini' => $e->data, 'data_fin' => $e->data];
    }

    if(!empty($data['datas'])) {
        usort($data['datas'], function ($a, $b) {
            $inicio = strcmp($a['data_ini']->format('Y-m-d'), $b['data_ini']->format('Y-m-d'));
            return $inicio !== 0
                ? $inicio
                : strcmp($a['data_fin']->format('Y-m-d'), $b['data_fin']->format('Y-m-d'));
        });

        $datas_key = [];
        foreach($data['datas'] as $d) {
            $datas_key[] = [
                $d['data_ini']->format('Y-m-d'),
                $d['data_fin']->format('Y-m-d')
            ];
        }
        $event_key = serialize([
            $data['nome'],
            $data['lugar'],
            $data['imaxe'],
            $data['tipo']['codigo'],
            $data['resumo'],
            $data['observacions'],
            $datas_key
        ]);
        if(isset($eventos_vistos[$event_key])) {
            continue;
        }
        $eventos_vistos[$event_key] = true;

        $res[] = $data;
    }
}

$partidos_agrupados = [];
foreach($partidos as $p) {
    if(empty($p->data_partido) && !empty($p->adiado)) {
        continue;
    }

    $data = empty($p->data_partido) ? $p->xornada->data : $p->data_partido;
    $domingo = $data->modify('sunday this week');
    if ($domingo->diffInDays($data) === 0) {
        $data = $data->modify('-1 day');
    }

    $data_str = $p->fase->competicion->isTorneo() ? 'all' : $data->format('Y-m-d');
    $id_comp = $p->fase->competicion->id;

    if(empty($partidos_agrupados[$id_comp])) {
        $partidos_agrupados[$id_comp] = [];
    }

    if(empty($partidos_agrupados[$id_comp][$data_str])) {
        $partidos_agrupados[$id_comp][$data_str] = (object) [
            'fase' => $p->fase,
            'partidos' => []
        ];
    }

    $partidos_agrupados[$id_comp][$data_str]->partidos[] = $p;
}

foreach($partidos_agrupados as $pa) {
    foreach($pa as $e) {
        $data_ini = null;
        $data_fin = null;
        $observacions = "";
        foreach($e->partidos as $p) {
            $data = empty($p->data_partido) ? $p->xornada->data : $p->data_partido;
            if(empty($data_ini) || $data->lessThan($data_ini)) {
                $data_ini = $data;
            }
            if(empty($data_fin) || $data->greaterThan($data_fin)) {
                $data_fin = $data;
            }

            $observacions .= "<p>";
            if(!empty($p->hora_partido)) {
                $dia = str_replace("Mon", "Lun", str_replace("Tue", "Mar", str_replace("Wed", "Mér", str_replace("Thu", "Xov", str_replace("Fri", "Ven", str_replace("Sat", "Sáb", str_replace("Sun", "Dom", $data->format('D'))))))));
                $observacions .= "$dia {$p->hora_partido}: ";
            }
            $observacions .= "{$p->equipa1->nome} VS {$p->equipa2->nome}";
            if(!empty($p->campo)) {
                $observacions .= " ({$p->campo->pobo}: {$p->campo->nome})";
            }
            $observacions .= "</p>";
        }


        $r = [
            'nome' => $e->fase->competicion->nome,
            'lugar' => '',
            'imaxe' => '',
            'resumo' => $observacions,
            'observacions' => $observacions,
            'datas' => [[
                'data_ini' => $data_ini,
                'data_fin' => $data_fin
            ]]
        ];

        if ($e->fase->categoria === 'E') {
            $r['tipo'] = EventosTipo::GAELICO_ESCOLAS;   
        } else if (in_array($e->fase->competicion->id_federacion, [3, 5])) {
            $r['tipo'] = EventosTipo::SELECCION;
        } else {
            $r['tipo'] = EventosTipo::CLUBES;
        }

        $res[] = $r;
    }
}

function cmp($a, $b) {
    return strcmp($a['datas'][0]['data_ini']->format('Y-m-d'), $b['datas'][0]['data_ini']->format('Y-m-d'));
}

usort($res, "cmp");

if(!empty($iniParam)) {
    $res_aux = [];
    foreach($res as $r) {
        foreach ($r['datas'] as $d) {
            if(strcmp($d['data_fin']->format('Y-m-d'), $iniParam) >= 0) {
                $res_aux[] = $r;
            }
        }
    }
    $res = $res_aux;
}

if(!empty($limitParam)) {
    $res_aux = [];
    $i = 0;
    for($i=0; $i < $limitParam; $i++) {
        $res_aux[] = $res[$i];
    }
    $res = $res_aux;
}

echo json_encode($res);
