
<?php

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';

$conn = $pdo;

$pageTitle = "My Cart | BiteRush";
$extraCss = "assets/css/cart.css";

// Initialize cart
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Handle cart actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        die('Invalid request. Please refresh the page.');
    }

    $action = $_POST['action'] ?? '';

    // Update quantity
    if ($action === 'update') {

        $productId = filter_var(
            $_POST['product_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        $quantity = filter_var(
            $_POST['quantity'] ?? null,
            FILTER_VALIDATE_INT
        );

        if (
            $productId &&
            isset($_SESSION['cart'][$productId]) &&
            $quantity !== false &&
            $quantity >= 1 &&
            $quantity <= 20
        ) {
            $_SESSION['cart'][$productId] = $quantity;
            $_SESSION['cart_message'] = "Cart updated successfully!";
        }
    }

    // Remove product
    if ($action === 'remove') {

        $productId = filter_var(
            $_POST['product_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        if ($productId && isset($_SESSION['cart'][$productId])) {
            unset($_SESSION['cart'][$productId]);
            $_SESSION['cart_message'] = "Product removed from cart.";
        }
    }

    // Clear cart
    if ($action === 'clear') {
        $_SESSION['cart'] = [];
        $_SESSION['cart_message'] = "Your cart has been cleared.";
    }

    header("Location: cart.php");
    exit;
}


// Fetch cart products
$cartItems = [];
$subtotal = 0;

if (!empty($_SESSION['cart'])) {

    $productIds = array_keys($_SESSION['cart']);

    $placeholders = implode(
        ',',
        array_fill(0, count($productIds), '?')
    );

    $stmt = $conn->prepare(
        "SELECT id, name, price, image
         FROM products
         WHERE id IN ($placeholders)"
    );

    $stmt->execute($productIds);

    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($products as $product) {

        $productId = (int) $product['id'];
        $quantity = (int) $_SESSION['cart'][$productId];

        $product['quantity'] = $quantity;
        $product['total'] = $product['price'] * $quantity;

        $subtotal += $product['total'];

        $cartItems[] = $product;
    }
}

$csrfToken = generateCSRFToken();

$cartMessage = $_SESSION['cart_message'] ?? '';
unset($_SESSION['cart_message']);

require_once __DIR__ . '/includes/header.php';

?>

<main class="cart-page">

    <!-- Cart Header -->
    <section class="cart-hero">
        <span>YOUR ORDER</span>
        <h1>My Shopping Cart</h1>
        <p>Review your delicious choices before checkout.</p>
    </section>

    <section class="cart-container">

        <?php if ($cartMessage): ?>
            <div class="cart-alert">
                <?= e($cartMessage) ?>
            </div>
        <?php endif; ?>


        <?php if (empty($cartItems)): ?>

            <!-- Empty Cart -->
            <div class="empty-cart">

                <i class="bi bi-cart-x"></i>

                <h2>Your Cart Is Empty!</h2>

                <p>
                    Looks like you haven't added anything delicious yet.
                </p>

                <a href="menu.php" class="cart-btn">
                    Explore Menu
                    <i class="bi bi-arrow-right"></i>
                </a>

            </div>

        <?php else: ?>

            <div class="cart-layout">

                <!-- Cart Products -->
                <div class="cart-products">

                    <div class="cart-heading">
                        <h2>Your Items</h2>

                        <form method="POST" action="cart.php">
                            <input type="hidden" name="csrf_token"
                                   value="<?= e($csrfToken) ?>">
                            <input type="hidden" name="action" value="clear">

                            <button type="submit" class="clear-cart">
                                Clear Cart
                            </button>
                        </form>
                    </div>


                    <?php foreach ($cartItems as $item): ?>

                        <div class="cart-item">

                            <div class="cart-item-image">
                                <img
                                    src="<?= e($item['image'] ?: 'assets/images/placeholder.jpg') ?>"
                                    alt="<?= e($item['name']) ?>"
                                >
                            </div>

                            <div class="cart-item-details">

                                <h3><?= e($item['name']) ?></h3>

                                <p class="item-price">
                                    Rs. <?= number_format($item['price'], 2) ?>
                                </p>

                                <div class="cart-item-actions">

                                    <!-- Update Quantity -->
                                    <form method="POST" action="cart.php"
                                          class="quantity-form">

                                        <input type="hidden" name="csrf_token"
                                               value="<?= e($csrfToken) ?>">

                                        <input type="hidden" name="action"
                                               value="update">

                                        <input type="hidden" name="product_id"
                                               value="<?= (int) $item['id'] ?>">

                                        <input
                                            type="number"
                                            name="quantity"
                                            value="<?= (int) $item['quantity'] ?>"
                                            min="1"
                                            max="20"
                                            required
                                        >

                                        <button type="submit">
                                            Update
                                        </button>

                                    </form>

                                    <!-- Remove Product -->
                                    <form method="POST" action="cart.php">

                                        <input type="hidden" name="csrf_token"
                                               value="<?= e($csrfToken) ?>">

                                        <input type="hidden" name="action"
                                               value="remove">

                                        <input type="hidden" name="product_id"
                                               value="<?= (int) $item['id'] ?>">

                                        <button type="submit" class="remove-btn">
                                            <i class="bi bi-trash"></i>
                                            Remove
                                        </button>

                                    </form>

                                </div>

                            </div>

                            <div class="cart-item-total">
                                <strong>
                                    Rs. <?= number_format($item['total'], 2) ?>
                                </strong>
                            </div>

                        </div>

                    <?php endforeach; ?>

                    <a href="menu.php" class="continue-shopping">
                        <i class="bi bi-arrow-left"></i>
                        Continue Shopping
                    </a>

                </div>


                <!-- Order Summary -->
                <aside class="order-summary">

                    <h2>Order Summary</h2>

                    <div class="summary-row">
                        <span>Items</span>
                        <strong><?= count($cartItems) ?></strong>
                    </div>

                    <div class="summary-row">
                        <span>Subtotal</span>
                        <strong>
                            Rs. <?= number_format($subtotal, 2) ?>
                        </strong>
                    </div>

                    <div class="summary-row">
                        <span>Delivery</span>
                        <span>Calculated at checkout</span>
                    </div>

                    <div class="summary-divider"></div>

                    <div class="summary-total">
                        <span>Total</span>

                        <strong>
                            Rs. <?= number_format($subtotal, 2) ?>
                        </strong>
                    </div>

                    <a href="checkout.php" class="checkout-btn">
                        Proceed to Checkout
                        <i class="bi bi-arrow-right"></i>
                    </a>

                    <p class="secure-note">
                        <i class="bi bi-shield-check"></i>
                        Your order information is secure.
                    </p>

                </aside>

            </div>

        <?php endif; ?>

    </section>

</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
