<?php
function icon(string $name): string
{
    return '<i class="bi bi-' . e($name) . '" aria-hidden="true"></i>';
}

function stockBadge(array $item): string
{
    $state = stockStatus($item);
    $labels = ['empty' => 'Habis', 'low' => 'Menipis', 'safe' => 'Aman'];
    return '<span class="stock-badge stock-' . $state . '">' . $labels[$state] . '</span>';
}
