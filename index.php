
<?php

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';

$pageTitle = "BiteRush - Fresh Bites. Big Cravings.";

// Handle homepage forms
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        die('Invalid request. Please refresh the page and try again.');
    }

    // ADD TO CART
    if (($_POST['action'] ?? '') === 'add_to_cart') {

        $productId = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);

        if (!$productId || $productId < 1) {
            redirect('/biterush/index.php?error=invalid');
        }

        $stmt = $pdo->prepare(
            "SELECT id FROM products WHERE id = ?"
        );
        $stmt->execute([$productId]);

        if (!$stmt->fetch()) {
            redirect('/biterush/index.php?error=invalid');
        }

        if (!isset($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }

        $_SESSION['cart'][$productId] =
            ($_SESSION['cart'][$productId] ?? 0) + 1;

        redirect('/biterush/index.php?added=1');
    }

    // NEWSLETTER SUBSCRIPTION
    if (($_POST['action'] ?? '') === 'subscribe') {

        $email = filter_var(
            trim($_POST['email'] ?? ''),
            FILTER_VALIDATE_EMAIL
        );

        if (!$email) {
            redirect('/biterush/index.php?newsletter=invalid');
        }

        try {
            $stmt = $pdo->prepare(
                "INSERT INTO newsletter_subscribers (email)
                 VALUES (?)"
            );

            $stmt->execute([$email]);

            redirect('/biterush/index.php?newsletter=success');

        } catch (PDOException $e) {

            if ($e->getCode() === '23000') {
                redirect('/biterush/index.php?newsletter=exists');
            }

            throw $e;
        }
    }
}

// Fetch popular products
$stmt = $pdo->prepare(
    "SELECT id, name, description, price, image
     FROM products
     WHERE is_popular = 1
     ORDER BY id DESC
     LIMIT 6"
);

$stmt->execute();
$popularProducts = $stmt->fetchAll();

// Load common header
require_once __DIR__ . '/includes/header.php';

?>

<!-- HERO SECTION -->

<section class="hero-section">

    <div class="hero-content">

        <span class="hero-tag">🔥 FRESH • HOT • DELICIOUS</span>

        <h1>
            Bite Into <span>Happiness.</span>
        </h1>

        <p>
            Freshly prepared burgers, delicious sides and
            unforgettable flavours. Your cravings deserve the best!
        </p>

        <div class="hero-buttons">
            <a href="/biterush/menu.php" class="btn-primary">
                Order Now →
            </a>

            <a href="/biterush/menu.php" class="btn-outline">
                Explore Menu
            </a>
        </div>

        <div class="hero-info">
            <div>
                <strong>100%</strong>
                <span>Fresh Food</span>
            </div>

            <div>
                <strong>30 Min</strong>
                <span>Fast Service</span>
            </div>

            <div>
                <strong>5 Star</strong>
                <span>Great Taste</span>
            </div>
        </div>

    </div>

    <div class="hero-image">
        <img
            src="https://images.unsplash.com/photo-1568901346375-23c9450c58cd?w=1000"
            alt="Delicious BiteRush beef burger"
        >

        <div class="hero-image-label">
            <span>Customer Favourite</span>
            <strong>Classic Beef Burger</strong>
        </div>
    </div>

</section>


<!-- SPECIAL OFFERS -->

<section class="offers-section">

    <div class="section-heading">
        <span class="section-tag">DEALS YOU'LL LOVE</span>
        <h2>Special <span>Offers</span></h2>
        <p>More flavour, more happiness, more savings!</p>
    </div>

    <div class="offers-grid">

        <div class="offer-card offer-orange">
            <div>
                <span class="offer-label">LIMITED TIME OFFER</span>
                <h3>Big Burger<br>Big Savings!</h3>
                <p>Enjoy delicious burgers with your favourite sides.</p>
                <a href="/biterush/menu.php">Order Now →</a>
            </div>
            <span class="offer-icon">🍔</span>
        </div>

        <div class="offer-card offer-dark">
            <div>
                <span class="offer-label">PERFECT FOR SHARING</span>
                <h3>Make It A<br>Combo!</h3>
                <p>Get your favourite meal with fries and a drink.</p>
                <a href="/biterush/menu.php">Explore Combos →</a>
            </div>
            <span class="offer-icon">🍟</span>
        </div>

    </div>

</section>


<!-- POPULAR PRODUCTS -->

<section class="popular-section">

    <div class="section-heading">
        <span class="section-tag">OUR BEST SELLERS</span>
        <h2>Popular <span>Items</span></h2>
        <p>Discover the delicious food everyone is talking about.</p>
    </div>

    <?php if (isset($_GET['added'])): ?>
        <div class="success-message">
            Product successfully added to your cart!
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['error'])): ?>
        <div class="error-message">
            Invalid product. Please try again.
        </div>
    <?php endif; ?>

    <div class="products-grid">

        <?php if (!empty($popularProducts)): ?>

            <?php foreach ($popularProducts as $product): ?>

                <div class="product-card">

                    <div class="product-image">
                        <img
                            src="<?= e($product['image']) ?>"
                            alt="<?= e($product['name']) ?>"
                            loading="lazy"
                        >

                        <span class="popular-badge">
                            Popular
                        </span>
                    </div>

                    <div class="product-info">

                        <h3><?= e($product['name']) ?></h3>

                        <p>
                            <?= e($product['description']) ?>
                        </p>

                        <div class="product-bottom">

                            <strong>
                                <?= formatPrice($product['price']) ?>
                            </strong>

                            <form method="POST" action="/biterush/index.php">

                                <input type="hidden" name="csrf_token"
                                    value="<?= e(generateCSRFToken()) ?>">

                                <input type="hidden" name="action"
                                    value="add_to_cart">

                                <input type="hidden" name="product_id"
                                    value="<?= (int) $product['id'] ?>">

                                <button type="submit" class="add-cart-btn">
                                    + Add
                                </button>

                            </form>

                        </div>

                       

                    </div>

                </div>

            <?php endforeach; ?>

        <?php else: ?>

            <p class="empty-products">
                No popular products available right now.
            </p>

        <?php endif; ?>

    </div>

    <div class="center-button">
        <a href="/biterush/menu.php" class="btn-primary">
            View Full Menu →
        </a>
    </div>

</section>


<!-- WHY CHOOSE US -->

<section class="why-section">

    <div class="section-heading">
        <span class="section-tag">WHY BITRERUSH?</span>
        <h2>Good Food. <span>Good Mood.</span></h2>
        <p>We make every bite worth remembering.</p>
    </div>

    <div class="features-grid">

        <div class="feature-card">
            <div class="feature-icon">🥬</div>
            <h3>Fresh Ingredients</h3>
            <p>Fresh ingredients make every meal more delicious.</p>
        </div>

        <div class="feature-card">
            <div class="feature-icon">⚡</div>
            <h3>Fast Preparation</h3>
            <p>Your favourite food prepared fresh without the long wait.</p>
        </div>

        <div class="feature-card">
            <div class="feature-icon">😋</div>
            <h3>Delicious Taste</h3>
            <p>Enjoy amazing flavours in every single bite.</p>
        </div>

        <div class="feature-card">
            <div class="feature-icon">⭐</div>
            <h3>Quality Food</h3>
            <p>We care about quality, freshness and customer happiness.</p>
        </div>

    </div>

</section>


<!-- TESTIMONIALS -->

<section class="testimonials-section">

    <div class="section-heading">
        <span class="section-tag">CUSTOMER LOVE</span>
        <h2>What People <span>Say</span></h2>
        <p>A little love makes every bite better.</p>
    </div>

    <div class="reviews-grid">

        <div class="review-card">
            <div class="stars">★★★★★</div>
            <p>"Amazing burgers and really delicious fries. Loved the experience!"</p>
            <h3>Ahmed Khan</h3>
            <span>Food Lover</span>
        </div>

        <div class="review-card">
            <div class="stars">★★★★★</div>
            <p>"The food was fresh, tasty and exactly what I was craving."</p>
            <h3>Sarah Ali</h3>
            <span>Happy Customer</span>
        </div>

        <div class="review-card">
            <div class="stars">★★★★★</div>
            <p>"Loved the combo deals. Great food and excellent value."</p>
            <h3>Hamza Malik</h3>
            <span>Regular Customer</span>
        </div>

    </div>

</section>


<!-- NEWSLETTER -->

<section class="newsletter-section">

    <div class="newsletter-content">

        <span class="section-tag">STAY IN THE LOOP</span>

        <h2>Get Delicious <span>Updates!</span></h2>

        <p>
            Subscribe to receive our latest offers, deals and food updates.
        </p>

        <?php if (($_GET['newsletter'] ?? '') === 'success'): ?>
            <p class="success-message">Successfully subscribed!</p>
        <?php elseif (($_GET['newsletter'] ?? '') === 'exists'): ?>
            <p class="error-message">This email is already subscribed.</p>
        <?php elseif (($_GET['newsletter'] ?? '') === 'invalid'): ?>
            <p class="error-message">Please enter a valid email address.</p>
        <?php endif; ?>

        <form method="POST" action="/biterush/index.php"
              class="newsletter-form">

            <input type="hidden" name="csrf_token"
                value="<?= e(generateCSRFToken()) ?>">

            <input type="hidden" name="action" value="subscribe">

            <input
                type="email"
                name="email"
                placeholder="Enter your email address"
                required
            >

            <button type="submit">Subscribe →</button>

        </form>

    </div>

</section>


<?php require_once __DIR__ . '/includes/footer.php'; ?>
