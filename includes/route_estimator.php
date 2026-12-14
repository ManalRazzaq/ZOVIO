<?php
// includes/route_estimator.php - Shared ZOVIO Delivery Graph, A* Search & ETA Estimator

/**
 * Canonical Karachi delivery-zone graph (coordinates in km from SMCHS Kitchen Hub).
 * Every edge weight w(u, v) >= Euclidean(u, v), keeping the A* heuristic admissible.
 */
function zovioGetDeliveryGraph(): array {
    $nodes = [
        'SMCHS'            => ['label' => 'SMCHS (ZOVIO Kitchen)', 'x' => 0.0,  'y' => 0.0],
        'PECHS'            => ['label' => 'PECHS',                 'x' => 1.5,  'y' => 0.8],
        'Bahadurabad'      => ['label' => 'Bahadurabad',           'x' => 2.2,  'y' => 2.0],
        'Shahrah-e-Faisal' => ['label' => 'Shahrah-e-Faisal',      'x' => 3.0,  'y' => 0.2],
        'Saddar'           => ['label' => 'Saddar',                'x' => -2.5, 'y' => -0.8],
        'Clifton'          => ['label' => 'Clifton',               'x' => -3.0, 'y' => -3.5],
        'DHA Phase 5'      => ['label' => 'DHA Phase 5',           'x' => -1.2, 'y' => -5.0],
        'DHA Phase 6'      => ['label' => 'DHA Phase 6',           'x' => 1.0,  'y' => -5.8],
        'Gulshan-e-Iqbal'  => ['label' => 'Gulshan-e-Iqbal',       'x' => 4.5,  'y' => 3.8],
        'North Nazimabad'  => ['label' => 'North Nazimabad',       'x' => 2.0,  'y' => 7.2],
    ];

    $edges = [
        'SMCHS'            => ['PECHS' => 2.0, 'Shahrah-e-Faisal' => 3.5, 'Saddar' => 3.2, 'Clifton' => 5.8, 'DHA Phase 5' => 6.5],
        'PECHS'            => ['SMCHS' => 2.0, 'Bahadurabad' => 1.8, 'Shahrah-e-Faisal' => 2.1],
        'Bahadurabad'      => ['PECHS' => 1.8, 'Gulshan-e-Iqbal' => 3.7, 'North Nazimabad' => 6.8],
        'Shahrah-e-Faisal' => ['SMCHS' => 3.5, 'PECHS' => 2.1, 'Gulshan-e-Iqbal' => 4.8, 'DHA Phase 6' => 7.8],
        'Saddar'           => ['SMCHS' => 3.2, 'Clifton' => 3.6],
        'Clifton'          => ['Saddar' => 3.6, 'SMCHS' => 5.8, 'DHA Phase 5' => 3.0],
        'DHA Phase 5'      => ['Clifton' => 3.0, 'SMCHS' => 6.5, 'DHA Phase 6' => 2.9],
        'DHA Phase 6'      => ['DHA Phase 5' => 2.9, 'Shahrah-e-Faisal' => 7.8],
        'Gulshan-e-Iqbal'  => ['Bahadurabad' => 3.7, 'Shahrah-e-Faisal' => 4.8, 'North Nazimabad' => 5.4],
        'North Nazimabad'  => ['Gulshan-e-Iqbal' => 5.4, 'Bahadurabad' => 6.8],
    ];

    return ['nodes' => $nodes, 'edges' => $edges];
}

/**
 * Maps checkout delivery_area labels to canonical graph nodes.
 */
function zovioGetZoneMap(): array {
    return [
        'SMCHS (Sindhi Muslim CHS)'     => 'SMCHS',
        'PECHS & Tariq Road'            => 'PECHS',
        'Gulshan-e-Iqbal'               => 'Gulshan-e-Iqbal',
        'Gulistan-e-Jauhar'             => 'Gulshan-e-Iqbal',
        'Clifton (Blocks 1-9)'          => 'Clifton',
        'DHA Phase 1-2'                 => 'DHA Phase 5',
        'DHA Phase 4-6'                 => 'DHA Phase 6',
        'DHA Phase 7-8'                 => 'DHA Phase 6',
        'Bahadurabad & Dhoraji'         => 'Bahadurabad',
        'Amil Colony & Jamshed Road'    => 'Shahrah-e-Faisal',
        'North Nazimabad'               => 'North Nazimabad',
        'Nazimabad'                     => 'North Nazimabad',
        'Federal B Area'                => 'North Nazimabad',
        'Malir Cantt'                   => 'Gulshan-e-Iqbal',
        'KDA Scheme 1 & Tipu Sultan'    => 'Shahrah-e-Faisal',
        'Saddar & Civil Lines'          => 'Saddar',
        'Bufferzone & Shadman Town'     => 'North Nazimabad',
        'North Karachi'                 => 'North Nazimabad',
        'Garden East & West'            => 'Bahadurabad',
        'Askari 4 & Cantt'              => 'Clifton',
    ];
}

function zovioMapDeliveryZone(string $area): string {
    $area = trim($area);
    $graph = zovioGetDeliveryGraph();
    if (isset($graph['nodes'][$area])) {
        return $area;
    }
    $map = zovioGetZoneMap();
    return $map[$area] ?? 'DHA Phase 6';
}

function zovioEuclideanHeuristic(array $nodes, string $a, string $b): float {
    $dx = $nodes[$a]['x'] - $nodes[$b]['x'];
    $dy = $nodes[$a]['y'] - $nodes[$b]['y'];
    return round(sqrt($dx * $dx + $dy * $dy), 2);
}

function zovioCalculatePathCost(array $edges, array $path): float {
    $cost = 0.0;
    for ($i = 0; $i < count($path) - 1; $i++) {
        $cost += (float)$edges[$path[$i]][$path[$i + 1]];
    }
    return round($cost, 2);
}

function zovioEstimateDeliveryMinutes(float $distanceKm): int {
    return (int)round(8 + ($distanceKm * 3.5));
}

function zovioRunBFS(array $edges, string $start, string $goal): array {
    $queue = [[$start]];
    $visited = [$start => true];
    $traversal = [];

    while (!empty($queue)) {
        $path = array_shift($queue);
        $node = end($path);
        $traversal[] = $node;

        if ($node === $goal) {
            $cost = zovioCalculatePathCost($edges, $path);
            return [
                'algorithm'          => 'BFS (Breadth-First Search)',
                'path'               => $path,
                'traversal_order'    => $traversal,
                'nodes_expanded'     => count($traversal),
                'hop_count'          => count($path) - 1,
                'total_cost_km'      => $cost,
                'estimated_time_min' => zovioEstimateDeliveryMinutes($cost),
            ];
        }

        foreach (array_keys($edges[$node]) as $neighbor) {
            if (!isset($visited[$neighbor])) {
                $visited[$neighbor] = true;
                $newPath = $path;
                $newPath[] = $neighbor;
                $queue[] = $newPath;
            }
        }
    }
    return ['error' => 'No route found'];
}

function zovioRunDFS(array $edges, string $start, string $goal): array {
    $stack = [[$start]];
    $visited = [];
    $traversal = [];

    while (!empty($stack)) {
        $path = array_pop($stack);
        $node = end($path);

        if (isset($visited[$node])) {
            continue;
        }
        $visited[$node] = true;
        $traversal[] = $node;

        if ($node === $goal) {
            $cost = zovioCalculatePathCost($edges, $path);
            return [
                'algorithm'          => 'DFS (Depth-First Search)',
                'path'               => $path,
                'traversal_order'    => $traversal,
                'nodes_expanded'     => count($traversal),
                'hop_count'          => count($path) - 1,
                'total_cost_km'      => $cost,
                'estimated_time_min' => zovioEstimateDeliveryMinutes($cost),
            ];
        }

        $neighbors = array_reverse(array_keys($edges[$node]));
        foreach ($neighbors as $neighbor) {
            if (!isset($visited[$neighbor])) {
                $newPath = $path;
                $newPath[] = $neighbor;
                $stack[] = $newPath;
            }
        }
    }
    return ['error' => 'No route found'];
}

function zovioRunUCS(array $edges, string $start, string $goal): array {
    $pq = new SplPriorityQueue();
    $pq->setExtractFlags(SplPriorityQueue::EXTR_DATA);
    $pq->insert(['node' => $start, 'path' => [$start], 'g' => 0.0], 0.0);

    $bestG = [$start => 0.0];
    $visited = [];
    $traversal = [];

    while (!$pq->isEmpty()) {
        $curr = $pq->extract();
        $node = $curr['node'];
        $g    = $curr['g'];

        if (isset($visited[$node])) {
            continue;
        }
        $visited[$node] = true;
        $traversal[] = $node;

        if ($node === $goal) {
            $cost = round($g, 2);
            return [
                'algorithm'          => 'UCS (Uniform Cost Search)',
                'path'               => $curr['path'],
                'traversal_order'    => $traversal,
                'nodes_expanded'     => count($traversal),
                'hop_count'          => count($curr['path']) - 1,
                'total_cost_km'      => $cost,
                'estimated_time_min' => zovioEstimateDeliveryMinutes($cost),
            ];
        }

        foreach ($edges[$node] as $neighbor => $weight) {
            $newG = $g + (float)$weight;
            if (!isset($bestG[$neighbor]) || $newG < $bestG[$neighbor]) {
                $bestG[$neighbor] = $newG;
                $newPath = $curr['path'];
                $newPath[] = $neighbor;
                // SplPriorityQueue is a max-heap, so negate priority for min-cost
                $pq->insert(['node' => $neighbor, 'path' => $newPath, 'g' => $newG], -$newG);
            }
        }
    }
    return ['error' => 'No route found'];
}

function zovioRunAStar(array $nodes, array $edges, string $start, string $goal): array {
    $pq = new SplPriorityQueue();
    $pq->setExtractFlags(SplPriorityQueue::EXTR_DATA);
    $h0 = zovioEuclideanHeuristic($nodes, $start, $goal);
    $pq->insert(['node' => $start, 'path' => [$start], 'g' => 0.0, 'h' => $h0], -$h0);

    $bestG = [$start => 0.0];
    $visited = [];
    $traversal = [];

    while (!$pq->isEmpty()) {
        $curr = $pq->extract();
        $node = $curr['node'];
        $g    = $curr['g'];

        if (isset($visited[$node])) {
            continue;
        }
        $visited[$node] = true;
        $traversal[] = $node;

        if ($node === $goal) {
            $cost = round($g, 2);
            return [
                'algorithm'          => 'A* Search (Admissible Heuristic)',
                'path'               => $curr['path'],
                'traversal_order'    => $traversal,
                'nodes_expanded'     => count($traversal),
                'hop_count'          => count($curr['path']) - 1,
                'total_cost_km'      => $cost,
                'estimated_time_min' => zovioEstimateDeliveryMinutes($cost),
                'start_heuristic_km' => $h0,
            ];
        }

        foreach ($edges[$node] as $neighbor => $weight) {
            $newG = $g + (float)$weight;
            if (!isset($bestG[$neighbor]) || $newG < $bestG[$neighbor]) {
                $bestG[$neighbor] = $newG;
                $h = zovioEuclideanHeuristic($nodes, $neighbor, $goal);
                $f = $newG + $h;
                $newPath = $curr['path'];
                $newPath[] = $neighbor;
                $pq->insert(['node' => $neighbor, 'path' => $newPath, 'g' => $newG, 'h' => $h], -$f);
            }
        }
    }
    return ['error' => 'No route found'];
}

/**
 * Determines Karachi traffic factor matching ai-route-planner.php time-of-day rules.
 */
function zovioTrafficInfo(?DateTimeInterface $dt = null): array {
    $tz = new DateTimeZone('Asia/Karachi');
    $now = $dt ? (clone $dt)->setTimezone($tz) : new DateTimeImmutable('now', $tz);
    $hour = (int)$now->format('G');

    if (($hour >= 8 && $hour < 10) || ($hour >= 17 && $hour < 21)) {
        return ['factor' => 1.8, 'label' => 'Rush Hour'];
    }
    if ($hour >= 23 || $hour < 7) {
        return ['factor' => 1.0, 'label' => 'Light Traffic'];
    }
    return ['factor' => 1.35, 'label' => 'Normal Traffic'];
}

/**
 * Computes consistent order preparation, live route travel time, and expected delivery window.
 */
function zovioEstimateOrderTiming(string $deliveryArea, int $itemCount = 1, ?string $createdAt = null, string $status = 'pending'): array {
    $graph = zovioGetDeliveryGraph();
    $goal  = zovioMapDeliveryZone($deliveryArea);
    $astar = zovioRunAStar($graph['nodes'], $graph['edges'], 'SMCHS', $goal);

    $tz = new DateTimeZone('Asia/Karachi');
    $createdDt = null;
    if (!empty($createdAt)) {
        try {
            $createdDt = new DateTimeImmutable($createdAt, new DateTimeZone(date_default_timezone_get() ?: 'Asia/Karachi'));
            $createdDt = $createdDt->setTimezone($tz);
        } catch (Exception $e) {
            $createdDt = null;
        }
    }
    if (!$createdDt) {
        $createdDt = new DateTimeImmutable('now', $tz);
    }

    $safeItems = max(1, min(20, $itemCount));
    $prepMin   = (int)ceil(8 + min(12, ($safeItems - 1) * 1.5));
    $traffic   = zovioTrafficInfo($createdDt);

    $distanceKm = (float)($astar['total_cost_km'] ?? 0.0);
    // 30 km/h average rider speed (2.0 min/km) * 1.12 avg road factor * traffic multiplier
    $travelMin  = $distanceKm > 0 ? (int)ceil($distanceKm * 2.0 * 1.12 * $traffic['factor']) : 4;
    $totalMin   = $prepMin + $travelMin;

    $etaWindowMin = max(10, $totalMin - 3);
    $etaWindowMax = $totalMin + 4;
    $expectedDt   = $createdDt->modify('+' . $totalMin . ' minutes');

    return [
        'area'                    => $deliveryArea !== '' ? $deliveryArea : $goal,
        'goal'                    => $goal,
        'path'                    => $astar['path'] ?? ['SMCHS', $goal],
        'distance_km'             => $distanceKm,
        'nodes_expanded'          => (int)($astar['nodes_expanded'] ?? 1),
        'prep_min'                => $prepMin,
        'travel_min'              => $travelMin,
        'total_min'               => $totalMin,
        'eta_min'                 => $etaWindowMin,
        'eta_max'                 => $etaWindowMax,
        'traffic_label'           => $traffic['label'],
        'traffic_factor'          => $traffic['factor'],
        'expected_time_formatted' => $expectedDt->format('h:i A'),
        'created_ts_ms'           => $createdDt->getTimestamp() * 1000,
        'eta_ts_ms'               => $expectedDt->getTimestamp() * 1000,
        'status'                  => $status,
    ];
}

/**
 * Returns precomputed ETA summaries for every checkout delivery area.
 */
function zovioGetAllAreaEstimates(int $itemCount = 1): array {
    $out = [];
    foreach (array_keys(zovioGetZoneMap()) as $area) {
        $est = zovioEstimateOrderTiming($area, $itemCount);
        $out[$area] = [
            'goal'          => $est['goal'],
            'distance_km'   => $est['distance_km'],
            'eta_min'       => $est['eta_min'],
            'eta_max'       => $est['eta_max'],
            'total_min'     => $est['total_min'],
            'traffic_label' => $est['traffic_label'],
            'path'          => $est['path'],
        ];
    }
    return $out;
}
