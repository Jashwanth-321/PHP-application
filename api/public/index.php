<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

/**
 * Lazily opens a PDO connection from DATABASE_URL
 * (format: postgres://user:password@host:port/dbname).
 */
function db(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $url = parse_url(getenv('DATABASE_URL') ?: '');
        if ($url === false || empty($url['host'])) {
            throw new RuntimeException('DATABASE_URL is missing or invalid');
        }

        $dsn = sprintf(
            'pgsql:host=%s;port=%d;dbname=%s',
            $url['host'],
            $url['port'] ?? 5432,
            ltrim($url['path'] ?? '', '/')
        );

        $pdo = new PDO($dsn, urldecode($url['user'] ?? ''), urldecode($url['pass'] ?? ''), [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);

        ensureMenuImages($pdo);
    }

    return $pdo;
}

/**
 * Existing databases skip db/init.sql (it only runs on a fresh volume),
 * so add the image column and fill it in here. Safe to run repeatedly.
 */
function ensureMenuImages(PDO $pdo): void
{
    $pdo->exec('ALTER TABLE menu_items ADD COLUMN IF NOT EXISTS image_url VARCHAR(255)');
    $pdo->exec(
        "UPDATE menu_items
         SET image_url = '/images/menu/' || regexp_replace(lower(name), '[^a-z]+', '-', 'g') || '.jpg'
         WHERE image_url IS NULL"
    );
}

function respond(int $status, mixed $data): never
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function fail(int $status, string $message): never
{
    respond($status, ['error' => $message]);
}

$method = $_SERVER['REQUEST_METHOD'];
$path = rtrim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '/', '/') ?: '/';

try {
    if ($method === 'GET' && $path === '/health') {
        respond(200, ['status' => 'ok']);
    }

    if ($method === 'GET' && $path === '/menu') {
        $rows = db()->query(
            'SELECT id, name, category, description, price_cents::int AS price_cents, image_url
             FROM menu_items WHERE available ORDER BY category, name'
        )->fetchAll();
        respond(200, $rows);
    }

    if ($method === 'GET' && $path === '/orders') {
        $rows = db()->query(
            'SELECT id, customer_name, total_cents::int AS total_cents, status, created_at
             FROM orders ORDER BY created_at DESC LIMIT 50'
        )->fetchAll();
        respond(200, $rows);
    }

    if ($method === 'POST' && $path === '/orders') {
        $input = json_decode(file_get_contents('php://input') ?: '', true);
        $customer = trim((string) ($input['customer_name'] ?? ''));
        $items = $input['items'] ?? [];

        if ($customer === '' || !is_array($items) || $items === []) {
            fail(400, 'customer_name and at least one item are required');
        }

        $pdo = db();
        $pdo->beginTransaction();

        try {
            // Prices are always read from the database, never trusted from the client
            $findItem = $pdo->prepare(
                'SELECT price_cents::int AS price_cents FROM menu_items WHERE id = ? AND available'
            );
            $lines = [];
            $total = 0;

            foreach ($items as $item) {
                $id = (int) ($item['id'] ?? 0);
                $qty = (int) ($item['qty'] ?? 0);
                if ($id <= 0 || $qty <= 0 || $qty > 99) {
                    throw new InvalidArgumentException('Each item needs a valid id and qty (1-99)');
                }

                $findItem->execute([$id]);
                $menu = $findItem->fetch();
                if (!$menu) {
                    throw new InvalidArgumentException("Menu item $id is not available");
                }

                $total += $menu['price_cents'] * $qty;
                $lines[] = ['id' => $id, 'qty' => $qty, 'price' => $menu['price_cents']];
            }

            $insertOrder = $pdo->prepare(
                'INSERT INTO orders (customer_name, total_cents) VALUES (?, ?) RETURNING id'
            );
            $insertOrder->execute([$customer, $total]);
            $orderId = (int) $insertOrder->fetchColumn();

            $insertLine = $pdo->prepare(
                'INSERT INTO order_items (order_id, menu_item_id, quantity, unit_price_cents)
                 VALUES (?, ?, ?, ?)'
            );
            foreach ($lines as $line) {
                $insertLine->execute([$orderId, $line['id'], $line['qty'], $line['price']]);
            }

            $pdo->commit();
            respond(201, ['id' => $orderId, 'total_cents' => $total, 'status' => 'pending']);
        } catch (InvalidArgumentException $e) {
            $pdo->rollBack();
            fail(400, $e->getMessage());
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    fail(404, 'Not found');
} catch (Throwable $e) {
    error_log($e->getMessage());
    fail(500, 'Internal server error');
}
