<?php
// Data masuk: $conn, $fullname, $email, $password
// Table terlibat: user (SELECT, INSERT)
// Redirect: Dikendalikan oleh fail yang memanggil fungsi ini (register.php / login.php)

function register_user($conn, $fullname, $email, $password) {
    // 1. Semak jika email dah wujud
    $stmt = $conn->prepare("SELECT user_id FROM user WHERE user_email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows > 0) {
        return "email_exists"; // Email dah wujud
    }
    $stmt->close();

    // 2. Hash password
    $hashed_password = password_hash($password, PASSWORD_BCRYPT);

    // 3. Masukkan user baru (default role: student)
    $stmt = $conn->prepare("INSERT INTO user (user_fullname, user_email, user_pass, user_role) VALUES (?, ?, ?, 'student')");
    $stmt->bind_param("sss", $fullname, $email, $hashed_password);
    
    if ($stmt->execute()) {
        return "success";
    } else {
        return "error";
    }
}

function login_user($conn, $email, $password) {
    // 1. Ambil user berdasarkan email
    $stmt = $conn->prepare("SELECT user_id, user_pass, user_role FROM user WHERE user_email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        
        // 2. Verify password dengan hash dalam DB
        if (password_verify($password, $user['user_pass'])) {
            // 3. Set session jika berjaya
            session_regenerate_id(true); // Elak session fixation
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['user_role'] = $user['user_role'];
            
            return $user['user_role']; // Return role untuk redirect
        }
    }
    return false; // Login gagal
}
?>