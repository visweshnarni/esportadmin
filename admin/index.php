<?php
session_start();
include "../config.php";

// Redirect if already logged in as admin
if (isset($_SESSION['user_id']) && $_SESSION['role'] === 'admin') {
    header('Location: admin_dashboard.php');
    exit();
}

$error_message = '';


// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input_username = trim($_POST['username'] ?? '');
    $input_password = $_POST['password'] ?? '';

    if (empty($input_username) || empty($input_password)) {
        $error_message = "Please enter both username and password.";
    } else {
        
        if ($conn->connect_error) {
            $error_message = "A database error occurred. Please try again later.";
        } else {
            // SQL: Targeting 'admin_profiles' table with 'username' and 'admin' role
            $sql = "SELECT id, username, password_hash, role FROM admin_profiles WHERE username = ? AND role = 'admin' LIMIT 1";
            $stmt = $conn->prepare($sql);
            
            if ($stmt) {
                $stmt->bind_param("s", $input_username);
                $stmt->execute();
                $result = $stmt->get_result();

                if ($result->num_rows === 1) {
                    $admin_user = $result->fetch_assoc();
                    
                    // Verify the password hash
                    if (password_verify($input_password, $admin_user['password_hash'])) {
                        
                        // Authentication successful: Set session variables
                        $_SESSION['user_id'] = $admin_user['id']; 
                        $_SESSION['username'] = $admin_user['username'];
                        $_SESSION['role'] = $admin_user['role']; 
                        
                        $stmt->close();
                        $conn->close();
                        
                        header('Location: admin_dashboard.php');
                        exit();
                        
                    } else {
                        $error_message = "Invalid username or password.";
                    }
                } else {
                    $error_message = "Invalid username or password.";
                }

                $stmt->close();
            } else {
                $error_message = "A server error occurred during login.";
            }
            $conn->close();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - Spotwon</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"/>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style> body { font-family: 'Inter', sans-serif; } </style>
</head>
<body class="bg-gray-900 text-gray-300 flex items-center justify-center min-h-screen">

<div class="w-full max-w-md">
    <div class="text-center mb-8">
        <i class="fas fa-gamepad text-5xl text-cyan-400 mb-3"></i>
        <h1 class="text-3xl font-bold text-white">Spotwon Admin Access</h1>
        <p class="text-gray-400">Sign in to manage the system.</p>
    </div>

    <div class="bg-gray-800 p-8 rounded-xl shadow-2xl border border-gray-700/60">
        <h2 class="text-2xl font-semibold text-white mb-6">Admin Login</h2>

        <?php if ($error_message): ?>
            <div class="p-3 mb-4 rounded-lg bg-red-600/30 text-red-400 border border-red-500/50 text-sm font-medium">
                <i class="fas fa-exclamation-triangle mr-2"></i> <?php echo htmlspecialchars($error_message); ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="index.php">
            
            <div class="mb-5">
                <label for="username" class="block text-sm font-medium text-gray-300 mb-1">Username</label>
                <input type="text" id="username" name="username" required 
                       class="w-full px-4 py-2 bg-gray-700 border border-gray-600 rounded-lg text-white focus:ring-cyan-500 focus:border-cyan-500 placeholder-gray-500"
                       placeholder="Enter admin username">
            </div>

            <div class="mb-6">
                <label for="password" class="block text-sm font-medium text-gray-300 mb-1">Password</label>
                <input type="password" id="password" name="password" required 
                       class="w-full px-4 py-2 bg-gray-700 border border-gray-600 rounded-lg text-white focus:ring-cyan-500 focus:border-cyan-500 placeholder-gray-500"
                       placeholder="Enter admin password">
            </div>

            <button type="submit" 
                    class="w-full bg-cyan-600 text-white font-bold py-3 rounded-lg hover:bg-cyan-700 transition-colors duration-200 text-lg shadow-lg shadow-cyan-600/50">
                <i class="fas fa-sign-in-alt mr-2"></i> Log In
            </button>
        </form>
    </div>
</div>

</body>
</html>