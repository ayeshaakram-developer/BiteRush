
<?php

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';

$conn = $pdo;

$pageTitle = "Login | BiteRush";
$errors = [];
$email = '';

$redirect = $_GET['redirect'] ?? $_POST['redirect'] ?? 'index.php';

// Allow only known local pages
$allowedPages = ['index.php', 'checkout.php', 'cart.php', 'menu.php'];

if (!in_array($redirect, $allowedPages, true)) {
    $redirect = 'index.php';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $errors[] = "Invalid request. Please refresh the page.";
    } else {

        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = "Please enter a valid email address.";
        }

        if ($password === '') {
            $errors[] = "Please enter your password.";
        }

        if (empty($errors)) {

            $stmt = $conn->prepare(
                "SELECT id, name, email, password
                 FROM users
                 WHERE email = ?
                 LIMIT 1"
            );

            $stmt->execute([$email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user && password_verify($password, $user['password'])) {

                session_regenerate_id(true);

                $_SESSION['user_id'] = $user['id'];

                $_SESSION['user'] = [
                    'id' => $user['id'],
                    'name' => $user['name'],
                    'email' => $user['email']
                ];

                header("Location: " . $redirect);
                exit;

            } else {
                $errors[] = "Incorrect email or password.";
            }
        }
    }
}

$csrfToken = generateCSRFToken();

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= htmlspecialchars($pageTitle) ?></title>

    <link rel="stylesheet" href="assets/css/login.css">

    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</head>

<body>

<div class="auth-container">

    <a href="index.php" class="back-home">
        <i class="bi bi-arrow-left"></i> Back to Home
    </a>

    <div class="auth-card">

        <a href="index.php" class="logo">
            Bite<span>Rush.</span>
        </a>

        <div class="auth-icon">
            <i class="bi bi-person-circle"></i>
        </div>

        <h1>Welcome Back!</h1>

        <p class="subtitle">
            Login to continue your delicious journey.
        </p>

        <?php if (!empty($errors)): ?>
            <div class="error-box">
                <?php foreach ($errors as $error): ?>
                    <p><?= htmlspecialchars($error) ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="login.php">

            <input type="hidden"
                   name="csrf_token"
                   value="<?= htmlspecialchars($csrfToken) ?>">

            <input type="hidden"
                   name="redirect"
                   value="<?= htmlspecialchars($redirect) ?>">

            <div class="form-group">

                <label>Email Address</label>

                <div class="input-box">
                    <i class="bi bi-envelope"></i>

                    <input
                        type="email"
                        name="email"
                        placeholder="Enter your email"
                        value="<?= htmlspecialchars($email) ?>"
                        required
                    >
                </div>

            </div>

            <div class="form-group">

                <label>Password</label>

                <div class="input-box">
                    <i class="bi bi-lock"></i>

                    <input
                        type="password"
                        name="password"
                        placeholder="Enter your password"
                        required
                    >
                </div>

            </div>

            <button type="submit" class="auth-button">
                Login to Account
                <i class="bi bi-arrow-right"></i>
            </button>

        </form>

        <div class="demo-credentials">

            <div class="demo-heading">
                <i class="bi bi-info-circle"></i>
                Demo Account
            </div>

            <p>Email: <strong>demo@biterush.com</strong></p>

            <p>Password: <strong>BiteRush@123</strong></p>

        </div>

    </div>

    <p class="bottom-text">
        Fresh Bites. Big Cravings. 🍔
    </p>

</div>

</body>
</html>
