<?php
session_start(); // Start the session at the very beginning
require_once 'db_connect.php'; // Include the database connection

// If the admin is already logged in, redirect them to the dashboard
if (isset($_SESSION['admin_id'])) {
    // Corrected the comment and ensured path consistency
    header("Location: admin_dashboard.php"); 
    exit();
}

$error_message = ''; // Variable to store login error messages

// Check if the form has been submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // Get form data
    $admin_id = $_POST['admin_id'];
    $password = $_POST['password'];

    // --- Prepare and execute the SQL query to prevent SQL injection ---
    $stmt = $conn->prepare("SELECT * FROM admins WHERE admin_id = ?");
    $stmt->bind_param("s", $admin_id); // "s" for string
    $stmt->execute();
    $result = $stmt->get_result();

    // Check if an admin with that ID exists
    if ($result->num_rows == 1) {
        $admin = $result->fetch_assoc();
        
        // --- Verify the password against the stored hash ---
        if (password_verify($password, $admin['password'])) {
            // Password is correct, so start a new session
            $_SESSION['admin_id'] = $admin['admin_id'];
            
            // *** FIX: Redirect to the correct admin dashboard PHP file ***
            header("Location: admin_dashboard.php");
            exit(); // Always call exit() after a header redirect

        } else {
            // Password is not valid
            $error_message = "Invalid password. Please try again.";
        }
    } else {
        // No user found with that admin_id
        $error_message = "Invalid Admin ID. Please try again.";
    }
    
    $stmt->close();
}
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #4A90E2;
            --primary-hover: #357ABD;
            --bg-color: #F9FAFB;
            --form-bg: #FFFFFF;
            --text-color: #4A4A4A;
            --border-color: #E4E7EB;
            --error-color: #D9534F;
        }
        body {
            font-family: 'Poppins', sans-serif;
            background-color: var(--bg-color);
            display: grid;
            place-items: center;
            height: 100vh;
            margin: 0;
        }
        .login-container {
            width: 100%;
            max-width: 400px;
            padding: 40px;
            background-color: var(--form-bg);
            border-radius: 12px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
            border: 1px solid var(--border-color);
        }
        .login-header {
            text-align: center;
            margin-bottom: 30px;
        }
        .login-header h1 {
            font-size: 2rem;
            color: var(--text-color);
            font-weight: 700;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: var(--text-color);
        }
        .form-group input {
            width: 100%;
            padding: 12px 15px;
            font-size: 1rem;
            border: 1px solid var(--border-color);
            border-radius: 8px;
            box-sizing: border-box;
            transition: border-color 0.2s;
        }
        .form-group input:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(74, 144, 226, 0.2);
        }
        .login-button {
            width: 100%;
            padding: 14px;
            font-size: 1rem;
            font-weight: 600;
            color: #fff;
            background-color: var(--primary-color);
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: background-color 0.2s;
        }
        .login-button:hover {
            background-color: var(--primary-hover);
        }
        .error-message {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
            padding: 12px;
            border-radius: 8px;
            text-align: center;
            margin-top: 20px;
        }
    </style>
</head>
<body>

    <div class="login-container">
        <div class="login-header">
            <h1>Admin Login</h1>
        </div>

        <!-- Improvement: Make form action robust -->
        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
            <div class="form-group">
                <label for="admin_id">Admin ID</label>
                <input type="text" id="admin_id" name="admin_id" required>
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required>
            </div>
            <button type="submit" class="login-button">Login</button>
        </form>

        <?php if (!empty($error_message)): ?>
            <div class="error-message"><?php echo $error_message; ?></div>
        <?php endif; ?>

    </div>

</body>
</html>