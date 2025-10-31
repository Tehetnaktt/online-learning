<?php
require_once 'dbconnection.php';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = $_POST['username'];
    $email = $_POST['email'];
    $phone = $_POST['phone'];
    $password = password_hash($_POST['password'], PASSWORD_BCRYPT);

    $stmt = $conn->prepare("INSERT INTO admins (Ad_Username, Ad_Email, Ad_Phone, Ad_Password) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $username, $email, $phone, $password);

    if ($stmt->execute()) {
        echo "✅ Admin registered successfully.";
    } else {
        echo "❌ Error: " . $stmt->error;
    }
    $stmt->close();
}
?>

<form method="POST" action="">
    <h2>🔐 Admin Signup</h2>
    Username: <input type="text" name="username" required><br><br>
    Email: <input type="email" name="email" required><br><br>
    Phone: <input type="text" name="phone"><br><br>
    Password: <input type="password" name="password" required><br><br>
    <button type="submit">Register Admin</button>
</form>
