<?php
declare(strict_types=1);
ini_set('display_errors','1'); error_reporting(E_ALL);
date_default_timezone_set('Asia/Tokyo');

/**
 * Usage:
 *   php migrate_sqlite_to_mysql.php
 * or open in browser once.
 *
 * Copies:
 *   SQLite -> reservations, rules
 *   into   -> MySQL    , rules
 */

// --- CONFIG ---
// 1) SQLite file:
$sqlitePath = __DIR__ . '/reservation.db';

// 2) MySQL connection:
$mysqlDsn  = 'mysql:host=YOUR_HOST;dbname=YOUR_DB;charset=utf8mb4';
$mysqlUser = 'YOUR_USER';
$mysqlPass = 'YOUR_PASS';

// ---------------- SQLite connect ----------------
if (!file_exists($sqlitePath)) {
  exit("SQLite file not found: $sqlitePath\n");
}
$sqlite = new PDO('sqlite:' . $sqlitePath);
$sqlite->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// ---------------- MySQL connect -----------------
$mysql = new PDO($mysqlDsn, $mysqlUser, $mysqlPass, [
  PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
  PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);

// Ensure tables exist (same DDL as instructions; safe to run again)
$mysql->exec("
CREATE TABLE IF NOT EXISTS reservations (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(100) NOT NULL,
  phone VARCHAR(30) NOT NULL,
  email VARCHAR(255),
  `date` DATE NOT NULL,
  hour TINYINT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_date_hour (`date`, hour)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
");
$mysql->exec("
CREATE TABLE IF NOT EXISTS rules (
  weekday TINYINT UNSIGNED NOT NULL,
  open_hour TINYINT UNSIGNED,
  close_hour TINYINT UNSIGNED,
  max_per_hour TINYINT UNSIGNED,
  PRIMARY KEY (weekday)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
");

// ---- MIGRATE rules ----
echo "Migrating rules...\n";
$rules = $sqlite->query("SELECT weekday, open_hour, close_hour, max_per_hour FROM rules")->fetchAll();

$insRule = $mysql->prepare("
  INSERT INTO rules (weekday, open_hour, close_hour, max_per_hour)
  VALUES (:weekday, :open_hour, :close_hour, :max_per_hour)
  ON DUPLICATE KEY UPDATE
    open_hour=VALUES(open_hour),
    close_hour=VALUES(close_hour),
    max_per_hour=VALUES(max_per_hour)
");

foreach ($rules as $r) {
  $insRule->execute([
    ':weekday'     => $r['weekday'],
    ':open_hour'   => $r['open_hour'] !== null ? (int)$r['open_hour'] : null,
    ':close_hour'  => $r['close_hour'] !== null ? (int)$r['close_hour'] : null,
    ':max_per_hour'=> $r['max_per_hour'] !== null ? (int)$r['max_per_hour'] : null,
  ]);
}
echo "Rules migrated: ".count($rules)."\n";

// ---- MIGRATE reservations ----
echo "Migrating reservations...\n";
$resRows = $sqlite->query("SELECT id, name, phone, email, date, hour, created_at FROM reservations ORDER BY id")->fetchAll();

// We’ll insert with the same id values; if you want new AUTO_INCREMENT ids, drop `id` in the insert and column list.
$insRes = $mysql->prepare("
  INSERT INTO reservations (id, name, phone, email, `date`, hour, created_at)
  VALUES (:id, :name, :phone, :email, :date, :hour, :created_at)
  ON DUPLICATE KEY UPDATE
    name=VALUES(name),
    phone=VALUES(phone),
    email=VALUES(email),
    `date`=VALUES(`date`),
    hour=VALUES(hour),
    created_at=VALUES(created_at)
");

$copied = 0;
foreach ($resRows as $row) {
  // Normalize date format for MySQL DATE (YYYY-MM-DD)
  $dateStr = $row['date'];
  // created_at to DATETIME (already YYYY-MM-DD HH:MM:SS from your app)
  $created = $row['created_at'];

  $insRes->execute([
    ':id'         => (int)$row['id'],
    ':name'       => $row['name'],
    ':phone'      => $row['phone'],
    ':email'      => $row['email'],
    ':date'       => $dateStr,
    ':hour'       => (int)$row['hour'],
    ':created_at' => $created,
  ]);
  $copied++;
}
echo "Reservations migrated: $copied\n";

echo "Done ✅\n";