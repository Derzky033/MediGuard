<?php

// Returns one entry per day for the last $days days, with zeros for days without activity.
function daily_series(PDO $pdo, string $sql, array $params, int $days = 14): array
{
    $statement = $pdo->prepare($sql);
    $statement->execute($params);

    $found = [];

    foreach ($statement->fetchAll() as $row) {
        $found[$row['day']] = (int) $row['total'];
    }

    $today = new DateTime($pdo->query('SELECT CURDATE()')->fetchColumn());
    $series = [];

    for ($i = $days - 1; $i >= 0; $i--) {
        $day = (clone $today)->modify("-$i days")->format('Y-m-d');
        $series[] = ['day' => $day, 'total' => $found[$day] ?? 0];
    }

    return $series;
}

function render_bars(array $series, string $caption): string
{
    $max = max(1, max(array_column($series, 'total')));
    $html = '<div class="chart"><div class="bars">';

    foreach ($series as $point) {
        $height = round($point['total'] / $max * 100);
        $label = date('M j', strtotime($point['day']));

        $html .= '<div class="bar-col" title="' . e($label) . ': ' . $point['total'] . '">'
            . '<span class="bar-val">' . $point['total'] . '</span>'
            . '<div class="bar" style="height:' . $height . '%"></div>'
            . '<span class="bar-label">' . e($label) . '</span>'
            . '</div>';
    }

    return $html . '</div><p class="lbl">' . e($caption) . '</p></div>';
}