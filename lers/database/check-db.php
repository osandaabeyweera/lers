<?php
// =====================================================================
// LERS database smoke test (Chapter 04). Run from the lers folder:
//     php database/check-db.php
// It connects the same way the app does, prints what is loaded, and then
// tries six inserts/deletes the schema must refuse. Everything runs inside
// a transaction that is rolled back, so no data is changed.
// =====================================================================
declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__));
require APP_ROOT . '/config/config.php';
require APP_ROOT . '/app/Core/Database.php';

$pdo = App\Core\Database::get();

echo "MySQL version : ", $pdo->query('SELECT VERSION()')->fetchColumn(), "\n";
echo "Connected as  : ", $pdo->query('SELECT CURRENT_USER()')->fetchColumn(), "\n";
echo "PHP clock     : ", date('Y-m-d H:i:s'), "\n";
echo "MySQL clock   : ", $pdo->query('SELECT NOW()')->fetchColumn(), "\n\n";

echo "Tables:\n";
$tables = $pdo->query("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() ORDER BY TABLE_NAME")
              ->fetchAll(PDO::FETCH_COLUMN);
foreach ($tables as $t) {
    printf("  %-16s %3d rows\n", $t, $pdo->query("SELECT COUNT(*) FROM `$t`")->fetchColumn());
}

// Each statement below breaks one rule; the test passes when MySQL refuses it.
$mustFail = [
    'end_time before start_time (CHECK)'   => "INSERT INTO reservations (user_id, equipment_id, start_time, end_time) VALUES (3, 1, '2030-01-01 10:00', '2030-01-01 09:00')",
    'duplicate asset_tag (UNIQUE)'         => "INSERT INTO equipment (asset_tag, name, category, location) VALUES ('SP-01', 'x', 'Imaging', 'x')",
    'unknown equipment status (ENUM)'      => "INSERT INTO equipment (asset_tag, name, category, location, status) VALUES ('ZZ-99', 'x', 'Imaging', 'x', 'BROKEN')",
    'booking for a missing user (FK)'      => "INSERT INTO reservations (user_id, equipment_id, start_time, end_time) VALUES (999, 1, '2030-01-01 09:00', '2030-01-01 10:00')",
    'second active qualification (UNIQUE)' => "INSERT INTO qualifications (user_id, equipment_id, granted_by) VALUES (3, 1, 2)",
    'hard delete of a user with history'   => "DELETE FROM users WHERE user_id = 3",
];

echo "\nIntegrity checks:\n";
$failures = 0;
$pdo->beginTransaction();
foreach ($mustFail as $label => $sql) {
    try {
        $pdo->exec($sql);
        echo "  FAIL  $label was accepted\n";
        $failures++;
    } catch (PDOException $e) {
        echo "  ok    $label refused ({$e->errorInfo[1]})\n";
    }
}
$pdo->rollBack();

echo $failures === 0 ? "\nAll checks passed.\n" : "\n$failures check(s) failed.\n";
exit($failures === 0 ? 0 : 1);
