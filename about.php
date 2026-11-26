
<?php

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';

$conn = $pdo;

$pageTitle = "About Us | BiteRush";
$extraCss = "assets/css/about.css";

require_once __DIR__ . '/includes/header.php';

?>

<main class="about-page">

    <!-- Hero Section -->
    <section class="about-hero">
        <div class="about-hero-content">
            <span class="about-tag">OUR STORY</span>

            <h1>
                Good Food.
                <span>Good Mood.</span>
            </h1>

            <p>
                At BiteRush, we believe great food brings people together.
                Every bite is made to satisfy your cravings and make
                your day a little more delicious.
            </p>

            <a href="menu.php" class="about-btn">
                Explore Our Menu <i class="bi bi-arrow-right"></i>
            </a>
        </div>

        <div class="about-hero-image">
            <img
                src="https://images.unsplash.com/photo-1568901346375-23c9450c58cd?w=900"
                alt="Delicious BiteRush burger"
            >
            <div class="image-badge">
                <strong>100%</strong>
                <span>Fresh & Delicious</span>
            </div>
        </div>
    </section>


    <!-- Our Story -->
    <section class="our-story section-padding">

        <div class="story-image">
            <img
                src="https://images.unsplash.com/photo-1550547660-d9450f859349?w=900"
                alt="Freshly prepared burger"
            >
        </div>

        <div class="story-content">
            <span class="about-tag">WHO WE ARE</span>

            <h2>More Than Just <span>Fast Food</span></h2>

            <p>
                BiteRush was created for people who love great taste,
                quality ingredients and unforgettable food experiences.
            </p>

            <p>
                From juicy burgers to crispy fries and delicious pizzas,
                we bring your favorite comfort foods together in one place.
                Our goal is simple: serve delicious food that makes every
                moment special.
            </p>

           
        </div>

    </section>


    <!-- Mission & Vision -->
    <section class="mission-section">

        <div class="mission-heading">
            <span class="about-tag">WHAT DRIVES US</span>
            <h2>Our Mission & Vision</h2>
            <p>Everything we do starts with a love for good food.</p>
        </div>

        <div class="mission-grid">

            <div class="mission-card">
                <div class="mission-icon">
                    <i class="bi bi-bullseye"></i>
                </div>

                <h3>Our Mission</h3>

                <p>
                    To serve fresh, flavorful and affordable food while
                    creating a satisfying experience for every customer.
                </p>
            </div>

            <div class="mission-card">
                <div class="mission-icon">
                    <i class="bi bi-eye"></i>
                </div>

                <h3>Our Vision</h3>

                <p>
                    To become a favorite food destination where great
                    taste, quality and customer happiness come together.
                </p>
            </div>

            <div class="mission-card">
                <div class="mission-icon">
                    <i class="bi bi-heart"></i>
                </div>

                <h3>Our Values</h3>

                <p>
                    Quality, freshness, customer satisfaction and a passion
                    for making every meal memorable.
                </p>
            </div>

        </div>

    </section>


    <!-- Why Choose Us -->
    <section class="why-section section-padding">

        <div class="why-heading">
            <span class="about-tag">WHY BITRUSH?</span>
            <h2>Made With Love, <span>Served With Passion.</span></h2>
        </div>

        <div class="why-grid">

            <div class="why-item">
                <i class="bi bi-egg-fried"></i>
                <h3>Fresh Ingredients</h3>
                <p>We focus on fresh ingredients and delicious flavors.</p>
            </div>

            <div class="why-item">
                <i class="bi bi-fire"></i>
                <h3>Great Taste</h3>
                <p>Every meal is prepared to satisfy your cravings.</p>
            </div>

            <div class="why-item">
                <i class="bi bi-wallet2"></i>
                <h3>Affordable Prices</h3>
                <p>Enjoy your favorite food without overspending.</p>
            </div>

            <div class="why-item">
                <i class="bi bi-emoji-smile"></i>
                <h3>Happy Customers</h3>
                <p>Your satisfaction is what matters most to us.</p>
            </div>

        </div>

    </section>


    <!-- CTA Section -->
    <section class="about-cta">

        <span>HUNGRY ALREADY?</span>

        <h2>Your Next Favorite Meal Is Waiting!</h2>

        <p>Explore our menu and find something delicious today.</p>

        <a href="menu.php" class="about-btn">
            Order Your Favorites <i class="bi bi-arrow-right"></i>
        </a>

    </section>

</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
