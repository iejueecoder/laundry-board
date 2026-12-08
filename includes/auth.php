<?php
// Data masuk: $conn, $fullname, $email, $password
// Table terlibat: user
// Redirect: Dikendalikan oleh fail pemanggil

function register_user($conn, $fullname, $email, $password) {
    $stmt = $conn->prepare("SELECT user_id FROM user WHERE user_email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();
    if ($stmt->num_rows > 0) { return "email_exists"; }
    $stmt->close();

    $hashed_password = password_hash($password, PASSWORD_BCRYPT);
    $stmt = $conn->prepare("INSERT INTO user (user_fullname, user_email, user_pass, user_role) VALUES (?, ?, ?, 'student')");
    $stmt->bind_param("sss", $fullname, $email, $hashed_password);
    
    if ($stmt->execute()) { return "success"; } else { return "error"; }
}

function login_user($conn, $email, $password) {
    $stmt = $conn->prepare("SELECT user_id, user_pass, user_role FROM user WHERE user_email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        if (password_verify($password, $user['user_pass'])) {
            session_regenerate_id(true);
            unset($_SESSION['csrf_token']);
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['user_role'] = $user['user_role'];
            return $user['user_role'];
        }
    }
    return false;
}
?>