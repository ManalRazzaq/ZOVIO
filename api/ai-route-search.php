<?php
// api/ai-route-search.php - ZOVIO AI Delivery Route & State-Space Search Engine (BFS, DFS, UCS, A*)
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../includes/route_estimator.php';

$graph  = zovioGetDeliveryGraph();
$nodes  = $graph['nodes'];
$edges  = $graph['edges'];
$start  = 'SMCHS';

$raw = file_get_contents('php://input');
$json = json_decode($raw, true);
$params = is_array($json) ? $json : array_merge($_GET, $_POST);

$action = trim((string)($params['action'] ?? 'search'));
if ($action === 'graph') {
    echo json_encode([
        'success' => true,
        'start'   => $start,
        'nodes'   => $nodes,
        'edges'   => $edges,
        'note'    => 'Sample Karachi delivery-zone distances (km) and estimated times (min).',
    ]);
    exit;
}

$rawGoal = trim((string)($params['goal'] ?? ($params['area'] ?? 'DHA Phase 6')));
$goal = isset($nodes[$rawGoal]) ? $rawGoal : (isset($params['area']) ? zovioMapDeliveryZone($rawGoal) : $rawGoal);
if (!isset($nodes[$goal])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid destination zone selected.']);
    exit;
}

$itemCount = max(1, min(20, (int)($params['items'] ?? 1)));
$etaSummary = zovioEstimateOrderTiming($rawGoal !== '' ? $rawGoal : $goal, $itemCount);

echo json_encode([
    'success' => true,
    'problem_formulation' => [
        'initial_state' => $start . ' (ZOVIO Kitchen)',
        'goal_state'    => $goal,
        'state_space'   => count($nodes) . ' Karachi delivery zones',
        'transitions'   => 'Bidirectional weighted road segments between adjacent zones',
        'path_cost'     => 'g(n) = cumulative sample road distance (km)',
        'heuristic'     => 'h(n) = Euclidean straight-line distance (km) to goal (admissible: h(n) <= true road cost)',
    ],
    'eta_summary' => $etaSummary,
    'results' => [
        'bfs'   => zovioRunBFS($edges, $start, $goal),
        'dfs'   => zovioRunDFS($edges, $start, $goal),
        'ucs'   => zovioRunUCS($edges, $start, $goal),
        'astar' => zovioRunAStar($nodes, $edges, $start, $goal),
    ],
]);
