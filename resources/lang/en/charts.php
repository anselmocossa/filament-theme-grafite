<?php

// Strings of the chart script (resources/js/grafite-charts.js). A word that
// starts with ":" is replaced by a value; in the sentence under the chart, the
// values show in bold.

return [

    'series' => 'Series',
    'period' => 'Period',
    'view' => 'View',
    'chart' => 'Chart',
    'table' => 'Table',
    'none' => 'n/a',
    'total' => 'Total',

    'vs' => 'vs :label',
    'vs_value' => 'vs :value (:label)',
    'vs_avg' => 'vs the average (:value)',
    'per' => 'average :value',
    'of' => ':pct of :label',
    'share' => ':pct of the total',
    'remaining' => 'Remaining',
    'avg' => 'Average :value',
    'median' => 'Median :value',
    'chip_avg' => 'avg :value',

    'empty_title' => 'Nothing to show',
    'empty_body' => 'Every value is zero from :first to :last.',

    'insight_best' => 'The highest value is :value, in :label.',
    'insight_best_avg' => 'The highest value is :value, in :label: :times times the average.',
    'insight_best_vs' => 'The highest value is :value, in :label, :delta on :ref.',
    'insight_peak' => 'The highest value is :value, :series in :label.',
    'insight_above' => 'Above :ref in :n of :m values.',
    'insight_above_since' => 'Above :ref in :n of :m values; below it since :label.',
    'insight_none_above' => 'No value above :ref.',
    'insight_share' => ':label is the largest share: :pct of :total.',
    'insight_progress' => ':pct of :ref by :label.',

    'type_line' => 'Line chart',
    'type_bar' => 'Bar chart',
    'type_doughnut' => 'Doughnut chart',
    'type_pie' => 'Pie chart',
    'type_polarArea' => 'Polar area chart',
    'type_scatter' => 'Scatter chart',
    'type_bubble' => 'Bubble chart',
    'type_chart' => 'Chart',
    'summary_range' => ':type, from :first to :last.',
    'summary_series' => ':label: highest :max in :max_at, lowest :min in :min_at.',
    'summary_flat' => ':label: :value throughout.',
    'keys' => 'Use the arrow keys to read each value.',

];
