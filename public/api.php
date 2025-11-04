<?php
declare(strict_types=1);
ini_set('display_errors','1'); error_reporting(E_ALL);
date_default_timezone_set('Asia/Tokyo');

/**
 * Minimal Reservation API
 * Endpoints:
 *   GET  api.php?action=availability&date=YYYY-MM-DD
 *   POST api.php?action=reserve (name, phone, email?, date, hour)
 */

$dbFile = __DIR__ . '/reservation.db';

$pdo = new PDO('sqlite:' . $dbFile);

// $pdo = new PDO(
//   'mysql:host=localhost;dbname=amaclinic_mdbz2025;charset=utf8mb4',
//   'amamclinic_mnjmt1',
//   'ofs0607n0m',
//   [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
// );

$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);



$pdo->exec("CREATE TABLE IF NOT EXISTS reservations (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  name TEXT NOT NULL,
  phone TEXT NOT NULL,
  email TEXT,
  date TEXT NOT NULL,    -- YYYY-MM-DD
  hour INTEGER NOT NULL, -- 0..23
  created_at TEXT NOT NULL
)");
$pdo->exec("CREATE TABLE IF NOT EXISTS rules (
  weekday INTEGER PRIMARY KEY, -- 0=Sun..6=Sat
  open_hour INTEGER, close_hour INTEGER, max_per_hour INTEGER
)");

$defaults = [
  0 => null,                                   // Sun: closed
  1 => ['open'=>9,  'close'=>17, 'max'=>3],    // Mon
  2 => ['open'=>9,  'close'=>17, 'max'=>3],
  3 => ['open'=>9,  'close'=>17, 'max'=>3],
  4 => ['open'=>9,  'close'=>17, 'max'=>3],
  5 => ['open'=>9,  'close'=>17, 'max'=>3],
  6 => ['open'=>9,  'close'=>12, 'max'=>3],    // Sat
];
if ((int)$pdo->query("SELECT COUNT(*) FROM rules")->fetchColumn() === 0) {
  $ins = $pdo->prepare("INSERT INTO rules(weekday,open_hour,close_hour,max_per_hour) VALUES (?,?,?,?)");
  foreach ($defaults as $wd=>$r) {
    $r ? $ins->execute([$wd,$r['open'],$r['close'],$r['max']]) : $ins->execute([$wd,null,null,null]);
  }
}

function out($payload,int $code=200){ http_response_code($code); header('Content-Type: application/json; charset=utf-8'); echo json_encode($payload, JSON_UNESCAPED_UNICODE); exit; }
function vdate($s){ return (bool)DateTime::createFromFormat('Y-m-d',$s); }
function ruleFor(PDO $pdo,string $iso): ?array {
  $wd = (int)DateTime::createFromFormat('Y-m-d',$iso)->format('w');
  $st = $pdo->prepare("SELECT open_hour,close_hour,max_per_hour FROM rules WHERE weekday=?");
  $st->execute([$wd]);
  $r = $st->fetch(PDO::FETCH_ASSOC);
  if(!$r || $r['open_hour']===null || $r['close_hour']===null || (int)$r['open_hour'] >= (int)$r['close_hour']) return null;
  return ['open'=>(int)$r['open_hour'],'close'=>(int)$r['close_hour'],'max'=>(int)$r['max_per_hour']];
}
function booked(PDO $pdo,string $date,int $hour): int {
  $s=$pdo->prepare("SELECT COUNT(*) FROM reservations WHERE date=? AND hour=?");
  $s->execute([$date,$hour]); return (int)$s->fetchColumn();
}
function isPast(string $date,int $hour): bool {
  $slot = DateTime::createFromFormat('Y-m-d H:i:s', $date.' '.str_pad((string)$hour,2,'0',STR_PAD_LEFT).':00:00');
  return $slot < new DateTime();
}

$action = $_GET['action'] ?? '';
if ($action === 'availability') {
  $date = $_GET['date'] ?? '';
  if (!vdate($date)) out(['error'=>'Invalid date'],422);

  $rule = ruleFor($pdo,$date);
  if (!$rule) out(['date'=>$date,'closed'=>true,'slots'=>[]]);

  $slots = [];
  for ($h=$rule['open']; $h<$rule['close']; $h++) {
    $remaining = max(0, $rule['max'] - booked($pdo,$date,$h));
    $slots[] = [
      'hour'=>$h,
      'label'=>sprintf('%02d:00',$h),
      'remaining'=>$remaining,
      'full'=>$remaining===0,
      'disabled'=>$remaining===0 || isPast($date,$h),
    ];
  }
  $total = ($rule['close']-$rule['open'])*$rule['max'];
  $todayCount = (int)$pdo->query("SELECT COUNT(*) FROM reservations WHERE date='".$date."'")->fetchColumn();
  $ratio = $total ? (max(0,$total-$todayCount)/$total) : 0;
  $badge = $ratio<=0? 'gray' : ($ratio<0.34? 'red' : ($ratio<0.67? 'amber':'green'));

  out(['date'=>$date,'closed'=>false,'badge'=>$badge,'slots'=>$slots]);
}

if ($action === 'reserve' && $_SERVER['REQUEST_METHOD']==='POST') {
  $name = trim($_POST['name'] ?? '');
  $phone = trim($_POST['phone'] ?? '');
  $email = trim($_POST['email'] ?? '');
  $date = trim($_POST['date'] ?? '');
  $hour = isset($_POST['hour']) ? (int)$_POST['hour'] : -1;

  if ($name==='' || $phone==='' || !vdate($date) || $hour<0 || $hour>23) out(['ok'=>false,'error'=>'Missing or invalid fields'],422);
  $rule = ruleFor($pdo,$date);
  if (!$rule) out(['ok'=>false,'error'=>'Closed day'],409);
  if ($hour<$rule['open'] || $hour>=$rule['close']) out(['ok'=>false,'error'=>'Outside hours'],409);
  if (isPast($date,$hour)) out(['ok'=>false,'error'=>'Past time'],409);
  if (booked($pdo,$date,$hour) >= $rule['max']) out(['ok'=>false,'error'=>'Slot full'],409);

  $ins = $pdo->prepare("INSERT INTO reservations(name,phone,email,date,hour,created_at) VALUES(?,?,?,?,?,?)");
  $ins->execute([$name,$phone,$email,$date,$hour,(new DateTime())->format('Y-m-d H:i:s')]);
  out(['ok'=>true,'message'=>'Reserved','date'=>$date,'hour'=>$hour]);
}

out(['error'=>'Unknown action'],404);