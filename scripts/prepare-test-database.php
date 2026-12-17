<?php

/**
 * Local development only. Copies the migrated development database (from
 * `.env`) into the dedicated test database (from `.env.testing`) and removes
 * catalog, marketplace, customer and order content, so tests start from the
 * state of a fresh install with every migration applied.
 *
 * Usage: php scripts/prepare-test-database.php
 *
 * Requires the local MySQL Docker container (default `bagisto-mysql`,
 * override with TEST_DB_DOCKER_CONTAINER). Refuses to run unless the target
 * database name ends in `_test` and differs from the source.
 */
$root = dirname(__DIR__);

function readEnvFile(string $path): array
{
    if (! is_file($path)) {
        fwrite(STDERR, "Missing {$path}\n");
        exit(1);
    }

    $values = [];

    foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        if (str_starts_with(trim($line), '#') || ! str_contains($line, '=')) {
            continue;
        }

        [$key, $value] = explode('=', $line, 2);
        $values[trim($key)] = trim(trim($value), '"\'');
    }

    return $values;
}

$source = readEnvFile($root.'/.env');
$target = readEnvFile($root.'/.env.testing');

$sourceDb = $source['DB_DATABASE'] ?? '';
$targetDb = $target['DB_DATABASE'] ?? '';

if (! str_ends_with($targetDb, '_test') || $targetDb === $sourceDb) {
    fwrite(STDERR, "Refusing: .env.testing DB_DATABASE must end in _test and differ from .env ({$targetDb}).\n");
    exit(1);
}

if (! in_array($target['DB_HOST'] ?? '', ['127.0.0.1', 'localhost'], true)) {
    fwrite(STDERR, "Refusing: the test database must be on localhost.\n");
    exit(1);
}

$container = getenv('TEST_DB_DOCKER_CONTAINER') ?: 'bagisto-mysql';
$user = $source['DB_USERNAME'];

putenv('MYSQL_PWD='.$source['DB_PASSWORD']);

$copy = sprintf(
    'docker exec -e MYSQL_PWD %s sh -c %s',
    escapeshellarg($container),
    escapeshellarg(sprintf(
        'mysqldump --single-transaction --no-tablespaces --routines -u%1$s %2$s | mysql -u%1$s %3$s',
        $user,
        $sourceDb,
        $targetDb
    ))
);

echo "Copying {$sourceDb} into {$targetDb}...\n";
passthru($copy, $exitCode);

if ($exitCode !== 0) {
    fwrite(STDERR, "Copy failed ({$exitCode}).\n");
    exit($exitCode);
}

$pdo = new PDO(
    sprintf('mysql:host=%s;port=%s;dbname=%s', $target['DB_HOST'], $target['DB_PORT'] ?? 3306, $targetDb),
    $target['DB_USERNAME'],
    $target['DB_PASSWORD'],
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

$firstAdminId = (int) $pdo->query('SELECT MIN(id) FROM admins')->fetchColumn();

/**
 * Children before parents: the marketplace financial tables restrict deletes
 * of their orders and vendors, so they go first. Foreign key checks stay on,
 * so Bagisto's own cascades (invoices, order items, addresses...) still run.
 */
$statements = [
    'DELETE FROM marketplace_payment_allocations',
    'DELETE FROM marketplace_payment_installments',
    'DELETE FROM marketplace_payment_plans',
    'DELETE FROM marketplace_payments',
    'DELETE FROM marketplace_financial_entries',
    'DELETE FROM marketplace_financial_transactions',
    'DELETE FROM marketplace_invoice_financials',
    'DELETE FROM marketplace_order_item_financials',
    'DELETE FROM marketplace_order_financials',
    'DELETE FROM marketplace_company_payment_policies',
    'DELETE FROM marketplace_vendor_admins',
    'DELETE FROM marketplace_ownership_audit_log',
    'DELETE FROM marketplace_vendor_products',
    "DELETE FROM marketplace_vendors WHERE type <> 'system'",
    'DELETE FROM cart_items',
    'DELETE FROM cart',
    'DELETE FROM orders',
    'DELETE FROM customers',
    'DELETE FROM products',
    "DELETE FROM admins WHERE id <> {$firstAdminId}",
];

foreach ($statements as $sql) {
    $count = $pdo->exec($sql);
    echo str_pad($sql, 60)." {$count}\n";
}

echo "Done. Run: php artisan test --testsuite=\"Marketplace Feature Test\"\n";
