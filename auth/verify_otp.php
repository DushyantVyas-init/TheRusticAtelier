<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// require 'db.php'; // DB connection file
require_once __DIR__ . "/../config/init.php";

// Prevent direct access
if (!isset($_SESSION['otp']) || !isset($_SESSION['otp_action'])) {
    $_SESSION['error'] = "Direct access not allowed.";
    header("Location: login.php");
    exit();
}

// If POST → handle OTP check
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $entered_otp = trim($_POST['otp'] ?? '');
    $actual_otp = trim($_SESSION['otp'] ?? '');
    $action = $_SESSION['otp_action'] ?? '';

    // OTP comparison
    if ($entered_otp !== $actual_otp) {
        $_SESSION['error'] = "Invalid OTP.";
        header("Location: verify_otp.php");
        exit();
    }

    // === Handle Signup
    if ($action === 'signup') {
        $temp_data = $_SESSION['temp_user_data'] ?? null;
        if (!$temp_data) {
            $_SESSION['error'] = "Session expired. Please signup again.";
            header("Location: signup.php");
            exit();
        }

        // Hash password using Django-compatible hasher
        require_once 'django_hasher.php';
        $plain_password = $temp_data['password'];
        $hashed_password = django_pbkdf2_sha256($plain_password);
        $username = $temp_data['username'];
        $email    = $temp_data['email'];
        $password = $temp_data['password'];

        // $stmt = $conn->prepare("INSERT INTO users (username, email, password, is_active) VALUES (:username, :email, :password, 1)");
        $dateJoined = date("Y-m-d H:i:s"); // Get current timestamp

        $stmt = $conn->prepare("
            INSERT INTO users (username, email, password, is_active, date_joined)
            VALUES (:username, :email, :password, 1, :date_joined)
        ");

        $stmt->bindParam(':username', $username);
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':password', $hashed_password); // already hashed securely
        $stmt->bindParam(':date_joined', $dateJoined);
        $stmt->execute();
        // $stmt->execute([
        //     'username' => $username,
        //     'email' => $email,
        //     'password' => $password
        // ]);

        // ✅ Auto-login user after signup
        $user_id = $conn->lastInsertId();
        $_SESSION['user_id'] = $user_id;
        $_SESSION['user_email'] = $email;

        // Redirect to done page
        unset($_SESSION['otp'], $_SESSION['otp_action'], $_SESSION['temp_user_data']);
        header("Location: signupDone.php");
        exit();
    }

    // === Handle Login
    elseif ($action === 'login') {
        $email = $_SESSION['email'] ?? '';
        $stmt = $conn->prepare("SELECT * FROM users WHERE email = :email");
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user) {
            $_SESSION['error'] = "No account with that email.";
            header("Location: login.php");
            exit();
        }

        // ✅ OTP verified and session started
        $_SESSION['user_email'] = $email;
        $_SESSION['user'] = $user;
        $_SESSION['user_id'] = $user['id'];

        // Clear OTP-related session variables
        unset($_SESSION['otp'], $_SESSION['otp_action'], $_SESSION['email'], $_SESSION['temp_user_data']);

        // ✅ Redirect based on role
        // session_regenerate_id(true);
        // if (isset($user['role']) && $user['role'] === 'admin') {
        //     header("Location: admin.php");
        // } else {
        //     header("Location: loginDone.php");
        // }

        // ✅ Redirect based on role
        session_regenerate_id(true);
        if (isset($user['role']) && $user['role'] === 'admin') {
            header("Location: ../admin/index.php"); // Updated to point to your admin dashboard
        } else {
            header("Location: loginDone.php"); 
        }
        exit();
    }

    // === Handle Password Reset
    elseif ($action === 'reset') {
        $email = $_SESSION['email'] ?? '';

        $stmt = $conn->prepare("SELECT id FROM users WHERE email = :email");
        $stmt->bindParam(':email', $email);
        $stmt->execute();

        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user) {
            $_SESSION['error'] = "User does not exist.";
            header("Location: login.php");
            exit();
        }

        $_SESSION['otp_verified'] = true;
        $_SESSION['user_id'] = $user['id'];

        // Clear session and go to reset page
        unset($_SESSION['otp'], $_SESSION['otp_action'], $_SESSION['email'], $_SESSION['temp_user_data']);
        header("Location: reset_password.php");
        exit();
    }

    // Final fallback redirect
    session_regenerate_id(true);
    unset($_SESSION['otp'], $_SESSION['otp_action'], $_SESSION['email'], $_SESSION['temp_user_data']);
    header("Location: " . $action . "Done.php");
    exit();
}

// If not POST, show OTP form
include 'verify_otp_form.php';
