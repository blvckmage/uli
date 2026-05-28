<?php
// Simple PHP + JSON dashboard for an operator.
$dataDir = getenv('DATA_DIR') ?: __DIR__ . '/data';
$dataFile = rtrim($dataDir, '/\\') . '/data.json';
if (!is_dir($dataDir)) {
    mkdir($dataDir, 0755, true);
}
function loadData(): array {
    global $dataFile;
    if (!is_file($dataFile)) {
        return [
            'locations' => [],
            'products' => [],
            'nextLocationId' => 1,
            'nextProductId' => 1,
        ];
    }
    $json = file_get_contents($dataFile);
    $data = json_decode($json, true);
    if (!is_array($data)) {
        return [
            'locations' => [],
            'products' => [],
            'nextLocationId' => 1,
            'nextProductId' => 1,
        ];
    }
    return array_merge([
        'locations' => [],
        'products' => [],
        'nextLocationId' => 1,
        'nextProductId' => 1,
    ], $data);
}
function saveData(array $data): void {
    global $dataFile;
    $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    file_put_contents($dataFile, $json, LOCK_EX);
}
$data = loadData();

function redirect() {
    header('Location: ' . strtok($_SERVER['REQUEST_URI'], '?'));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'add_location') {
        $name = trim($_POST['location_name'] ?? '');
        if ($name !== '') {
            $data['locations'][] = [
                'id' => $data['nextLocationId']++,
                'name' => $name,
            ];
            saveData($data);
        }
        redirect();
    }
    if ($action === 'delete_location') {
        $locationId = (int)($_POST['location_id'] ?? 0);
        if ($locationId > 0) {
            $data['locations'] = array_filter($data['locations'], function ($location) use ($locationId) {
                return $location['id'] !== $locationId;
            });
            $data['locations'] = array_values($data['locations']);
            
            $data['products'] = array_filter($data['products'], function ($product) use ($locationId) {
                return $product['location_id'] !== $locationId;
            });
            $data['products'] = array_values($data['products']);
            
            saveData($data);
        }
        redirect();
    }
    if ($action === 'add_product') {
        $locationId = (int)($_POST['location_id'] ?? 0);
        $name = trim($_POST['product_name'] ?? '');
        if ($locationId > 0 && $name !== '') {
            $hasLocation = false;
            foreach ($data['locations'] as $location) {
                if ($location['id'] === $locationId) {
                    $hasLocation = true;
                    break;
                }
            }
            if ($hasLocation) {
                $data['products'][] = [
                    'id' => $data['nextProductId']++,
                    'location_id' => $locationId,
                    'name' => $name,
                    'count' => 0,
                ];
                saveData($data);
            }
        }
        redirect();
    }
    if ($action === 'delete_product') {
        $productId = (int)($_POST['product_id'] ?? 0);
        if ($productId > 0) {
            $data['products'] = array_filter($data['products'], function ($product) use ($productId) {
                return $product['id'] !== $productId;
            });
            $data['products'] = array_values($data['products']);
            saveData($data);
        }
        redirect();
    }
    if ($action === 'change_count') {
        $productId = (int)($_POST['product_id'] ?? 0);
        $delta = (int)($_POST['delta'] ?? 0);
        if ($productId > 0 && $delta !== 0) {
            foreach ($data['products'] as &$product) {
                if ($product['id'] === $productId) {
                    $product['count'] = max(0, $product['count'] + $delta);
                    saveData($data);
                    break;
                }
            }
            unset($product);
        }
        redirect();
    }
}

$locations = $data['locations'];
usort($locations, function ($a, $b) {
    return $b['id'] <=> $a['id'];
});
$productsByLocation = [];
foreach ($data['products'] as $product) {
    $productsByLocation[$product['location_id']][] = $product;
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Операторский дашборд</title>
    <style>
            body {
                font-family: Inter, system-ui, sans-serif;
                margin: 0;
                background: #f4f6fb;
                color: #1f2937;
            }
            .page {
                max-width: 1000px;
                margin: 0 auto;
                padding: 24px;
            }
            .header {
                display: flex;
                justify-content: space-between;
                align-items: center;
                gap: 16px;
                flex-wrap: wrap;
            }
            .header h1 {
                margin: 0;
                font-size: 2rem;
            }
            .card {
                background: #ffffff;
                border-radius: 18px;
                box-shadow: 0 18px 60px rgba(15, 23, 42, 0.08);
                padding: 24px;
                margin-top: 20px;
            }
            form {
                display: flex;
                gap: 10px;
                flex-wrap: wrap;
                align-items: center;
                margin-top: 16px;
            }
            input[type="text"] {
                padding: 12px 14px;
                border: 1px solid #d1d5db;
                border-radius: 12px;
                min-width: 260px;
                outline: none;
            }
            button {
                border: none;
                border-radius: 12px;
                padding: 12px 18px;
                background: #2563eb;
                color: #fff;
                cursor: pointer;
                font-weight: 600;
                transition: transform 0.15s ease, background-color 0.15s ease;
            }
            button:hover {
                transform: translateY(-1px);
                background: #1d4ed8;
            }
            .location-card {
                background: #f8fafc;
                border: 1px solid #e2e8f0;
                border-radius: 18px;
                padding: 18px;
                margin-top: 18px;
            }
            .location-card h2 {
                margin: 0 0 10px;
                font-size: 1.25rem;
            }
            .product-row {
                display: grid;
                grid-template-columns: 1fr auto;
                gap: 14px;
                align-items: center;
                padding: 12px 0;
                border-bottom: 1px solid #e2e8f0;
            }
            .product-row:last-child {
                border-bottom: none;
            }
            .product-name {
                font-weight: 600;
            }
            .counter {
                display: inline-flex;
                align-items: center;
                gap: 10px;
            }
            .counter button {
                width: 34px;
                height: 34px;
                padding: 0;
                border-radius: 10px;
                background: #ffffff;
                color: #1f2937;
                border: 1px solid #d1d5db;
                box-shadow: none;
            }
            .counter span {
                min-width: 40px;
                text-align: center;
                font-size: 1rem;
                font-weight: 700;
            }
            .empty {
                color: #6b7280;
                margin-top: 12px;
            }
            .small-form input[type="text"] {
                min-width: 200px;
            }
            .location-header {
                display: flex;
                justify-content: space-between;
                align-items: center;
                gap: 16px;
                margin-bottom: 12px;
                border-bottom: 2px solid #e2e8f0;
                padding-bottom: 8px;
            }
            .location-header h2 {
                margin: 0 !important;
                font-size: 1.25rem;
            }
            .btn-delete-location {
                border: 1px solid #fee2e2 !important;
                border-radius: 8px !important;
                padding: 6px 12px !important;
                background: transparent !important;
                color: #ef4444 !important;
                font-size: 0.875rem !important;
                font-weight: 500 !important;
                display: inline-flex;
                align-items: center;
                gap: 6px;
                transition: all 0.15s ease !important;
            }
            .btn-delete-location:hover {
                background: #fee2e2 !important;
                color: #b91c1c !important;
                transform: none !important;
            }
            .product-actions {
                display: inline-flex;
                align-items: center;
                gap: 12px;
            }
            .btn-delete-product {
                border: 1px solid #e5e7eb !important;
                border-radius: 10px !important;
                width: 34px !important;
                height: 34px !important;
                padding: 0 !important;
                background: transparent !important;
                color: #9ca3af !important;
                font-size: 0.875rem !important;
                font-weight: 500 !important;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                transition: all 0.15s ease !important;
            }
            .btn-delete-product:hover {
                background: #fee2e2 !important;
                border-color: #fca5a5 !important;
                color: #ef4444 !important;
                transform: none !important;
            }
            @media (max-width: 700px) {
                .page {
                    padding: 16px;
                }
                .card,
                .location-card {
                    padding: 18px;
                }
                form {
                    flex-direction: column;
                    align-items: stretch;
                }
                input[type="text"] {
                    width: 100%;
                    min-width: auto;
                }
                button {
                    width: 100%;
                }
                .product-row {
                    grid-template-columns: 1fr;
                    gap: 10px;
                }
                .counter {
                    width: 100%;
                    justify-content: flex-start;
                    flex-wrap: wrap;
                }
                .counter button {
                    flex: 0 0 auto;
                }
                .counter span {
                    margin: 0 8px;
                }
            }
    </style>
</head>
<body>
    <div class="page">
        <div class="header">
            <div>
                <h1>Операторский дашборд</h1>
            </div>
        </div>

        <div class="card">
            <h2>Добавить новую точку</h2>
            <form method="post">
                <input type="hidden" name="action" value="add_location">
                <input type="text" name="location_name" placeholder="Название точки" required>
                <button type="submit">Добавить точку</button>
            </form>
        </div>

        <?php if (count($locations) === 0): ?>
            <div class="card empty">
                Пока не добавлено ни одной точки. Создайте первую точку, чтобы прикреплять к ней товары.
            </div>
        <?php endif; ?>

        <?php foreach ($locations as $location): ?>
            <div class="location-card">
                <div class="location-header">
                    <h2><?= htmlspecialchars($location['name'], ENT_QUOTES, 'UTF-8') ?></h2>
                    <form method="post" style="margin: 0;" onsubmit="return confirm('Вы уверены, что хотите удалить эту точку и все её товары?');">
                        <input type="hidden" name="action" value="delete_location">
                        <input type="hidden" name="location_id" value="<?= (int)$location['id'] ?>">
                        <button type="submit" class="btn-delete-location" title="Удалить точку">🗑️ Удалить точку</button>
                    </form>
                </div>
                <form method="post" class="small-form">
                    <input type="hidden" name="action" value="add_product">
                    <input type="hidden" name="location_id" value="<?= (int)$location['id'] ?>">
                    <input type="text" name="product_name" placeholder="Название товара" required>
                    <button type="submit">Добавить товар</button>
                </form>

                <?php $products = $productsByLocation[$location['id']] ?? []; ?>
                <?php if (count($products) === 0): ?>
                    <div class="empty">Нет товаров в этой точке. Добавьте первый товар.</div>
                <?php else: ?>
                    <?php foreach ($products as $product): ?>
                        <div class="product-row">
                            <div>
                                <div class="product-name"><?= htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8') ?></div>
                            </div>
                            <div class="product-actions">
                                <div class="counter">
                                    <form method="post" style="display:inline-block;">
                                        <input type="hidden" name="action" value="change_count">
                                        <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">
                                        <input type="hidden" name="delta" value="-1">
                                        <button type="submit" aria-label="Уменьшить">−</button>
                                    </form>
                                    <span><?= (int)$product['count'] ?></span>
                                    <form method="post" style="display:inline-block;">
                                        <input type="hidden" name="action" value="change_count">
                                        <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">
                                        <input type="hidden" name="delta" value="1">
                                        <button type="submit" aria-label="Увеличить">+</button>
                                    </form>
                                </div>
                                <form method="post" style="display:inline-block; margin: 0;" onsubmit="return confirm('Вы уверены, что хотите удалить этот товар?');">
                                    <input type="hidden" name="action" value="delete_product">
                                    <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">
                                    <button type="submit" class="btn-delete-product" title="Удалить товар" aria-label="Удалить товар">🗑️</button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
</body>
</html>
