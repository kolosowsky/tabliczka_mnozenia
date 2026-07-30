<?php
declare(strict_types=1);

require_once __DIR__ . DIRECTORY_SEPARATOR . 'db.php';

function h(string $s): string { return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    http_response_code(400);
    echo "Brak poprawnego parametru id.\n";
    exit;
}

$pdo = db();
$stmt = $pdo->prepare('SELECT id, created_at, correct_count, total_count, payload_json FROM attempts WHERE id = :id');
$stmt->execute([':id' => $id]);
$row = $stmt->fetch();
if (!$row) {
    http_response_code(404);
    echo "Nie znaleziono wyniku.\n";
    exit;
}

$payload = json_decode((string)$row['payload_json'], true);
if (!is_array($payload)) {
    $payload = [];
}
$mode = (string)($payload['mode'] ?? 'mul');
$timeLimitSeconds = isset($payload['timeLimitSeconds']) ? (int)$payload['timeLimitSeconds'] : null;
$elapsedSeconds = isset($payload['elapsedSeconds']) ? (int)$payload['elapsedSeconds'] : null;
$timedOut = (bool)($payload['timedOut'] ?? false);
$tasks = $payload['tasks'] ?? [];
if (!is_array($tasks)) { $tasks = []; }

?>
<!doctype html>
<html lang="pl">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Nauka tabliczki mnożenia — szczegóły #<?= (int)$row['id'] ?></title>
  <link rel="stylesheet" href="style.css" />
</head>
<body>
  <div class="topbar">
    <div><strong>Szczegóły wyniku</strong></div>
    <div>
      <a href="results.php">Wyniki</a>
      &nbsp;·&nbsp;
      <a href="index.php">Test</a>
    </div>
  </div>

  <div class="paper">
    <div class="content">
      <h1>Wynik #<?= (int)$row['id'] ?></h1>
      <p class="sub">
        Data: <?= h((string)$row['created_at']) ?> ·
        Poprawne: <?= (int)$row['correct_count'] ?> / <?= (int)$row['total_count'] ?>
      </p>

      <div class="score">
        <strong>Dane z JSON:</strong>
        zadań: <?= (int)($payload['total'] ?? $row['total_count']) ?>,
        poprawnych: <?= (int)($payload['correctCount'] ?? $row['correct_count']) ?>
        <span class="pill" style="margin-left:10px;">tryb: <?= h($mode) ?></span>
        <?php if ($timeLimitSeconds !== null): ?>
          <span class="pill" style="margin-left:6px;">limit: <?= (int)$timeLimitSeconds ?>s</span>
        <?php endif; ?>
        <?php if ($elapsedSeconds !== null): ?>
          <span class="pill" style="margin-left:6px;">czas: <?= (int)$elapsedSeconds ?>s</span>
        <?php endif; ?>
        <?php if ($timedOut): ?>
          <span class="pill bad" style="margin-left:6px;">timeout</span>
        <?php endif; ?>
      </div>

      <?php if (!$tasks): ?>
        <p class="sub">Brak szczegółów w payload_json.</p>
      <?php else: ?>
        <table class="table">
          <thead>
            <tr>
              <th>#</th>
              <th>Równanie</th>
              <th>Poprawna</th>
              <th>Odpowiedź ucznia</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($tasks as $i => $t): ?>
              <?php
                $a = (int)($t['a'] ?? 0);
                $b = (int)($t['b'] ?? 0);
                $op = (string)($t['op'] ?? 'mul');
                $sign = ($op === 'div') ? '÷' : '×';
                $correct = (int)($t['correct'] ?? ($a * $b));
                $ans = $t['answer'] ?? null;
                $isCorrect = (bool)($t['isCorrect'] ?? false);
              ?>
              <tr>
                <td><?= (int)$i + 1 ?></td>
                <td><?= $a ?> <?= h($sign) ?> <?= $b ?></td>
                <td><?= $correct ?></td>
                <td><?= ($ans === null ? '—' : (int)$ans) ?></td>
                <td>
                  <?php if ($isCorrect): ?>
                    <span class="pill ok">OK</span>
                  <?php else: ?>
                    <span class="pill bad">BŁĄD</span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>
  </div>
</body>
</html>
