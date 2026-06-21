<?php
// register.php - Handle User Registration

include 'config.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    $username = trim($_POST['username']);
    $email    = trim($_POST['email']);
    $password = $_POST['password'];

    // Basic validation
    if (empty($username) || empty($email) || empty($password)) {
        echo "<script>alert('All fields are required!'); window.history.back();</script>";
        exit();
    }

    // Hash the password for security
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    // Prepare SQL to prevent SQL Injection
    $sql = "INSERT INTO users (username, email, password) VALUES (?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sss", $username, $email, $hashed_password);

    if ($stmt->execute()) {
        echo "<script>
                alert('Registration Successful! Please login.');
                window.location.href = 'login.html';
              </script>";
    } else {
        // Check if email already exists
        if ($conn->errno === 1062) {
            echo "<script>alert('This email is already registered!'); window.history.back();</script>";
        } else {
            echo "<script>alert('Registration failed! Try again.');</script>";
        }
    }

    $stmt->close();
    $conn->close();
} else {
    header("Location: register.html");
}
?>