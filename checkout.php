
<?php

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';

$conn = $pdo;

$pageTitle = "Checkout | BiteRush";
$extraCss = "assets/css/checkout.css";

// Check login
$userId = $_SESSION['user_id'] ?? ($_SESSION['user']['id'] ?? null);

if (!$userId) {
    header("Location: login.php?redirect=checkout.php");
    exit;
}

// Initialize cart
if (empty($_SESSION['cart'])) {
    header("Location: menu.php");
    exit;
}

// Get logged-in user
$userStmt = $conn->prepare(
    "SELECT id, name, email, phone FROM users WHERE id = ?"
);
$userStmt->execute([$userId]);
$user = $userStmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    session_unset();
    header("Location: login.php");
    exit;
}

// Fetch current product prices from database
$productIds = array_keys($_SESSION['cart']);

$placeholders = implode(',', array_fill(0, count($productIds), '?'));

$productStmt = $conn->prepare(
    "SELECT id, name, price, image
     FROM products
     WHERE id IN ($placeholders)"
);
$productStmt->execute($productIds);

$products = $productStmt->fetchAll(PDO::FETCH_ASSOC);

$cartItems = [];
$subtotal = 0;

// Remove products that no longer exist
$validProductIds = [];

foreach ($products as $product) {
    $productId = (int) $product['id'];
    $quantity = (int) ($_SESSION['cart'][$productId] ?? 0);

    if ($quantity < 1 || $quantity > 20) {
        unset($_SESSION['cart'][$productId]);
        continue;
    }

    $product['quantity'] = $quantity;
    $product['item_total'] = (float) $product['price'] * $quantity;

    $subtotal += $product['item_total'];
    $cartItems[] = $product;
    $validProductIds[] = $productId;
}

// Remove invalid/stale cart entries
foreach ($_SESSION['cart'] as $cartId => $cartQuantity) {
    if (!in_array((int) $cartId, $validProductIds, true)) {
        unset($_SESSION['cart'][$cartId]);
    }
}

if (empty($cartItems)) {
    header("Location: cart.php");
    exit;
}

// Delivery fee
$deliveryFee = 0;
$totalAmount = $subtotal;

$errors = [];
$fullName = $user['name'] ?? '';
$email = $user['email'] ?? '';
$phone = $user['phone'] ?? '';
$address = '';
$city = '';
$instructions = '';

$csrfToken = generateCSRFToken();

// Place order
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        die('Invalid request. Please refresh the page.');
    }

    $fullName = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $instructions = trim($_POST['instructions'] ?? '');

    // Validate form
    if ($fullName === '') {
        $errors[] = "Please enter your full name.";
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email address.";
    }

    if ($phone === '') {
        $errors[] = "Please enter your phone number.";
    }

    if ($address === '') {
        $errors[] = "Please enter your delivery address.";
    }

    if ($city === '') {
        $errors[] = "Please enter your city.";
    }

    if (strlen($fullName) > 150 || strlen($email) > 150 ||
        strlen($phone) > 30 || strlen($city) > 100) {
        $errors[] = "One or more fields are too long.";
    }

    if (strlen($address) > 1000 || strlen($instructions) > 1000) {
        $errors[] = "Address or instructions are too long.";
    }

    if (empty($errors)) {

        try {

            $conn->beginTransaction();

            // Re-fetch products and prices before saving the order
            $freshStmt = $conn->prepare(
                "SELECT id, name, price
                 FROM products
                 WHERE id IN ($placeholders)
                 FOR UPDATE"
            );

            $freshStmt->execute($productIds);
            $freshProducts = $freshStmt->fetchAll(PDO::FETCH_ASSOC);

            if (count($freshProducts) !== count($cartItems)) {
                throw new Exception(
                    "Some products are no longer available. Please review your cart."
                );
            }

            $freshSubtotal = 0;
            $orderProducts = [];

            foreach ($freshProducts as $product) {

                $productId = (int) $product['id'];
                $quantity = (int) ($_SESSION['cart'][$productId] ?? 0);

                if ($quantity < 1 || $quantity > 20) {
                    throw new Exception("Invalid product quantity.");
                }

                $itemSubtotal = (float) $product['price'] * $quantity;
                $freshSubtotal += $itemSubtotal;

                $orderProducts[] = [
                    'id' => $productId,
                    'name' => $product['name'],
                    'price' => $product['price'],
                    'quantity' => $quantity,
                    'subtotal' => $itemSubtotal
                ];
            }

            $freshDeliveryFee = 0;
            $freshTotal = $freshSubtotal + $freshDeliveryFee;

            // Generate order number
            $orderNumber = 'BR' . date('Ymd') . strtoupper(bin2hex(random_bytes(3)));

            // Save order
            $orderStmt = $conn->prepare(
                "INSERT INTO orders
                (
                    order_number,
                    user_id,
                    full_name,
                    email,
                    phone,
                    address,
                    city,
                    instructions,
                    subtotal,
                    delivery_fee,
                    total_amount,
                    payment_method,
                    order_status
                )
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );

            $orderStmt->execute([
                $orderNumber,
                $userId,
                $fullName,
                $email,
                $phone,
                $address,
                $city,
                $instructions,
                $freshSubtotal,
                $freshDeliveryFee,
                $freshTotal,
                'Cash on Delivery',
                'Pending'
            ]);

            $orderId = $conn->lastInsertId();

            // Save order items
            $itemStmt = $conn->prepare(
                "INSERT INTO order_items
                (
                    order_id,
                    product_id,
                    product_name,
                    product_price,
                    quantity,
                    subtotal
                )
                VALUES (?, ?, ?, ?, ?, ?)"
            );

            foreach ($orderProducts as $item) {

                $itemStmt->execute([
                    $orderId,
                    $item['id'],
                    $item['name'],
                    $item['price'],
                    $item['quantity'],
                    $item['subtotal']
                ]);
            }

            // Complete order
            $conn->commit();

            // Empty cart after successful order
            $_SESSION['cart'] = [];
            $_SESSION['last_order_number'] = $orderNumber;

            header(
                "Location: order-success.php?order_number=" .
                urlencode($orderNumber)
            );
            exit;

        } catch (Throwable $e) {

            if ($conn->inTransaction()) {
                $conn->rollBack();
            }

            $errors[] = $e instanceof PDOException
                ? "Unable to place your order right now. Please try again."
                : $e->getMessage();
        }
    }
}

require_once __DIR__ . '/includes/header.php';

?>

<main class="checkout-page">

    <!-- Hero -->
    <section class="checkout-hero">
        <span>ALMOST THERE!</span>
        <h1>Complete Your Order</h1>
        <p>Just a few details and your delicious food is on its way.</p>
    </section>

    <section class="checkout-container">

        <?php if (!empty($errors)): ?>
            <div class="checkout-errors">
                <strong>Please check the following:</strong>

                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?= e($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="POST" action="checkout.php" class="checkout-layout">

            <input type="hidden" name="csrf_token"
                   value="<?= e($csrfToken) ?>">

            <!-- Customer Details -->
            <div class="checkout-details">

                <div class="checkout-card">

                    <h2>
                        <i class="bi bi-person-circle"></i>
                        Contact Information
                    </h2>

                    <div class="checkout-form-group">
                        <label for="full_name">Full Name *</label>
                        <input
                            type="text"
                            id="full_name"
                            name="full_name"
                            value="<?= e($fullName) ?>"
                            maxlength="150"
                            required
                        >
                    </div>

                    <div class="checkout-form-row">

                        <div class="checkout-form-group">
                            <label for="email">Email Address *</label>
                            <input
                                type="email"
                                id="email"
                                name="email"
                                value="<?= e($email) ?>"
                                maxlength="150"
                                required
                            >
                        </div>

                        <div class="checkout-form-group">
                            <label for="phone">Phone Number *</label>
                            <input
                                type="tel"
                                id="phone"
                                name="phone"
                                value="<?= e($phone) ?>"
                                maxlength="30"
                                required
                            >
                        </div>

                    </div>

                </div>


                <!-- Delivery Address -->
                <div class="checkout-card">

                    <h2>
                        <i class="bi bi-geo-alt"></i>
                        Delivery Address
                    </h2>

                    <div class="checkout-form-group">
                        <label for="address">Complete Address *</label>
                        <textarea
                            id="address"
                            name="address"
                            rows="3"
                            maxlength="1000"
                            placeholder="House number, street, area..."
                            required
                        ><?= e($address) ?></textarea>
                    </div>

                    <div class="checkout-form-group">
                        <label for="city">City *</label>
                        <input
                            type="text"
                            id="city"
                            name="city"
                            value="<?= e($city) ?>"
                            maxlength="100"
                            placeholder="e.g. Karachi"
                            required
                        >
                    </div>

                    <div class="checkout-form-group">
                        <label for="instructions">
                            Order Instructions (Optional)
                        </label>

                        <textarea
                            id="instructions"
                            name="instructions"
                            rows="3"
                            maxlength="1000"
                            placeholder="Any special delivery instructions?"
                        ><?= e($instructions) ?></textarea>
                    </div>

                </div>


                <!-- Payment -->
                <div class="checkout-card">

                    <h2>
                        <i class="bi bi-wallet2"></i>
                        Payment Method
                    </h2>

                    <label class="payment-option">
                        <input
                            type="radio"
                            name="payment_method"
                            value="Cash on Delivery"
                            checked
                            disabled
                        >

                        <span class="payment-icon">
                            <i class="bi bi-cash-stack"></i>
                        </span>

                        <span>
                            <strong>Cash on Delivery</strong>
                            <small>Pay when your order arrives.</small>
                        </span>

                        <i class="bi bi-check-circle-fill payment-check"></i>
                    </label>

                    <input type="hidden" name="payment_method"
                           value="Cash on Delivery">

                </div>

            </div>


            <!-- Order Summary -->
            <aside class="checkout-summary">

                <h2>Order Summary</h2>

                <?php foreach ($cartItems as $item): ?>

                    <div class="checkout-product">

                        <div class="checkout-product-image">
                            <img
                                src="<?= e($item['image'] ?: 'assets/images/placeholder.jpg') ?>"
                                alt="<?= e($item['name']) ?>"
                            >

                            <span><?= (int) $item['quantity'] ?></span>
                        </div>

                        <div class="checkout-product-info">
                            <strong><?= e($item['name']) ?></strong>
                            <small>
                                Rs. <?= number_format($item['price'], 2) ?>
                                × <?= (int) $item['quantity'] ?>
                            </small>
                        </div>

                        <strong class="checkout-product-total">
                            Rs. <?= number_format($item['item_total'], 2) ?>
                        </strong>

                    </div>

                <?php endforeach; ?>

                <div class="checkout-summary-line">
                    <span>Subtotal</span>
                    <strong>Rs. <?= number_format($subtotal, 2) ?></strong>
                </div>

                <div class="checkout-summary-line">
                    <span>Delivery Fee</span>
                    <strong>
                        <?= $deliveryFee == 0
                            ? 'Free'
                            : 'Rs. ' . number_format($deliveryFee, 2) ?>
                    </strong>
                </div>

                <div class="checkout-summary-total">
                    <span>Total Amount</span>
                    <strong>Rs. <?= number_format($totalAmount, 2) ?></strong>
                </div>

                <button type="submit" class="place-order-btn">
                    Place Order
                    <i class="bi bi-arrow-right"></i>
                </button>

                <p class="checkout-secure">
                    <i class="bi bi-shield-check"></i>
                    Secure checkout with Cash on Delivery
                </p>

                <a href="cart.php" class="back-to-cart">
                    <i class="bi bi-arrow-left"></i>
                    Back to Cart
                </a>

            </aside>

        </form>

    </section>

</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
