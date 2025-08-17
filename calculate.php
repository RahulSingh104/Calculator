<?php
// save as calculate.php
header('Content-Type: application/json; charset=utf-8');

// Only accept POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid request method.']);
    exit;
}

// Read inputs safely
$num1 = isset($_POST['num1']) ? trim($_POST['num1']) : null;
$num2 = isset($_POST['num2']) ? trim($_POST['num2']) : null;
$operator = isset($_POST['operator']) ? trim($_POST['operator']) : null;

if ($num1 === null || $num2 === null || $operator === null) {
    echo json_encode(['success' => false, 'error' => 'Missing parameters.']);
    exit;
}

// Validate numeric values (allow floats)
if (!is_numeric($num1) || !is_numeric($num2)) {
    echo json_encode(['success' => false, 'error' => 'Invalid number input.']);
    exit;
}

$a = (float) $num1;
$b = (float) $num2;
$result = null;

switch ($operator) {
    case '+':
        $result = $a + $b;
        break;
    case '-':
        $result = $a - $b;
        break;
    case '*':
        $result = $a * $b;
        break;
    case '/':
        if ($b == 0.0) {
            echo json_encode(['success' => false, 'error' => 'Division by zero']);
            exit;
        }
        $result = $a / $b;
        break;
    default:
        echo json_encode(['success' => false, 'error' => 'Unsupported operator']);
        exit;
}

// Format result: integer without decimals, otherwise trim trailing zeros
if (!is_finite($result)) {
    echo json_encode(['success' => false, 'error' => 'Non-finite result']);
    exit;
}

if (floor($result) == $result) {
    $out = (int)$result;
} else {
    $out = rtrim(rtrim(number_format($result, 8, '.', ''), '0'), '.');
}

echo json_encode(['success' => true, 'result' => (string)$out]);
exit;
