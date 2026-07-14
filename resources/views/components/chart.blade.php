@props([
    'id',
    'type' => 'line',
    'labels' => [],
    'datasets' => [],
    'height' => 80,
    'options' => [],
    'showLegend' => false,
    'showY' => false,
])

@php
    $baseOptions = [
        'responsive' => true,
        'maintainAspectRatio' => false,
        'plugins' => [
            'legend' => [
                'display' => (bool) $showLegend,
                'position' => 'bottom',
                'labels' => ['boxWidth' => 10, 'font' => ['size' => 10], 'color' => '#8fa098'],
            ],
            'tooltip' => ['enabled' => true, 'mode' => 'index', 'intersect' => false],
        ],
        'scales' => [
            'x' => [
                'display' => true,
                'stacked' => $type === 'bar',
                'grid' => ['display' => false],
                'ticks' => [
                    'font' => ['size' => 9],
                    'color' => '#7a8794',
                    'maxRotation' => 0,
                    'autoSkip' => true,
                    'maxTicks' => $type === 'line' ? 8 : 12,
                ],
            ],
            'y' => [
                'display' => (bool) $showY,
                'stacked' => $type === 'bar',
                'grid' => ['display' => (bool) $showY, 'color' => 'rgba(127,140,141,.12)'],
                'ticks' => ['font' => ['size' => 9], 'color' => '#7a8794'],
            ],
        ],
        'interaction' => ['mode' => 'index', 'intersect' => false],
        'animation' => false,
    ];

    $config = [
        'type' => $type,
        'data' => [
            'labels' => $labels,
            'datasets' => collect($datasets)->map(function ($ds) {
                return array_merge([
                    'borderWidth' => 1.5,
                    'pointRadius' => 0,
                    'tension' => 0.35,
                    'fill' => false,
                ], $ds);
            })->values()->all(),
        ],
        'options' => array_replace_recursive($baseOptions, $options),
    ];
@endphp

<div
    wire:ignore
    class="gr-chart"
    style="height:{{ (int) $height }}px"
    x-data="grChart(@js($config))"
    x-init="mount($refs.canvas)"
>
    <canvas id="{{ $id }}" x-ref="canvas"></canvas>
</div>
