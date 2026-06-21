<?php
// login.php - Handle User Login

session_start();        // Start session to keep user logged in
include 'config.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    $email    = trim($_POST['email']);
    $password = $_POST['password'];

    if (empty($email) || empty($password)) {
        echo "<script>alert('Email and Password are required!'); window.history.back();</script>";
        exit();
    }

    $sql = "SELECT id, username, password FROM users WHERE email = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();

        // Verify password
        if (password_verify($password, $user['password'])) {
            
            // Store user info in session
            $_SESSION['isLoggedIn'] = true;
            $_SESSION['user_id']    = $user['id'];
            $_SESSION['username']   = $user['username'];
            $_SESSION['email']      = $email;

            echo "<script>
                    alert('Login Successful! Welcome back, " . $user['username'] . " 🌸');
                    window.location.href = 'index.html';
                  </script>";
        } else {
            echo "<script>alert('Incorrect Password!'); window.history.back();</script>";
        }
    } else {
        echo "<script>alert('No account found with this email!'); window.history.back();</script>";
    }

    $stmt->close();
    $conn->close();
} else {
    header("Location: login.html");
}
?>