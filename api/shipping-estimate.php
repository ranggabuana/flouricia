<?php
declare(strict_types=1);

/**
 * Native PHP JSON API untuk menghitung estimasi ongkir Jarak PP (Upah trip + BBM)
 * berdasarkan Lokasi Workshop/Kantor Flouricia.id & tabel tarif di Admin Panel.
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../includes/storage.php';

$store = load_store_data();
$shop = $store['shop'];
$shipping = $store['shipping'];

$storeLat = (float) ($shop['store_lat'] ?? -6.200000);
$storeLng = (float) ($shop['store_lng'] ?? 106.816666);
$roadFactor = (float) ($shipping['road_factor'] ?? 1.25);

$distanceOneWay = 0.0;
$distancePp = 0.0;

if (isset($_GET['dest_lat'], $_GET['dest_lng']) && $_GET['dest_lat'] !== '' && $_GET['dest_lng'] !== '') {
    $destLat = (float) $_GET['dest_lat'];
    $destLng = (float) $_GET['dest_lng'];
    $distanceOneWay = calculate_distance_km($storeLat, $storeLng, $destLat, $destLng, $roadFactor);
    $distancePp = round($distanceOneWay * 2, 1);
} elseif (isset($_GET['distance_one_way_km']) && $_GET['distance_one_way_km'] !== '') {
    $distanceOneWay = max(0.0, (float) $_GET['distance_one_way_km']);
    $distancePp = round($distanceOneWay * 2, 1);
} elseif (isset($_GET['distance_pp_km']) && $_GET['distance_pp_km'] !== '') {
    $distancePp = max(0.0, (float) $_GET['distance_pp_km']);
    $distanceOneWay = round($distancePp / 2, 1);
} else {
    $distancePp = isset($_GET['distance_km']) ? max(0.0, (float) $_GET['distance_km']) : 0.0;
    $distanceOneWay = round($distancePp / 2, 1);
}

$subtotal = isset($_GET['subtotal']) ? max(0, (int) $_GET['subtotal']) : 0;
$sameDay = !empty($_GET['same_day']);
$nightDelivery = !empty($_GET['night_delivery']);
$needsCar = !empty($_GET['needs_car']);
$extraPackaging = !empty($_GET['extra_packaging']);

$result = calculate_shipping_fee(
    $shipping,
    $distancePp,
    $subtotal,
    $sameDay,
    $nightDelivery,
    $needsCar,
    $extraPackaging
);

$result['distance_one_way_km'] = $distanceOneWay;
$result['distance_pp_km'] = $distancePp;
$result['workshop'] = [
    'name' => $shop['workshop_name'] ?? ('Workshop ' . $shop['brand_name']),
    'lat' => $storeLat,
    'lng' => $storeLng,
];

echo json_encode($result, JSON_UNESCAPED_UNICODE);
