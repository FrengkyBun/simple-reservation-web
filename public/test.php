<?php
declare(strict_types=1);
ini_set('display_errors', '1');
error_reporting(E_ALL);

date_default_timezone_set('Asia/Tokyo');

/**
 * Simple Clinic Reservation (Calendar + Time Slots)
 * - PHP 8+, SQLite (file-based)
 * - Max N per 1-hour slot (default 3)
 * - Per-weekday opening/closing times
 * - JSON endpoints:
 *    GET  ?action=availability&date=YYYY-MM-DD
 *    POST ?action=reserve   {name, phone, email?, date, hour}
 *
 * To reset data: delete reservation.db
 */

// ---------- CONFIG ----------
$dbFile = __DIR__ . '/reservation.db';

// Weekday rules (0=Sun ... 6=Sat). null = closed.
// open/close are 24h integers (e.g., 9..17 means 09:00,10:00,...16:00)
$DEFAULT_RULES = [
  0 => null,                      // Sun: closed
  1 => ['open'=>9,  'close'=>17, 'maxPerHour'=>3], // Mon
  2 => ['open'=>9,  'close'=>17, 'maxPerHour'=>3], // Tue
  3 => ['open'=>9,  'close'=>17, 'maxPerHour'=>3], // Wed
  4 => ['open'=>9,  'close'=>17, 'maxPerHour'=>3], // Thu
  5 => ['open'=>9,  'close'=>17, 'maxPerHour'=>3], // Fri
  6 => ['open'=>9,  'close'=>12, 'maxPerHour'=>3], // Sat
];

// Allow CORS if you want to embed from another domain:
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Content-Type');
header('Access-Control-Allow-Methods: GET,POST,OPTIONS');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

// ---------- DB INIT ----------
$pdo = new PDO('sqlite:' . $dbFile);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$pdo->exec("
CREATE TABLE IF NOT EXISTS reservations (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  name TEXT NOT NULL,
  phone TEXT NOT NULL,
  email TEXT,
  date TEXT NOT NULL,     -- YYYY-MM-DD
  hour INTEGER NOT NULL,  -- 0-23
  created_at TEXT NOT NULL
);
");

$pdo->exec("
CREATE TABLE IF NOT EXISTS rules (
  weekday INTEGER PRIMARY KEY, -- 0=Sun..6=Sat
  open_hour INTEGER,
  close_hour INTEGER,
  max_per_hour INTEGER
);
");

// Seed default rules if empty
$exists = (int)$pdo->query("SELECT COUNT(*) FROM rules")->fetchColumn();
if ($exists === 0) {
  $stmt = $pdo->prepare("INSERT INTO rules (weekday, open_hour, close_hour, max_per_hour) VALUES (?, ?, ?, ?)");
  foreach ($DEFAULT_RULES as $wd => $rule) {
    if ($rule === null) {
      $stmt->execute([$wd, null, null, null]);
    } else {
      $stmt->execute([$wd, $rule['open'], $rule['close'], $rule['maxPerHour']]);
    }
  }
}

// ---------- HELPERS ----------
function json_out($data, int $code=200): void {
  http_response_code($code);
  header('Content-Type: application/json; charset=utf-8');
  echo json_encode($data, JSON_UNESCAPED_UNICODE);
  exit;
}
function iso_today(): string { return (new DateTime('today'))->format('Y-m-d'); }
function valid_iso_date(string $s): bool { return (bool)DateTime::createFromFormat('Y-m-d', $s); }
function get_rule_for_date(PDO $pdo, string $iso): ?array {
  $dt = DateTime::createFromFormat('Y-m-d', $iso);
  if (!$dt) return null;
  $wd = (int)$dt->format('w');
  $q = $pdo->prepare("SELECT open_hour, close_hour, max_per_hour FROM rules WHERE weekday=?");
  $q->execute([$wd]);
  $row = $q->fetch(PDO::FETCH_ASSOC);
  if (!$row) return null;
  if ($row['open_hour'] === null || $row['close_hour'] === null || (int)$row['open_hour'] >= (int)$row['close_hour']) {
    return null; // closed
  }
  return [
    'open' => (int)$row['open_hour'],
    'close'=> (int)$row['close_hour'],
    'maxPerHour' => (int)$row['max_per_hour'],
  ];
}
function remaining_for(PDO $pdo, string $iso, int $hour, int $maxPerHour): int {
  $stmt = $pdo->prepare("SELECT COUNT(*) FROM reservations WHERE date=? AND hour=?");
  $stmt->execute([$iso, $hour]);
  $booked = (int)$stmt->fetchColumn();
  return max(0, $maxPerHour - $booked);
}
function is_past_slot(string $iso, int $hour): bool {
  $now = new DateTime();
  $slot = DateTime::createFromFormat('Y-m-d H:i:s', $iso . ' ' . str_pad((string)$hour, 2, '0', STR_PAD_LEFT) . ':00:00');
  return $slot < $now;
}
function sanitize($v): string {
  return trim((string)$v);
}

// ---------- API: availability ----------
if (isset($_GET['action']) && $_GET['action'] === 'availability') {
  $date = sanitize($_GET['date'] ?? '');
  if (!valid_iso_date($date)) json_out(['error'=>'Invalid date'], 422);

  $rule = get_rule_for_date($pdo, $date);
  if ($rule === null) {
    json_out(['date'=>$date, 'closed'=>true, 'slots'=>[]]);
  }

  $slots = [];
  for ($h = $rule['open']; $h < $rule['close']; $h++) {
    $remaining = remaining_for($pdo, $date, $h, $rule['maxPerHour']);
    $slots[] = [
      'hour' => $h,
      'label'=> sprintf('%02d:00', $h),
      'remaining' => $remaining,
      'full' => $remaining === 0,
      'disabled' => $remaining === 0 || is_past_slot($date, $h),
    ];
  }

  // Badge color (rough availability)
  $totalSlots = max(0, $rule['close'] - $rule['open']);
  $totalCap = $totalSlots * $rule['maxPerHour'];
  $booked = (int)$pdo->query("SELECT COUNT(*) FROM reservations WHERE date='$date'")->fetchColumn();
  $remainingAll = max(0, $totalCap - $booked);
  $ratio = $totalCap ? ($remainingAll / $totalCap) : 0;
  $badge = ($ratio <= 0.0) ? 'gray' : (($ratio < 0.34) ? 'red' : (($ratio < 0.67) ? 'amber' : 'green'));

  json_out([
    'date' => $date,
    'closed' => false,
    'badge' => $badge,
    'rule' => $rule,
    'slots' => $slots,
  ]);
}

// ---------- API: reserve ----------
if (isset($_GET['action']) && $_GET['action'] === 'reserve' && $_SERVER['REQUEST_METHOD']==='POST') {
  $name  = sanitize($_POST['name']  ?? '');
  $phone = sanitize($_POST['phone'] ?? '');
  $email = sanitize($_POST['email'] ?? '');
  $date  = sanitize($_POST['date']  ?? '');
  $hour  = isset($_POST['hour']) ? (int)$_POST['hour'] : -1;

  if ($name === '' || $phone === '' || !valid_iso_date($date) || $hour < 0 || $hour > 23) {
    json_out(['ok'=>false, 'error'=>'Missing or invalid fields'], 422);
  }
  $rule = get_rule_for_date($pdo, $date);
  if ($rule === null) json_out(['ok'=>false, 'error'=>'Closed day'], 409);
  if ($hour < $rule['open'] || $hour >= $rule['close']) json_out(['ok'=>false, 'error'=>'Hour outside business time'], 409);
  if (is_past_slot($date, $hour)) json_out(['ok'=>false, 'error'=>'Past time'], 409);

  $remain = remaining_for($pdo, $date, $hour, $rule['maxPerHour']);
  if ($remain <= 0) json_out(['ok'=>false, 'error'=>'Slot full'], 409);

  $stmt = $pdo->prepare("INSERT INTO reservations (name, phone, email, date, hour, created_at) VALUES (?,?,?,?,?,?)");
  $stmt->execute([$name, $phone, $email, $date, $hour, (new DateTime())->format('Y-m-d H:i:s')]);

  json_out(['ok'=>true, 'message'=>'Reserved', 'date'=>$date, 'hour'=>$hour]);
}

// ---------- PAGE (UI) ----------
$today = iso_today();
$monthStart = (new DateTime('first day of this month'))->format('Y-m-d');
$maxFutureDays = 60; // limit selection window
?>
<!doctype html>
<html lang="ja">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>健診予約</title>
<style>
  :root { --primary:#1976d2; --bg:#fafbff; --card:#ffffff; --text:#222; --muted:#6b7280; }
  *{box-sizing:border-box} body{font-family:system-ui,-apple-system,Segoe UI,Roboto,Helvetica,Arial; background:var(--bg); color:var(--text); margin:0;}
  .container{max-width:980px;margin:24px auto;padding:16px}
  .card{background:var(--card);border-radius:16px;padding:16px;box-shadow:0 8px 24px rgba(0,0,0,.06)}
  .header{display:flex;align-items:center;justify-content:space-between;margin-bottom:12px}
  .title{font-weight:700;font-size:18px}
  .muted{color:var(--muted);font-size:12px}
  .grid{display:grid;gap:12px}
  @media(min-width:900px){.grid{grid-template-columns: 1fr 1fr}}
  .calendar{padding:8px;border-radius:12px;border:1px solid #e5e7eb}
  .cal-head{display:flex;align-items:center;justify-content:space-between;margin-bottom:6px}
  .btn{border:none;border-radius:10px;padding:8px 12px;background:#f2f6ff;color:#1f2937;cursor:pointer}
  .btn.primary{background:var(--primary);color:#fff}
  .month{font-weight:700}
  .week{display:grid;grid-template-columns:repeat(7,1fr);gap:6px;margin-bottom:6px}
  .dow{font-size:11px;color:#6b7280;text-align:center}
  .day{border-radius:10px;padding:8px; text-align:center; cursor:pointer; border:1px solid transparent}
  .day:disabled{opacity:.4;cursor:not-allowed}
  .day.selected{background: #e8f1ff;border-color:#bcd8ff}
  .badge{display:flex;gap:3px;justify-content:center;margin-top:4px}
  .dot{width:6px;height:6px;border-radius:999px;display:inline-block}
  .dot.green{background:#8bc34a}.dot.amber{background:#ffc107}.dot.red{background:#ff7043}.dot.gray{background:#bdbdbd}
  .slot-grid{display:grid;grid-template-columns:repeat(2,1fr);gap:10px}
  @media(min-width:900px){.slot-grid{grid-template-columns:repeat(3,1fr)}}
  .chip{padding:10px;border-radius:14px;border:1px solid #e5e7eb; display:flex; flex-direction:column; align-items:center; gap:6px; background:#fff; cursor:pointer}
  .chip.disabled{opacity:.45; cursor:not-allowed}
  .chip.selected{border-color:#a7c8ff; box-shadow:0 6px 18px rgba(25,118,210,.12)}
  .chip .small{font-size:12px;color:#6b7280}
  .footer{display:flex;justify-content:flex-end;margin-top:8px}
  .field{display:flex;flex-direction:column;gap:6px;margin-top:12px}
  input[type=text], input[type=email]{padding:10px;border-radius:10px;border:1px solid #e5e7eb;font-size:14px}
  .alert{margin-top:10px;padding:10px;border-radius:10px;background:#fef3c7;color:#92400e;font-size:13px}
  .success{background:#ecfdf5;color:#065f46}
  .center{ text-align:center; padding:24px; color:#6b7280 }
</style>
</head>

    <body>
        <div class="container">
            <div class="card">
                <div class="header">
                <div>
                    <div class="title">検診の日時を選択</div>
                    <div class="muted">1時間あたり最大3名まで</div>
                </div>
                <button class="btn" id="refreshBtn">更新</button>
                </div>

                <div class="grid">
                <!-- Calendar -->
                <div class="calendar">
                    <div class="cal-head">
                    <button class="btn" id="prevBtn">←</button>
                    <div class="month" id="monthLabel"></div>
                    <button class="btn" id="nextBtn">→</button>
                    </div>
                    <div class="week">
                    <div class="dow">日</div><div class="dow">月</div><div class="dow">火</div><div class="dow">水</div><div class="dow">木</div><div class="dow">金</div><div class="dow">土</div>
                    </div>
                    <div id="calendarGrid"></div>
                </div>

                <!-- Slots + Form -->
                <div>
                    <div id="slotsBox"></div>
                    <form id="reserveForm" style="display:none">
                    <div class="field">
                        <label>氏名</label>
                        <input type="text" name="name" required>
                    </div>
                    <div class="field">
                        <label>電話</label>
                        <input type="text" name="phone" required>
                    </div>
                    <div class="field">
                        <label>メール (任意)</label>
                        <input type="email" name="email" placeholder="example@domain.jp">
                    </div>
                    <div class="footer">
                        <button class="btn primary" type="submit">この時間で予約</button>
                    </div>
                    <div id="formMsg"></div>
                    </form>
                </div>
                </div>
            </div>
        </div>

    <script>
    (function(){
    const today = new Date(); today.setHours(0,0,0,0);
    const maxFutureDays = <?= (int)$maxFutureDays ?>;

    let currentMonth = new Date(today.getFullYear(), today.getMonth(), 1);
    let selectedDate = null;   // 'YYYY-MM-DD'
    let selectedHour = null;   // number

    const monthLabel = document.getElementById('monthLabel');
    const calendarGrid = document.getElementById('calendarGrid');
    const slotsBox = document.getElementById('slotsBox');
    const form = document.getElementById('reserveForm');
    const formMsg = document.getElementById('formMsg');

    document.getElementById('prevBtn').addEventListener('click', () => { currentMonth.setMonth(currentMonth.getMonth()-1); renderCalendar(); });
    document.getElementById('nextBtn').addEventListener('click', () => { currentMonth.setMonth(currentMonth.getMonth()+1); renderCalendar(); });
    document.getElementById('refreshBtn').addEventListener('click', () => { if(selectedDate) loadAvailability(selectedDate); });

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        if(!selectedDate || selectedHour===null){ showMsg('日付と時間を選択してください'); return; }
        const fd = new FormData(form);
        fd.append('date', selectedDate);
        fd.append('hour', String(selectedHour));
        const res = await fetch('?action=reserve', { method:'POST', body: fd });
        const json = await res.json();
        if(json.ok){
        showMsg('予約が完了しました。ありがとうございます。', true);
        await loadAvailability(selectedDate); // refresh remaining
        } else {
        showMsg(json.error || '予約に失敗しました');
        await loadAvailability(selectedDate);
        }
    });

    function showMsg(text, ok=false){
        formMsg.innerHTML = `<div class="alert ${ok?'success':''}">${text}</div>`;
    }

    function toISO(d){
        return d.toISOString().slice(0,10);
    }
    function addDays(d, n){
        const x = new Date(d); x.setDate(x.getDate()+n); x.setHours(0,0,0,0); return x;
    }

    async function loadAvailability(iso){
        slotsBox.innerHTML = '<div class="center">読み込み中…</div>';
        const res = await fetch(`?action=availability&date=${iso}`);
        const data = await res.json();
        if(data.closed){
        slotsBox.innerHTML = `
            <div class="center">
            <div style="font-size:28px; margin-bottom:8px">😴</div>
            <div>休診日または受付時間外です</div>
            <div class="muted">別の日付をお選びください</div>
            </div>`;
        form.style.display = 'none';
        return;
        }
        // slots
        let html = `<div class="muted" style="margin-bottom:6px">${iso} の空き状況</div>`;
        html += `<div class="slot-grid">`;
        for(const s of data.slots){
        const selected = (selectedHour===s.hour);
        html += `
            <button type="button" class="chip ${s.disabled?'disabled':''} ${selected?'selected':''}"
            data-hour="${s.hour}" ${s.disabled?'disabled':''}>
            <div style="font-weight:700">${s.label}</div>
            <div class="small">${s.full ? '満席' : ('残り ' + s.remaining)}</div>
            </button>`;
        }
        html += `</div>`;
        slotsBox.innerHTML = html;

        // bind
        for(const btn of slotsBox.querySelectorAll('.chip')){
        btn.addEventListener('click', () => {
            if(btn.classList.contains('disabled')) return;
            selectedHour = parseInt(btn.getAttribute('data-hour'),10);
            for(const b of slotsBox.querySelectorAll('.chip')) b.classList.remove('selected');
            btn.classList.add('selected');
            form.style.display = 'block';
        });
        }
    }

    function renderCalendar(){
        // header
        monthLabel.textContent = `${currentMonth.getFullYear()}年 ${currentMonth.getMonth()+1}月`;
        // grid
        const first = new Date(currentMonth.getFullYear(), currentMonth.getMonth(), 1);
        const start = new Date(first); start.setDate(1 - first.getDay()); // start from Sunday row
        const cells = [];
        for(let i=0;i<42;i++){
        const d = addDays(start, i);
        const iso = toISO(d);
        const disabled = d < today || (d - today) / (24*3600*1000) > maxFutureDays;
        const inMonth = d.getMonth() === currentMonth.getMonth();
        cells.push({ d, iso, disabled, inMonth });
        }

        let html = '<div class="week" style="grid-auto-rows:1fr">';
        let rowCount = 0;
        for(let i=0;i<cells.length;i++){
        const c = cells[i];
        if(i%7===0 && i) html += '</div><div class="week" style="grid-auto-rows:1fr">';
        html += `
            <button class="day ${c.inMonth?'':'muted'} ${selectedDate===c.iso?'selected':''}" 
            ${c.disabled?'disabled':''} data-iso="${c.iso}">
            <div>${c.d.getDate()}</div>
            <div class="badge" data-badge="${c.iso}">
                <span class="dot gray"></span>
            </div>
            </button>`;
        }
        html += '</div>';
        calendarGrid.innerHTML = html;

        // bind days
        for(const el of calendarGrid.querySelectorAll('.day')){
        el.addEventListener('click', async () => {
            selectedDate = el.getAttribute('data-iso');
            for(const e of calendarGrid.querySelectorAll('.day')) e.classList.remove('selected');
            el.classList.add('selected');
            await loadAvailability(selectedDate);
        });
        }

        // load badge colors for visible days (closed/availability)
        for (const el of calendarGrid.querySelectorAll('[data-badge]')) {
        const iso = el.getAttribute('data-badge');
        // Skip past/far days
        const d = parseISOToLocalDate(iso);
        if (d < today || (d - today)/(24*3600*1000) > maxFutureDays) continue;
        fetch(`?action=availability&date=${iso}`).then(r=>r.json()).then(j=>{
            const dot = el.querySelector('.dot');
            if (!dot) return;
            const color = j.closed ? 'gray' : (j.badge || 'green');
            dot.className = 'dot ' + color;
        }).catch(()=>{});
        }
    }

    // init
    renderCalendar();
    })();
    </script>

    </body>
    
</html>
