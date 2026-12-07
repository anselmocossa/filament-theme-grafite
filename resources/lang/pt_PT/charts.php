<?php

// Textos do script dos gráficos (resources/js/grafite-charts.js). Uma palavra
// que começa por ":" é substituída por um valor; na frase por baixo do gráfico,
// os valores aparecem a negrito.

return [

    'series' => 'Séries',
    'period' => 'Período',
    'view' => 'Vista',
    'chart' => 'Gráfico',
    'table' => 'Tabela',
    'none' => 'sem dados',
    'total' => 'Total',

    'vs' => 'contra :label',
    'vs_value' => 'contra :value (:label)',
    'vs_avg' => 'contra a média (:value)',
    'per' => 'média de :value',
    'of' => ':pct de :label',
    'share' => ':pct do total',
    'remaining' => 'Falta',
    'avg' => 'Média :value',
    'median' => 'Mediana :value',
    'chip_avg' => 'média :value',

    'empty_title' => 'Nada para mostrar',
    'empty_body' => 'Todos os valores estão a zero de :first a :last.',

    'insight_best' => 'O valor mais alto é :value, em :label.',
    'insight_best_avg' => 'O valor mais alto é :value, em :label: :times vezes a média.',
    'insight_best_vs' => 'O valor mais alto é :value, em :label, :delta sobre :ref.',
    'insight_peak' => 'O valor mais alto é :value, de :series em :label.',
    'insight_above' => 'Acima de :ref em :n de :m valores.',
    'insight_above_since' => 'Acima de :ref em :n de :m valores; abaixo desde :label.',
    'insight_none_above' => 'Nenhum valor acima de :ref.',
    'insight_share' => ':label é a maior parte: :pct de :total.',
    'insight_progress' => ':pct de :ref até :label.',

    'type_line' => 'Gráfico de linhas',
    'type_bar' => 'Gráfico de barras',
    'type_doughnut' => 'Gráfico de anel',
    'type_pie' => 'Gráfico circular',
    'type_polarArea' => 'Gráfico de área polar',
    'type_scatter' => 'Gráfico de dispersão',
    'type_bubble' => 'Gráfico de bolhas',
    'type_chart' => 'Gráfico',
    'summary_range' => ':type, de :first a :last.',
    'summary_series' => ':label: máximo :max em :max_at, mínimo :min em :min_at.',
    'summary_flat' => ':label: :value em todo o período.',
    'keys' => 'Use as setas para ler cada valor.',

];
