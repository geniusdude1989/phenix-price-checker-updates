<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json; charset=utf-8");

if ($_SERVER["REQUEST_METHOD"] === "OPTIONS") {
    http_response_code(204);
    exit;
}

$expectedKey = "PhenixObaid_Telemetry_2026_#9921";
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $providedKey = $_SERVER["HTTP_X_PHENIX_KEY"] ?? ($_GET["key"] ?? "");
    if (!hash_equals($expectedKey, (string)$providedKey)) {
        http_response_code(401);
        echo json_encode(["error" => "Unauthorized"]);
        exit;
    }
}

$dataDir = __DIR__ . "/data";
if (!is_dir($dataDir)) {
    @mkdir($dataDir, 0755, true);
}

$action = isset($_GET["action"]) ? trim($_GET["action"]) : "";
$pathInfo = isset($_SERVER["PATH_INFO"]) ? trim($_SERVER["PATH_INFO"], "/") : "";
$reqUri = parse_url($_SERVER["REQUEST_URI"] ?? "", PHP_URL_PATH) ?: "";
$isCommands = ($action === "commands" || $pathInfo === "commands" || substr($reqUri, -9) === "/commands");

function readJsonFile($file, $default) {
    if (!file_exists($file)) return $default;
    $raw = @file_get_contents($file);
    if ($raw === false || $raw === "") return $default;
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : $default;
}

function writeJsonFile($file, $data) {
    $tmp = $file . ".tmp";
    @file_put_contents($tmp, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), LOCK_EX);
    @rename($tmp, $file);
}

if ($isCommands) {
    $cmdFile = $dataDir . "/commands.json";
    if ($_SERVER["REQUEST_METHOD"] === "POST") {
        $body = json_decode(file_get_contents("php://input"), true);
        if (!is_array($body) || empty($body["cmd_id"]) || empty($body["action"])) {
            http_response_code(400);
            echo json_encode(["error" => "cmd_id and action required"]);
            exit;
        }
        $cmds = readJsonFile($cmdFile, []);
        $filtered = array_values(array_filter($cmds, function ($c) use ($body) {
            return is_array($c) && ($c["cmd_id"] ?? "") !== $body["cmd_id"];
        }));
        array_unshift($filtered, $body);
        $filtered = array_slice($filtered, 0, 25);
        writeJsonFile($cmdFile, $filtered);
        echo json_encode(["status" => "ok", "count" => count($filtered)]);
        exit;
    }
    $cmds = readJsonFile($cmdFile, []);
    echo json_encode(["commands" => $cmds, "warning" => null], JSON_UNESCAPED_UNICODE);
    exit;
}

$devFile = $dataDir . "/devices.json";
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $body = json_decode(file_get_contents("php://input"), true);
    if (!is_array($body)) {
        http_response_code(400);
        echo json_encode(["error" => "invalid json"]);
        exit;
    }
    $branchId = trim((string)($body["branch_id"] ?? $body["machine_name"] ?? ""));
    if ($branchId === "") {
        http_response_code(400);
        echo json_encode(["error" => "branch_id required"]);
        exit;
    }
    $record = [
        "branch_id" => $branchId,
        "machine_name" => (string)($body["machine_name"] ?? $branchId),
        "device_id" => (string)($body["device_id"] ?? ""),
        "version" => (string)($body["version"] ?? ""),
        "sync_items" => (int)($body["sync_items"] ?? 0),
        "last_sync" => (string)($body["last_sync"] ?? ""),
        "mysql_ok" => ($body["mysql_ok"] ?? true) !== false,
        "today_scans" => (int)($body["today_scans"] ?? 0),
        "today_pos_orders" => (int)($body["today_pos_orders"] ?? 0),
        "today_pos_sales" => (float)($body["today_pos_sales"] ?? 0),
        "disk_free_gb" => (float)($body["disk_free_gb"] ?? 0),
        "not_found_today" => (int)($body["not_found_today"] ?? 0),
        "not_found_top" => is_array($body["not_found_top"] ?? null) ? array_slice($body["not_found_top"], 0, 10) : [],
        "financial_today" => is_array($body["financial_today"] ?? null) ? $body["financial_today"] : [],
        "top_scanned_today" => is_array($body["top_scanned_today"] ?? null) ? array_slice($body["top_scanned_today"], 0, 10) : [],
        "last_seen" => gmdate("Y-m-d\TH:i:s\Z"),
    ];
    $all = readJsonFile($devFile, []);
    $all[strtolower($branchId)] = $record;
    writeJsonFile($devFile, $all);
    echo json_encode(["status" => "ok", "device" => $record], JSON_UNESCAPED_UNICODE);
    exit;
}

$all = readJsonFile($devFile, []);
echo json_encode(["devices" => array_values($all), "warning" => null], JSON_UNESCAPED_UNICODE);
