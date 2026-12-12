<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/Shortener.php';

use MiniLink\Shortener;

$dataDir = __DIR__ . '/../data';
if (!is_dir($dataDir)) {
    mkdir($dataDir, 0775, true);
}

$shortener = new Shortener('sqlite:' . $dataDir . '/minilink.sqlite');
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$path = trim((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/');

// JSON API: POST /api/shorten
if ($path === 'api/shorten' && $method === 'POST') {
    header('Content-Type: application/json; charset=utf-8');
    $body = json_decode((string) file_get_contents('php://input'), true) ?: $_POST;
    try {
        $link = $shortener->create((string) ($body['url'] ?? ''), isset($body['code']) ? (string) $body['code'] : null);
        http_response_code(201);
        echo json_encode(['ok' => true, 'data' => $link], JSON_UNESCAPED_SLASHES);
    } catch (\Throwable $e) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
    }
    exit;
}

// Redirect short code
if ($path !== '' && $path !== 'index.php' && $method === 'GET') {
    $target = $shortener->resolveAndTrack($path);
    if ($target !== null) {
        header('Location: ' . $target, true, 302);
        exit;
    }
    http_response_code(404);
    echo 'Link not found.';
    exit;
}

$flash = null;
$error = null;
if ($method === 'POST') {
    try {
        $created = $shortener->create((string) ($_POST['url'] ?? ''), (string) ($_POST['code'] ?? ''));
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost:8000';
        $flash = 'http://' . $host . '/' . $created['code'];
    } catch (\Throwable $e) {
        $error = $e->getMessage();
    }
}

$recent = $shortener->listRecent(15);
?>
<!doctype html>
<html lang="pt-BR">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>MiniLink — Noir URL Shortener</title>
  <style>
    * { box-sizing: border-box; font-family: 'Segoe UI', system-ui, sans-serif; }
    body { margin: 0; min-height: 100vh; background: #050507; color: #e4e4e9; display: flex; justify-content: center; padding: 48px 16px; }
    .wrap { width: 100%; max-width: 720px; }
    h1 { font-size: 34px; margin: 0 0 6px; color: #fff; letter-spacing: -0.5px; }
    .sub { color: #848490; margin: 0 0 24px; font-size: 14px; }
    .card { background: #0c0c0f; border: 1px solid #1f1f26; border-radius: 14px; padding: 20px; margin-bottom: 18px; }
    .row { display: flex; gap: 10px; flex-wrap: wrap; }
    input { flex: 1; min-width: 180px; background: #07070a; border: 1px solid #262630; border-radius: 10px; padding: 11px 14px; color: #fff; font-size: 14px; }
    input:focus { outline: none; border-color: #00d4ff; }
    button { background: #fff; color: #050507; border: 0; border-radius: 22px; padding: 11px 22px; font-weight: 700; cursor: pointer; font-size: 14px; }
    button:hover { background: #e2e2e8; }
    .msg { margin-top: 12px; padding: 10px 14px; border-radius: 10px; font-size: 13px; }
    .ok { background: #07222b; border: 1px solid #00d4ff; color: #9cf2ff; }
    .err { background: #2a0d16; border: 1px solid #fb7185; color: #fda4af; }
    table { width: 100%; border-collapse: collapse; font-size: 13px; }
    th, td { text-align: left; padding: 10px 8px; border-bottom: 1px solid #18181f; }
    th { color: #7a7a86; font-size: 11px; text-transform: uppercase; }
    a { color: #00d4ff; text-decoration: none; }
    a:hover { text-decoration: underline; }
    .url { max-width: 340px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; color: #a4a4b0; }
  </style>
</head>
<body>
  <div class="wrap">
    <h1>MiniLink.</h1>
    <p class="sub">Self-hosted minimalist URL shortener &amp; click tracker in pure PHP 8 + SQLite.</p>

    <div class="card">
      <form method="post" class="row">
        <input type="url" name="url" placeholder="https://github.com/Caddinsk/WinCenter" required>
        <input type="text" name="code" placeholder="Alias opcional (ex: wincenter)" style="max-width:210px">
        <button type="submit">Encurtar →</button>
      </form>
      <?php if ($flash): ?>
        <div class="msg ok">Link criado: <a href="<?= htmlspecialchars($flash) ?>"><?= htmlspecialchars($flash) ?></a></div>
      <?php elseif ($error): ?>
        <div class="msg err"><?= htmlspecialchars($error) ?></div>
      <?php endif; ?>
    </div>

    <div class="card">
      <table>
        <thead><tr><th>Código</th><th>Destino</th><th>Cliques</th><th>Criado (UTC)</th></tr></thead>
        <tbody>
          <?php if (empty($recent)): ?>
            <tr><td colspan="4" style="color:#6c6c78">Nenhum link criado ainda.</td></tr>
          <?php else: foreach ($recent as $row): ?>
            <tr>
              <td><a href="/<?= htmlspecialchars((string)$row['code']) ?>">/<?= htmlspecialchars((string)$row['code']) ?></a></td>
              <td class="url" title="<?= htmlspecialchars((string)$row['url']) ?>"><?= htmlspecialchars((string)$row['url']) ?></td>
              <td><?= (int)$row['clicks'] ?></td>
              <td style="color:#6c6c78"><?= htmlspecialchars((string)$row['created_at']) ?></td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</body>
</html>
