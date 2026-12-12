<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/Shortener.php';

use MiniLink\Shortener;

function assertTrue(bool $cond, string $msg): void
{
    if (!$cond) {
        fwrite(STDERR, "FAIL: {$msg}\n");
        exit(1);
    }
}

$s = new Shortener('sqlite::memory:');

// 1. Create custom link
$created = $s->create('https://github.com/Caddinsk/WinCenter', 'wincenter');
assertTrue($created['code'] === 'wincenter', 'Custom alias should match');

// 2. Resolve & increment clicks
$target = $s->resolveAndTrack('wincenter');
assertTrue($target === 'https://github.com/Caddinsk/WinCenter', 'Resolved URL should match');

$recent = $s->listRecent(5);
assertTrue(count($recent) === 1 && (int) $recent[0]['clicks'] === 1, 'Click counter should be 1');

// 3. Random code generation
$rand = $s->create('https://example.com');
assertTrue(strlen($rand['code']) === 6, 'Random code should be 6 chars');

// 4. Reject non-http schemes
$rejected = false;
try {
    $s->create('javascript:alert(1)');
} catch (InvalidArgumentException $e) {
    $rejected = true;
}
assertTrue($rejected, 'Non-HTTP schemes must be rejected');

echo "All MiniLink tests passed.\n";
