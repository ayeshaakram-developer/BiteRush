
<?php

require_once __DIR__ . '/config/database.php';

$name = "BiteRush Demo";
$email = "demo@biterush.com";
$phone = "03000000000";
$password = password_hash("BiteRush@123", PASSWORD_DEFAULT);

try {

    $check = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $check->execute([$email]);

    if ($check->fetch()) {
        echo "Demo account already exists!";
    } else {

        $stmt = $pdo->prepare(
            "INSERT INTO users (name, email, phone, password)
             VALUES (?, ?, ?, ?)"
        );

        $stmt->execute([
            $name,
            $email,
            $phone,
            $password
        ]);

        echo "Demo account created successfully!";
    }

} catch (PDOException $e) {
    echo "Error: " . htmlspecialchars($e->getMessage());
}

?>
