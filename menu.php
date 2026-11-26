
<?php

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';

$conn = $pdo;

$pageTitle = "Our Menu | BiteRush";

// =====================================
// ADD TO CART
// =====================================

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {

    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        die('Invalid request. Please refresh the page and try again.');
    }

    $productId = filter_var(
        $_POST['product_id'] ?? null,
        FILTER_VALIDATE_INT
    );

    $quantity = filter_var(
        $_POST['quantity'] ?? 1,
        FILTER_VALIDATE_INT
    );

    if (!$productId || !$quantity || $quantity < 1 || $quantity > 20) {
        $_SESSION['menu_message'] = [
            'type' => 'error',
            'text' => 'Invalid product or quantity.'
        ];
    } else {

        $stmt = $conn->prepare(
            "SELECT id FROM products WHERE id = ?"
        );

        $stmt->execute([$productId]);

        if ($stmt->fetch()) {

            if (!isset($_SESSION['cart'])) {
                $_SESSION['cart'] = [];
            }

            $currentQuantity = $_SESSION['cart'][$productId] ?? 0;

            if ($currentQuantity + $quantity > 20) {

                $_SESSION['menu_message'] = [
                    'type' => 'error',
                    'text' => 'Maximum quantity per product is 20.'
                ];

            } else {

                $_SESSION['cart'][$productId] = $currentQuantity + $quantity;

                $_SESSION['menu_message'] = [
                    'type' => 'success',
                    'text' => 'Product successfully added to your cart!'
                ];
            }

        } else {

            $_SESSION['menu_message'] = [
                'type' => 'error',
                'text' => 'Product not found.'
            ];
        }
    }

    header("Location: menu.php");
    exit;
}

// =====================================
// GET CATEGORIES
// =====================================

$categoryStmt = $conn->query(
    "SELECT id, category_name FROM categories ORDER BY id ASC"
);

$categories = $categoryStmt->fetchAll(PDO::FETCH_ASSOC);

// =====================================
// SEARCH AND CATEGORY FILTER
// =====================================

$selectedCategory = filter_var(
    $_GET['category'] ?? '',
    FILTER_VALIDATE_INT
);

$search = trim($_GET['search'] ?? '');

$sql = "
    SELECT
        p.id,
        p.name,
        p.description,
        p.price,
        p.image,
        p.is_popular,
        p.category_id,
        c.category_name
    FROM products p
    INNER JOIN categories c
        ON p.category_id = c.id
    WHERE 1 = 1
";

$params = [];

if ($selectedCategory) {
    $sql .= " AND p.category_id = ?";
    $params[] = $selectedCategory;
}

if ($search !== '') {
    $sql .= " AND (p.name LIKE ? OR p.description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$sql .= " ORDER BY p.is_popular DESC, p.id DESC";

$productStmt = $conn->prepare($sql);
$productStmt->execute($params);

$products = $productStmt->fetchAll(PDO::FETCH_ASSOC);

// =====================================
// PAGE DATA
// =====================================

$cartMessage = $_SESSION['menu_message'] ?? null;
unset($_SESSION['menu_message']);

$csrfToken = generateCSRFToken();
$extraCss = 'assets/css/menu.css';
require_once __DIR__ . '/includes/header.php';

?>

<!-- =====================================
     MENU HERO
====================================== -->

<section class="menu-hero">

    <div class="menu-hero-overlay"></div>

    <div class="menu-hero-content">

        <span class="menu-eyebrow">
            <span></span> GOOD FOOD, GOOD MOOD
        </span>

        <h1>
            Explore Our <span>Menu.</span>
        </h1>

        <p>
            From juicy burgers to crispy fries,
            discover your next favourite bite.
        </p>

        <a href="#food-menu" class="menu-hero-btn">
            Explore Menu
            <i class="bi bi-arrow-down"></i>
        </a>

    </div>

    <div class="menu-hero-decoration">
        <span>FRESH</span>
        <span>•</span>
        <span>DELICIOUS</span>
        <span>•</span>
        <span>MADE WITH LOVE</span>
    </div>

</section>


<!-- =====================================
     MENU MAIN SECTION
====================================== -->

<section class="food-menu-section" id="food-menu">

    <div class="menu-container">

        <div class="menu-heading">

            <div>
                <span class="menu-section-label">
                    OUR COLLECTION
                </span>

                <h2>
                    Find Your <span>Cravings</span>
                </h2>

                <p>
                    Delicious food, freshly prepared just for you.
                </p>
            </div>

            <div class="menu-total-products">
                <strong><?= count($products) ?></strong>
                <span>Products Found</span>
            </div>

        </div>


        <!-- FLASH MESSAGE -->

        <?php if ($cartMessage): ?>

            <div class="menu-alert <?= e($cartMessage['type']) ?>">
                <?= e($cartMessage['text']) ?>
                <button type="button" class="alert-close"
                    aria-label="Close">&times;</button>
            </div>

        <?php endif; ?>


        <!-- SEARCH -->

        <div class="menu-search-wrapper">

            <form action="menu.php" method="GET" class="menu-search-form">

                <?php if ($selectedCategory): ?>
                    <input type="hidden" name="category"
                        value="<?= (int)$selectedCategory ?>">
                <?php endif; ?>

                <i class="bi bi-search"></i>

                <input
                    type="search"
                    name="search"
                    id="menuSearch"
                    placeholder="Search burgers, pizzas, fries..."
                    value="<?= e($search) ?>"
                >

                <?php if ($search !== ''): ?>
                    <a href="menu.php" class="clear-search">
                        Clear
                    </a>
                <?php endif; ?>

                <button type="submit">
                    Search
                </button>

            </form>

        </div>


        <!-- CATEGORY FILTERS -->

        <div class="menu-category-wrapper">

            <a href="menu.php"
                class="category-chip <?= !$selectedCategory ? 'active' : '' ?>">
                <i class="bi bi-grid-fill"></i>
                All Items
            </a>

            <?php
            $categoryIcons = [
                'Burgers' => 'bi-egg-fried',
                'Pizzas' => 'bi-pie-chart',
                'Fries' => 'bi-basket',
                'Chicken' => 'bi-fire',
                'Drinks' => 'bi-cup-straw',
                'Combos' => 'bi-box-seam'
            ];
            ?>

            <?php foreach ($categories as $category): ?>

                <a
                    href="menu.php?category=<?= (int)$category['id'] ?>"
                    class="category-chip <?= (int)$selectedCategory === (int)$category['id'] ? 'active' : '' ?>"
                >

                    <i class="bi <?= $categoryIcons[$category['category_name']] ?? 'bi-egg-fried' ?>"></i>

                    <?= e($category['category_name']) ?>

                </a>

            <?php endforeach; ?>

        </div>


        <!-- PRODUCT GRID -->

        <div class="menu-products-header">

            <h3>
                <?= $selectedCategory
                    ? e($categories[array_search(
                        $selectedCategory,
                        array_column($categories, 'id')
                    )]['category_name'] ?? 'Our Menu')
                    : 'All Delicious Items' ?>
            </h3>

            <span><?= count($products) ?> items available</span>

        </div>


        <div class="food-products-grid" id="foodProductsGrid">

            <?php if (!empty($products)): ?>

                <?php foreach ($products as $product): ?>

                    <article
                        class="food-product-card"
                        data-name="<?= e(strtolower($product['name'])) ?>"
                        data-category="<?= (int)$product['category_id'] ?>"
                    >

                        <div class="food-product-image">

                            <img
                                src="<?= e($product['image']) ?>"
                                alt="<?= e($product['name']) ?>"
                                loading="lazy"
                            >

                            <?php if ($product['is_popular']): ?>
                                <span class="popular-badge">
                                    <i class="bi bi-fire"></i>
                                    Popular
                                </span>
                            <?php endif; ?>

                            <a
                                href="product.php?id=<?= (int)$product['id'] ?>"
                                class="quick-view-btn"
                                aria-label="View <?= e($product['name']) ?>"
                            >
                                <i class="bi bi-eye"></i>
                            </a>

                        </div>


                        <div class="food-product-info">

                            <span class="food-product-category">
                                <?= e($product['category_name']) ?>
                            </span>

                            <h4>
                                <?= e($product['name']) ?>
                            </h4>

                            <p class="food-product-description">
                                <?= e($product['description']) ?>
                            </p>


                            <div class="food-product-bottom">

                                <div class="food-price">
                                    <span>Rs.</span>
                                    <?= number_format((float)$product['price'], 0) ?>
                                </div>

                                <form method="POST" action="menu.php"
                                    class="add-cart-form">

                                    <input type="hidden"
                                        name="csrf_token"
                                        value="<?= e($csrfToken) ?>">

                                    <input type="hidden"
                                        name="product_id"
                                        value="<?= (int)$product['id'] ?>">

                                    <input type="hidden"
                                        name="quantity"
                                        value="1">

                                    <button type="submit" name="add_to_cart"
                                        class="add-cart-btn">

                                        <i class="bi bi-plus-lg"></i>
                                        Add

                                    </button>

                                </form>

                            </div>

                        </div>

                    </article>

                <?php endforeach; ?>

            <?php else: ?>

                <div class="menu-empty-state">

                    <div class="empty-icon">
                        <i class="bi bi-emoji-frown"></i>
                    </div>

                    <h3>No Food Found!</h3>

                    <p>
                        Sorry, we couldn't find any products matching your search.
                    </p>

                    <a href="menu.php" class="empty-reset-btn">
                        View All Products
                    </a>

                </div>

            <?php endif; ?>

        </div>

    </div>

</section>


<!-- =====================================
     MENU BOTTOM BANNER
====================================== -->

<section class="menu-bottom-banner">

    <div class="menu-banner-content">

        <span>HUNGRY ALREADY?</span>

        <h2>
            Your Next Favourite<br>
            Bite Is Waiting!
        </h2>

        <p>
            Fresh ingredients. Amazing flavours. Every single time.
        </p>

        <a href="cart.php">
            View Your Cart
            <i class="bi bi-arrow-right"></i>
        </a>

    </div>

</section>


<script src="assets/js/menu.js"></script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
