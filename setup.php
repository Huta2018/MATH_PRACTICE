<?php
require __DIR__ . '/config.php';

$adminName = 'Administrator';
$adminEmail = 'admin@quiz.com';
$adminPassword = 'admin123';

$stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
$stmt->execute([$adminEmail]);

if ($stmt->fetch()) {
    echo "Admin already exists.";
} else {
    $hash = password_hash($adminPassword, PASSWORD_DEFAULT);

    $stmt = $db->prepare("
        INSERT INTO users (name, email, password, role, grade)
        VALUES (?, ?, ?, 'admin', NULL)
    ");
    $stmt->execute([$adminName, $adminEmail, $hash]);

    echo "Admin created successfully.<br>";
    echo "Email: " . h($adminEmail) . "<br>";
    echo "Password: " . h($adminPassword) . "<br>";
    echo "<strong>Delete setup.php after use.</strong>";
}