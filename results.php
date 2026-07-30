<?php
declare(strict_types=1);

require_once __DIR__ . DIRECTORY_SEPARATOR . 'db.php';

function h(string $s): string { return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

$pdo = db();
$attempts = $pdo->query('SELECT id, created_at, correct_count, total_count FROM attempts ORDER BY id DESC LIMIT 200')->fetchAll();
?>
<!doctype html>
<html lang="pl">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Nauka tabliczki mnożenia — wyniki</title>
  <link rel="stylesheet" href="style.css" />
</head>
<body>
  <div class="topbar">
    <div><strong>Wyniki</strong></div>
    <div><a href="index.php">Test</a></div>
  </div>

  <div class="paper">
    <div class="content">
      <h1>Lista wyników</h1>
      <p class="sub">Kliknij wynik, żeby zobaczyć szczegóły pobrane z JSON w bazie.</p>

      <?php if (!$attempts): ?>
        <div class="score">Brak zapisanych podejść. Zrób najpierw test na stronie <a href="index.php">Test</a>.</div>
      <?php else: ?>
        <table class="table">
          <thead>
            <tr>
              <th>ID</th>
              <th>Data</th>
              <th>Wynik</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($attempts as $a): ?>
              <tr>
                <td><?= (int)$a['id'] ?></td>
                <td><?= h((string)$a['created_at']) ?></td>
                <td><span class="pill"><?= (int)$a['correct_count'] ?> / <?= (int)$a['total_count'] ?></span></td>
                <td><a href="result.php?id=<?= (int)$a['id'] ?>">Szczegóły</a></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>
  </div>
</body>
</html>

