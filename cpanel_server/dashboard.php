<?php
session_start();
$DASH_PASSWORD = "admin"; // غيّر كلمة السر هنا من cPanel إذا أردت
$EXPECTED_KEY = "PhenixObaid_Telemetry_2026_#9921";
$GITHUB_RAW_BASE = "https://raw.githubusercontent.com/geniusdude1989/phenix-price-checker-updates/main/cpanel_server";

$dataDir = __DIR__ . "/data";
$devFile = $dataDir . "/devices.json";
$cmdFile = $dataDir . "/commands.json";

if (isset($_GET["logout"])) {
    session_destroy();
    header("Location: dashboard.php");
    exit;
}

$loginError = "";
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["login_pass"])) {
    if (hash_equals($DASH_PASSWORD, (string)$_POST["login_pass"])) {
        $_SESSION["phx_admin_ok"] = true;
        header("Location: dashboard.php");
        exit;
    } else {
        $loginError = "كلمة المرور غير صحيحة";
    }
}

$isLogged = !empty($_SESSION["phx_admin_ok"]);
$actionMsg = "";

if ($isLogged && $_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["remote_action"])) {
    $act = trim((string)$_POST["remote_action"]);
    $tgt = trim((string)($_POST["target_branch"] ?? "all"));
    if ($act === "self_update_web") {
        $okFiles = [];
        foreach (["dashboard.php", "index.php"] as $fn) {
            $ctx = stream_context_create(["http" => ["timeout" => 10, "header" => "User-Agent: PhenixOnlineBranch/1.0\r\n"]]);
            $code = @file_get_contents($GITHUB_RAW_BASE . "/" . $fn . "?t=" . time(), false, $ctx);
            if ($code && strpos($code, "<?php") !== false) {
                @file_put_contents(__DIR__ . "/" . $fn, $code, LOCK_EX);
                $okFiles[] = $fn;
            }
        }
        $actionMsg = $okFiles ? ("✅ تم تحديث ملفات البوابة من GitHub: " . implode(", ", $okFiles)) : "⚠️ تعذر جلب التحديث من GitHub حالياً";
    } elseif ($act !== "") {
        $cmds = file_exists($cmdFile) ? (json_decode(@file_get_contents($cmdFile), true) ?: []) : [];
        $newCmd = [
            "cmd_id" => "cmd_" . time() . "_" . bin2hex(random_bytes(3)),
            "target_branch" => $tgt ?: "all",
            "action" => $act,
            "payload" => new stdClass(),
            "created_at" => date("c"),
        ];
        array_unshift($cmds, $newCmd);
        $cmds = array_slice($cmds, 0, 25);
        if (!is_dir($dataDir)) @mkdir($dataDir, 0755, true);
        @file_put_contents($cmdFile, json_encode($cmds, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), LOCK_EX);
        $actionMsg = "✅ تم إرسال الأمر ($act) إلى ($tgt) بنجاح";
    }
}

$devices = ($isLogged && file_exists($devFile)) ? (json_decode(@file_get_contents($devFile), true) ?: []) : [];
$commands = ($isLogged && file_exists($cmdFile)) ? (json_decode(@file_get_contents($cmdFile), true) ?: []) : [];
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>لوحة تحكم الفروع الأونلاين - عبيد سوبرماركت</title>
  <style>
    :root { --bg: #0f172a; --card: #1e293b; --border: rgba(255,255,255,0.1); --text: #f8fafc; --muted: #94a3b8; }
    * { box-sizing: border-box; font-family: system-ui, -apple-system, Segoe UI, Tahoma, sans-serif; }
    body { margin: 0; background: var(--bg); color: var(--text); padding: 14px; }
    .wrap { max-width: 1050px; margin: 0 auto; }
    .card { background: var(--card); border: 1px solid var(--border); border-radius: 14px; padding: 14px; margin-bottom: 14px; }
    .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 10px; }
    .kpi { background: #0f172a; border: 1px solid var(--border); border-radius: 10px; padding: 10px; }
    .kpi-lbl { font-size: 11px; color: var(--muted); }
    .kpi-val { font-size: 18px; font-weight: bold; margin-top: 4px; }
    .btn { border: none; border-radius: 8px; padding: 8px 12px; font-size: 12px; font-weight: bold; cursor: pointer; color: #fff; background: #334155; }
    .btn-green { background: #059669; }
    .btn-sky { background: #0284c7; }
    .btn-amber { background: #d97706; }
    .btn-red { background: #dc2626; }
    .input { width: 100%; padding: 10px; border-radius: 8px; border: 1px solid var(--border); background: #0f172a; color: #fff; font-size: 14px; }
    .badge { display: inline-block; padding: 2px 8px; border-radius: 999px; font-size: 11px; font-weight: bold; }
    .ok { background: rgba(16,185,129,0.18); color: #34d399; }
    .off { background: rgba(248,113,113,0.18); color: #f87171; }
    table { width: 100%; border-collapse: collapse; font-size: 12px; }
    th, td { padding: 7px 6px; border-bottom: 1px solid rgba(255,255,255,0.06); text-align: right; }
    th { color: var(--muted); font-weight: normal; }
  </style>
</head>
<body>
<div class="wrap">
<?php if (!$isLogged): ?>
  <div class="card" style="max-width: 380px; margin: 60px auto; text-align: center;">
    <h2 style="margin-top:0; color:#34d399;">🛒 بوابة إدارة الفروع الأونلاين</h2>
    <p style="font-size:12px; color:var(--muted);">ebaidmarket.com • متاح 24/7 من الموبايل</p>
    <?php if ($loginError): ?><div style="color:#f87171; font-size:12px; margin-bottom:10px;"><?= htmlspecialchars($loginError) ?></div><?php endif; ?>
    <form method="post">
      <input type="password" name="login_pass" class="input" placeholder="كلمة مرور المشرف..." required autofocus style="margin-bottom:10px;">
      <button type="submit" class="btn btn-green" style="width:100%; padding:10px;">🔐 دخول</button>
    </form>
  </div>
<?php else: ?>
  <div class="card" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
    <div>
      <h2 style="margin:0; font-size:18px; color:#34d399;">🌐 الفرع الأونلاين ولوحة التحكم المركزية</h2>
      <div style="font-size:11px; color:var(--muted);">يعمل 24/7 على استضافة ebaidmarket.com • مستقل عن جهاز الكمبيوتر</div>
    </div>
    <div style="display:flex; gap:8px; flex-wrap:wrap;">
      <a href="dashboard.php" class="btn btn-sky" style="text-decoration:none;">🔄 تحديث</a>
      <form method="post" style="margin:0;">
        <input type="hidden" name="remote_action" value="self_update_web">
        <button type="submit" class="btn btn-amber">⬇️ تحديث البوابة من GitHub</button>
      </form>
      <a href="?logout=1" class="btn btn-red" style="text-decoration:none;">خروج</a>
    </div>
  </div>

  <?php if ($actionMsg): ?>
    <div class="card" style="border-color:rgba(16,185,129,0.5); color:#34d399; font-size:13px;"><?= htmlspecialchars($actionMsg) ?></div>
  <?php endif; ?>

  <!-- REMOTE CONTROL -->
  <div class="card">
    <h3 style="margin-top:0; font-size:14px; color:#38bdf8;">🎛️ إرسال أمر فوري للفروع</h3>
    <form method="post" style="display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
      <select name="target_branch" class="input" style="max-width:220px;">
        <option value="all">جميع الفروع (all)</option>
        <?php foreach ($devices as $d): $bid = (string)($d["branch_id"] ?? ""); if (!$bid) continue; ?>
          <option value="<?= htmlspecialchars($bid) ?>"><?= htmlspecialchars($bid) ?> (<?= htmlspecialchars((string)($d["version"] ?? "")) ?>)</option>
        <?php endforeach; ?>
      </select>
      <button type="submit" name="remote_action" value="sync_now" class="btn btn-sky">⚡ مزامنة فورية</button>
      <button type="submit" name="remote_action" value="update_now" class="btn btn-green">⬇️ تحديث الآن</button>
      <button type="submit" name="remote_action" value="kiosk_on" class="btn btn-amber">🖥️ تفعيل الكيوسك</button>
      <button type="submit" name="remote_action" value="kiosk_off" class="btn">🪟 إلغاء الكيوسك</button>
      <button type="submit" name="remote_action" value="restart" class="btn btn-red">🔄 إعادة تشغيل</button>
    </form>
  </div>

  <!-- BRANCHES -->
  <?php foreach ($devices as $d):
    $ts = strtotime((string)($d["last_seen"] ?? "")) ?: 0;
    $online = (time() - $ts) < 600;
    $fin = is_array($d["financial_today"] ?? null) ? $d["financial_today"] : [];
  ?>
  <div class="card">
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; margin-bottom:10px;">
      <div>
        <strong style="font-size:16px;">🏬 <?= htmlspecialchars((string)($d["branch_id"] ?? "")) ?></strong>
        <span style="font-size:11px; color:var(--muted);"> (<?= htmlspecialchars((string)($d["machine_name"] ?? "")) ?>)</span>
        <span class="badge ok"><?= htmlspecialchars((string)($d["version"] ?? "-")) ?></span>
        <span class="badge <?= ($d["mysql_ok"] ?? true) ? 'ok' : 'off' ?>"><?= ($d["mysql_ok"] ?? true) ? '🟢 MySQL متصل' : '🔴 MySQL مفصول' ?></span>
      </div>
      <div>
        <span class="badge <?= $online ? 'ok' : 'off' ?>"><?= $online ? 'متصل الآن' : 'غير متصل' ?></span>
        <span style="font-size:11px; color:var(--muted); margin-right:6px;">متاح: <?= number_format((float)($d["disk_free_gb"] ?? 0), 1) ?> GB</span>
      </div>
    </div>

    <div class="grid" style="margin-bottom:10px;">
      <div class="kpi"><div class="kpi-lbl">مسح الأسعار اليوم</div><div class="kpi-val" style="color:#38bdf8;"><?= (int)($d["today_scans"] ?? 0) ?></div></div>
      <div class="kpi"><div class="kpi-lbl">باركودات غير مسجلة</div><div class="kpi-val" style="color:#f87171;"><?= (int)($d["not_found_today"] ?? 0) ?></div></div>
      <div class="kpi"><div class="kpi-lbl">صافي المبيعات اليوم</div><div class="kpi-val" style="color:#34d399;"><?= number_format((float)($fin["net_sales"] ?? 0), 2) ?></div></div>
      <div class="kpi"><div class="kpi-lbl">المشتريات اليوم</div><div class="kpi-val" style="color:#60a5fa;"><?= number_format((float)($fin["total_purchases"] ?? 0), 2) ?></div></div>
      <div class="kpi"><div class="kpi-lbl">الربح التقديري اليوم</div><div class="kpi-val" style="color:#fbbf24;"><?= number_format((float)($fin["estimated_profit"] ?? 0), 2) ?></div></div>
      <div class="kpi"><div class="kpi-lbl">إجمالي الخزينة</div><div class="kpi-val" style="color:#34d399;"><?= number_format((float)($fin["treasury_total"] ?? 0), 2) ?></div></div>
      <div class="kpi"><div class="kpi-lbl">إجمالي البنوك</div><div class="kpi-val" style="color:#38bdf8;"><?= number_format((float)($fin["banks_total"] ?? 0), 2) ?></div></div>
      <div class="kpi"><div class="kpi-lbl">قيمة المخزون</div><div class="kpi-val" style="color:#fb923c;"><?= number_format((float)($fin["stock_value_with_vat"] ?? 0), 0) ?></div></div>
    </div>

    <?php if (!empty($d["top_scanned_today"])): ?>
      <div style="font-size:12px; font-weight:bold; color:#38bdf8; margin:8px 0 4px;">🔥 أكثر الأصناف مسحاً اليوم</div>
      <table>
        <thead><tr><th>الباركود</th><th>الصنف</th><th>السعر</th><th>المرات</th></tr></thead>
        <tbody>
        <?php foreach (array_slice($d["top_scanned_today"], 0, 5) as $it): ?>
          <tr>
            <td style="font-family:monospace;"><?= htmlspecialchars((string)($it["barcode"] ?? "")) ?></td>
            <td><?= htmlspecialchars((string)($it["name"] ?? "")) ?></td>
            <td style="color:#34d399;"><?= number_format((float)($it["price_with_vat"] ?? 0), 2) ?></td>
            <td style="color:#fbbf24; font-weight:bold;"><?= (int)($it["scan_count"] ?? 0) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>

    <?php if (!empty($d["not_found_top"])): ?>
      <div style="font-size:12px; font-weight:bold; color:#f87171; margin:10px 0 4px;">⚠️ باركودات غير مسجلة اليوم</div>
      <table>
        <thead><tr><th>الباركود</th><th>المحاولات</th></tr></thead>
        <tbody>
        <?php foreach (array_slice($d["not_found_top"], 0, 5) as $nf): ?>
          <tr>
            <td style="font-family:monospace; color:#fca5a5;"><?= htmlspecialchars((string)($nf["barcode"] ?? "")) ?></td>
            <td style="color:#fbbf24; font-weight:bold;"><?= (int)($nf["scan_count"] ?? 0) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
  <?php endforeach; ?>

  <?php if (!empty($commands)): ?>
  <div class="card">
    <h3 style="margin-top:0; font-size:14px; color:#cbd5e1;">📜 آخر الأوامر المرسلة</h3>
    <table>
      <thead><tr><th>الفرع</th><th>الأمر</th><th>الوقت</th></tr></thead>
      <tbody>
      <?php foreach (array_slice($commands, 0, 8) as $c): ?>
        <tr>
          <td><?= htmlspecialchars((string)($c["target_branch"] ?? "")) ?></td>
          <td style="color:#34d399; font-weight:bold;"><?= htmlspecialchars((string)($c["action"] ?? "")) ?></td>
          <td style="color:var(--muted);"><?= htmlspecialchars(substr((string)($c["created_at"] ?? ""), 0, 19)) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
<?php endif; ?>
</div>
</body>
</html>
