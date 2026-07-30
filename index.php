<?php
declare(strict_types=1);

session_start();
require_once __DIR__ . DIRECTORY_SEPARATOR . 'db.php';

function h(string $s): string { return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

function appConfig(): array
{
    $path = __DIR__ . DIRECTORY_SEPARATOR . 'config.php';
    if (is_file($path)) {
        $cfg = require $path;
        if (is_array($cfg)) { return $cfg; }
    }
    return [];
}

function normalizeMode(string $mode): string
{
    $mode = strtolower(trim($mode));
    return in_array($mode, ['mul', 'div', 'mix'], true) ? $mode : 'mul';
}

function generateTasks(int $count = 20, int $min = 1, int $max = 10, string $mode = 'mul'): array
{
    $tasks = [];
    for ($i = 0; $i < $count; $i++) {
        $op = $mode;
        if ($mode === 'mix') {
            $op = random_int(0, 1) === 0 ? 'mul' : 'div';
        }

        if ($op === 'div') {
            // Dzielenie bez reszty w zakresie szkolnym:
            // losuj dzielnik (1..10) i wynik (1..10), a potem wylicz dzielną (<=100).
            $divisor = random_int($min, $max);
            $result = random_int($min, $max);
            $dividend = $divisor * $result;
            $tasks[] = ['op' => 'div', 'a' => $dividend, 'b' => $divisor];
            continue;
        }

        $a = random_int($min, $max);
        $b = random_int($min, $max);
        $tasks[] = ['op' => 'mul', 'a' => $a, 'b' => $b];
    }
    return $tasks;
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$score = null;
$details = null;
$mode = 'mul';
$cfg = appConfig();
$timeLimitSeconds = (int)($cfg['test_time_limit_seconds'] ?? 900);
if ($timeLimitSeconds <= 0) { $timeLimitSeconds = 900; }
$startedAt = null;
$elapsedSeconds = null;
$timedOut = false;

if ($method === 'POST') {
    $token = (string)($_POST['token'] ?? '');
    $sessionToken = (string)($_SESSION['token'] ?? '');
    $tasks = $_SESSION['tasks'] ?? null;
    $mode = normalizeMode((string)($_SESSION['mode'] ?? 'mul'));
    $startedAt = isset($_SESSION['started_at']) ? (int)$_SESSION['started_at'] : null;
    if (!is_array($tasks) || $token === '' || $sessionToken === '' || !hash_equals($sessionToken, $token)) {
        http_response_code(400);
        echo "Nieprawidłowa sesja testu. Odśwież stronę i spróbuj ponownie.\n";
        exit;
    }

    $answers = $_POST['ans'] ?? [];
    if (!is_array($answers)) {
        $answers = [];
    }

    $total = count($tasks);
    $correct = 0;
    $rows = [];
    foreach ($tasks as $i => $t) {
        $op = normalizeMode((string)($t['op'] ?? 'mul'));
        if ($op === 'mix') { $op = 'mul'; }
        $a = (int)($t['a'] ?? 0);
        $b = (int)($t['b'] ?? 0);
        $expected = ($op === 'div') ? (int)($a / max(1, $b)) : ($a * $b);
        $raw = $answers[$i] ?? '';
        $given = ($raw === '' || $raw === null) ? null : (int)$raw;
        $isCorrect = ($given !== null && $given === $expected);
        if ($isCorrect) { $correct++; }
        $rows[] = [
            'op' => $op,
            'a' => $a,
            'b' => $b,
            'correct' => $expected,
            'answer' => $given,
            'isCorrect' => $isCorrect,
        ];
    }

    $elapsedSeconds = ($startedAt !== null && $startedAt > 0) ? max(0, time() - $startedAt) : null;
    $timedOut = ($elapsedSeconds !== null && $elapsedSeconds > $timeLimitSeconds);

    $payload = [
        'total' => $total,
        'correctCount' => $correct,
        'mode' => $mode,
        'timeLimitSeconds' => $timeLimitSeconds,
        'elapsedSeconds' => $elapsedSeconds,
        'timedOut' => $timedOut,
        'tasks' => $rows,
    ];

    $pdo = db();
    $stmt = $pdo->prepare('INSERT INTO attempts (correct_count, total_count, payload_json, ip, user_agent) VALUES (:c, :t, :p, :ip, :ua)');
    $stmt->execute([
        ':c' => $correct,
        ':t' => $total,
        ':p' => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ':ip' => $_SERVER['REMOTE_ADDR'] ?? null,
        ':ua' => substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
    ]);
    $attemptId = (int)$pdo->lastInsertId();

    $score = [$correct, $total, $attemptId];
    $details = $rows;

    unset($_SESSION['tasks'], $_SESSION['token'], $_SESSION['mode'], $_SESSION['started_at']);
} else {
    // Dla szkoły podstawowej: zakres 1..10 (wynik max 100)
    $mode = normalizeMode((string)($_GET['mode'] ?? 'mul'));
    $_SESSION['mode'] = $mode;
    $_SESSION['tasks'] = generateTasks(20, 1, 10, $mode);
    $_SESSION['started_at'] = time();
    $_SESSION['token'] = bin2hex(random_bytes(16));
}

$tasks = $_SESSION['tasks'] ?? [];
$token = (string)($_SESSION['token'] ?? '');
$startedAt = isset($_SESSION['started_at']) ? (int)$_SESSION['started_at'] : null;
?>
<!doctype html>
<html lang="pl">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Nauka tabliczki mnożenia — test</title>
  <link rel="stylesheet" href="style.css" />
</head>
<body>
  <div class="topbar">
    <div><strong>Nauka tabliczki mnożenia</strong></div>
    <div><a href="results.php">Wyniki</a></div>
  </div>

  <div class="paper">
    <div class="content">
      <h1>Test: 20 losowych zadań</h1>
      <p class="sub">Zakres: 1..10 (wynik 0–100). Wybierz tryb i kliknij „Losuj ponownie”, żeby zmienić zestaw.</p>

      <div class="actions" style="margin-top:0; margin-bottom:20px;">
        <span class="pill">Tryb:</span>
        <a class="btn secondary" href="index.php?mode=mul">Mnożenie</a>
        <a class="btn secondary" href="index.php?mode=div">Dzielenie</a>
        <a class="btn secondary" href="index.php?mode=mix">Mieszany</a>
        <?php if ($method !== 'POST' && $startedAt !== null): ?>
          <span class="pill" id="timer" style="margin-left:auto;">Czas: --:--</span>
        <?php endif; ?>
      </div>

      <?php if (is_array($score)): ?>
        <div class="score">
          <strong>Wynik:</strong> <?= (int)$score[0] ?> / <?= (int)$score[1] ?>
          <span class="pill" style="margin-left:10px;">
            <a href="result.php?id=<?= (int)$score[2] ?>">Zobacz szczegóły</a>
          </span>
          <span class="pill" style="margin-left:6px;">
            <a href="index.php">Nowy test</a>
          </span>
        </div>
      <?php endif; ?>

      <?php if ($method !== 'POST'): ?>
        <form method="post" action="index.php" id="testForm">
          <input type="hidden" name="token" value="<?= h($token) ?>" />
          <div class="grid">
            <?php foreach ($tasks as $i => $t): ?>
              <?php
                $op = normalizeMode((string)($t['op'] ?? 'mul'));
                if ($op === 'mix') { $op = 'mul'; }
                $a = (int)($t['a'] ?? 0);
                $b = (int)($t['b'] ?? 0);
                $sign = ($op === 'div') ? '÷' : '×';
              ?>
              <div class="row">
                <div class="eq"><?= $i+1 ?>) <?= $a ?> <?= h($sign) ?> <?= $b ?> =</div>
                <input type="number" name="ans[<?= (int)$i ?>]" inputmode="numeric" />
              </div>
            <?php endforeach; ?>
          </div>
          <div class="actions">
            <button class="btn" type="submit">Sprawdź wyniki</button>
            <a class="btn secondary" href="index.php?mode=<?= h($mode) ?>">Losuj ponownie</a>
          </div>
        </form>
        <script>
          (function () {
            const timerEl = document.getElementById('timer');
            const formEl = document.getElementById('testForm');
            if (!timerEl || !formEl) return;

            const startedAt = <?= (int)($startedAt ?? time()) ?>;
            const limitSeconds = <?= (int)$timeLimitSeconds ?>;
            let submitted = false;

            function pad2(n) { return String(n).padStart(2, '0'); }
            function render(remaining) {
              const m = Math.floor(remaining / 60);
              const s = remaining % 60;
              timerEl.textContent = 'Czas: ' + pad2(m) + ':' + pad2(s);
            }

            function tick() {
              const now = Math.floor(Date.now() / 1000);
              const elapsed = Math.max(0, now - startedAt);
              const remaining = Math.max(0, limitSeconds - elapsed);
              render(remaining);
              if (remaining <= 0 && !submitted) {
                submitted = true;
                formEl.requestSubmit ? formEl.requestSubmit() : formEl.submit();
              }
            }

            tick();
            setInterval(tick, 1000);
          })();
        </script>
      <?php else: ?>
        <div class="grid">
          <?php foreach ($details ?? [] as $i => $t): ?>
            <div class="row">
              <div class="eq">
                <?php
                  $op = normalizeMode((string)($t['op'] ?? 'mul'));
                  if ($op === 'mix') { $op = 'mul'; }
                  $sign = ($op === 'div') ? '÷' : '×';
                ?>
                <?= $i+1 ?>) <?= (int)$t['a'] ?> <?= h($sign) ?> <?= (int)$t['b'] ?> =
                <strong><?= (int)$t['correct'] ?></strong>
              </div>
              <?php if ($t['isCorrect']): ?>
                <span class="ok pill">Twoja: <?= (int)$t['answer'] ?></span>
              <?php else: ?>
                <span class="bad pill">Twoja: <?= ($t['answer'] === null ? '—' : (int)$t['answer']) ?></span>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</body>
</html>
