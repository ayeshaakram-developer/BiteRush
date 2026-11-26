
<?php

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';

$conn = $pdo;

$pageTitle = "Order Confirmed | BiteRush";
$extraCss = "assets/css/order-success.css";

$userId = $_SESSION['user_id'] ?? ($_SESSION['user']['id'] ?? null);
$orderNumber = $_GET['order_number'] ?? '';

if (!$userId || !$orderNumber ||
    $orderNumber !== ($_SESSION['last_order_number'] ?? '')) {
    header("Location: index.php");
    exit;
}

// Fetch order belonging to logged-in user
$orderStmt = $conn->prepare(
    "SELECT * FROM orders
     WHERE order_number = ? AND user_id = ?
     LIMIT 1"
);

$orderStmt->execute([$orderNumber, $userId]);
$order = $orderStmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    header("Location: index.php");
    exit;
}

// Fetch order items
$itemStmt = $conn->prepare(
    "SELECT product_name, product_price, quantity, subtotal
     FROM order_items
     WHERE order_id = ?"
);

$itemStmt->execute([$order['id']]);
$orderItems = $itemStmt->fetchAll(PDO::FETCH_ASSOC);

require_once __DIR__ . '/includes/header.php';

?>

<main class="success-page">

    <section class="success-card">

        <div class="success-icon">
            <i class="bi bi-check-lg"></i>
        </div>

        <span class="success-label">ORDER CONFIRMED</span>

        <h1>Thank You for Your Order!</h1>

        <p class="success-message">
            Your delicious food is being prepared.
            We'll deliver it to your doorstep soon.
        </p>

        <div class="order-number-box">
            <span>YOUR ORDER NUMBER</span>
            <strong><?= e($order['order_number']) ?></strong>
        </div>

        <div class="success-details">

            <div>
                <span>Order Status</span>
                <strong><?= e($order['order_status']) ?></strong>
            </div>

            <div>
                <span>Payment Method</span>
                <strong><?= e($order['payment_method']) ?></strong>
            </div>

            <div>
                <span>Customer</span>
                <strong><?= e($order['full_name']) ?></strong>
            </div>

            <div>
                <span>Delivery City</span>
                <strong><?= e($order['city']) ?></strong>
            </div>

        </div>

        <div class="success-items">

            <h2>Order Summary</h2>

            <?php foreach ($orderItems as $item): ?>

                <div class="success-item">
                    <div>
                        <strong><?= e($item['product_name']) ?></strong>
                        <small>
                            <?= (int) $item['quantity'] ?> ×
                            Rs. <?= number_format((float) $item['product_price'], 2) ?>
                        </small>
                    </div>

                    <strong>
                        Rs. <?= number_format((float) $item['subtotal'], 2) ?>
                    </strong>
                </div>

            <?php endforeach; ?>

            <div class="success-total">
                <span>Total Paid on Delivery</span>
                <strong>
                    Rs. <?= number_format((float) $order['total_amount'], 2) ?>
                </strong>
            </div>

        </div>

        <a href="index.php" class="success-button">
            Continue Shopping
            <i class="bi bi-arrow-right"></i>
        </a>

        <p class="success-footer">
            Thank you for choosing BiteRush!
        </p>

    </section>

</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
