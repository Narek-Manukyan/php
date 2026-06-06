<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$fuel   = trim($_POST['fuel']   ?? '');
$tons   = (float)($_POST['tons']   ?? 0);
$region = (int)($_POST['region']   ?? 1200);
$promo  = (int)($_POST['promo']    ?? 5);
$tariff = trim($_POST['tariff']    ?? '');

$allowed_fuels   = ['benz', 'gas', 'diesel'];
$allowed_tariffs = ['Эконом', 'Избранный', 'Премиум'];
$region_max_map  = [1200 => 1200, 800 => 800, 500 => 500];

if (!in_array($fuel, $allowed_fuels)) {
    echo json_encode(['success' => false, 'message' => 'Неверный тип топлива']);
    exit;
}

if (!in_array($tariff, $allowed_tariffs)) {
    echo json_encode(['success' => false, 'message' => 'Неверный тариф']);
    exit;
}

$max_tons = $region_max_map[$region] ?? 1200;
$tons     = max(0, min($tons, $max_tons));

$prices = [
    'benz'   => 500200,
    'gas'    => 200100,
    'diesel' => 320700,
];

$tariff_discounts = [
    'Эконом'    => 0.03,
    'Избранный' => 0.05,
    'Премиум'   => 0.07,
];

$promo_map = [
    'Эконом'    => [2, 5],
    'Избранный' => [5, 20],
    'Премиум'   => [20, 50],
];

$allowed_promos = $promo_map[$tariff] ?? [];
if (!in_array($promo, $allowed_promos)) {
    $promo = end($allowed_promos);
}

$base        = $prices[$fuel] * $tons;
$tariff_disc = $base * $tariff_discounts[$tariff];
$promo_disc  = $base * ($promo / 100);
$monthly     = round($tariff_disc + $promo_disc);
$yearly      = $monthly * 12;

function fmt_rub(int $n): string {
    if ($n >= 1_000_000) {
        $m = $n / 1_000_000;
        $display = ($m == floor($m)) ? number_format($m, 0, '.', '') : number_format($m, 1, '.', '');
        return 'от ' . $display . ' млн ₽';
    }
    return 'от ' . number_format($n, 0, '.', ' ') . ' ₽';
}

echo json_encode([
    'success'    => true,
    'year_save'  => fmt_rub($yearly),
    'month_save' => fmt_rub($monthly),
    'debug'      => [
        'base'        => $base,
        'tariff_disc' => $tariff_disc,
        'promo_disc'  => $promo_disc,
        'monthly'     => $monthly,
        'yearly'      => $yearly,
    ],
]);