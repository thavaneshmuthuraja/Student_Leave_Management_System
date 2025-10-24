<?php
session_start(); // Start the session at the very beginning
require_once 'db_connect.php'; // Include the database connection

// If the admin is already logged in, redirect them to the dashboard
if (isset($_SESSION['admin_id'])) {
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
            
            // Redirect to the correct admin dashboard PHP file
            header("Location: admin_dashboard.php");
            exit(); // Always call exit() after a header redirect

        } else {
            // Password is not valid
            $error_message = "Invalid credentials provided. Please try again.";
        }
    } else {
        // No user found with that admin_id
        $error_message = "Invalid credentials provided. Please try again.";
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
    <title>Admin Portal | Secure Login</title>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-color-start: #1e243e;
            --bg-color-end: #0a0c17;
            --accent-color: #00BFFF; /* DeepSkyBlue */
            --accent-hover: #00a8e0;
            --text-color: #E0E0E0;
            --text-muted: #8a93a2;
            --glass-bg: rgba(255, 255, 255, 0.05);
            --glass-border: rgba(255, 255, 255, 0.15);
            --error-bg: rgba(255, 82, 82, 0.1);
            --error-border: rgba(255, 82, 82, 0.5);
            --error-text: #FFD2D2;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Roboto', sans-serif;
            height: 100vh;
            overflow: hidden;
            background: linear-gradient(135deg, var(--bg-color-start), var(--bg-color-end));
            background-size: 200% 200%;
            animation: gradient-animation 15s ease infinite;
        }

        @keyframes gradient-animation {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }

        .main-container {
            display: flex;
            height: 100%;
            width: 100%;
        }

        /* === Branding Side (Left) === */
        .branding-side {
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 40px;
            color: var(--text-color);
            text-align: center;
        }

        .branding-logo {
            margin-bottom: 20px;
        }

        .branding-logo svg {
            width: 80px;
            height: 80px;
        }

        .branding-side h1 {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 10px;
            letter-spacing: 1px;
        }

        .branding-side p {
            font-size: 1.1rem;
            font-weight: 300;
            max-width: 400px;
            color: var(--text-muted);
        }

        /* === Form Side (Right) === */
        .form-side {
            flex: 1;
            display: grid;
            place-items: center;
            padding: 40px;
        }

        .login-wrapper {
            width: 100%;
            max-width: 420px;
            padding: 50px 40px;
            background: var(--glass-bg);
            border: 1px solid var(--glass-border);
            border-radius: 16px;
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            box-shadow: 0 8px 32px 0 rgba(0, 0, 0, 0.3);
        }

        .login-header {
            text-align: center;
            margin-bottom: 35px;
        }
        
        .login-header h2 {
            font-size: 1.8rem;
            font-weight: 500;
            color: var(--text-color);
        }

        .form-group {
            margin-bottom: 25px;
            position: relative;
        }
        
        .input-icon {
            position: absolute;
            top: 50%;
            left: 15px;
            transform: translateY(-50%);
            color: var(--text-muted);
            transition: color 0.3s ease;
        }

        .form-group input {
            width: 100%;
            padding: 14px 15px 14px 50px; /* Make space for icon */
            font-size: 1rem;
            font-weight: 400;
            background: rgba(0,0,0,0.2);
            border: 1px solid var(--glass-border);
            border-radius: 8px;
            color: var(--text-color);
            transition: all 0.3s ease;
        }

        .form-group input::placeholder {
            color: var(--text-muted);
        }

        .form-group input:focus {
            outline: none;
            border-color: var(--accent-color);
            background: rgba(0,0,0,0.1);
            box-shadow: 0 0 0 4px rgba(0, 191, 255, 0.2);
        }

        .form-group input:focus + .input-icon {
            color: var(--accent-color);
        }

        .login-button {
            width: 100%;
            padding: 15px;
            font-size: 1.1rem;
            font-weight: 500;
            color: #fff;
            background-color: var(--accent-color);
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
            letter-spacing: 0.5px;
            margin-top: 10px;
        }

        .login-button:hover {
            background-color: var(--accent-hover);
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(0, 191, 255, 0.2);
        }

        .error-message {
            display: flex;
            align-items: center;
            gap: 10px;
            background-color: var(--error-bg);
            color: var(--error-text);
            border: 1px solid var(--error-border);
            padding: 12px 15px;
            border-radius: 8px;
            margin-top: 25px;
            font-size: 0.9rem;
            font-weight: 400;
        }

        /* Responsive Design */
        @media (max-width: 900px) {
            .main-container {
                flex-direction: column;
            }
            .branding-side {
                flex: 0;
                height: 30vh;
                padding: 20px;
            }
            .branding-side h1 { font-size: 2rem; }
            .branding-side p { display: none; }
            .branding-logo svg { width: 60px; height: 60px; }
            
            .form-side {
                flex: 1;
                align-items: flex-start;
                padding-top: 0;
            }
            .login-wrapper {
                box-shadow: none;
                background: transparent;
                border: none;
                backdrop-filter: none;
            }
        }
    </style>
</head>
<body>

    <div class="main-container">
        
        <div class="branding-side">
            <div class="branding-logo">
                <!-- Placeholder SVG Logo - Replace with your own -->
                <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M12 22C17.5228 22 22 17.5228 22 12C22 6.47715 17.5228 2 12 2C6.47715 2 2 6.47715 2 12C2 17.5228 6.47715 22 12 22Z" stroke="var(--accent-color)" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                    <path d="M12 16V12" stroke="var(--text-color)" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                    <path d="M12 8H12.01" stroke="var(--text-color)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                    <path d="M7 12H17" stroke="var(--accent-color)" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </div>
            <h1>Admin Portal</h1>
            <p>Secure access to the control panel. Please login to manage your system.</p>
        </div>

        <div class="form-side">
            <div class="login-wrapper">
                <div class="login-header">
                    <h2>Welcome Back</h2>
                </div>

                <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
                    <div class="form-group">
                        <input type="text" id="admin_id" name="admin_id" placeholder="Admin ID" required>
                        <span class="input-icon">
                            <!-- User Icon SVG -->
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                        </span>
                    </div>
                    <div class="form-group">
                        <input type="password" id="password" name="password" placeholder="Password" required>
                        <span class="input-icon">
                            <!-- Lock Icon SVG -->
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
                        </span>
                    </div>
                    <button type="submit" class="login-button">Secure Login</button>
                </form>

                <?php if (!empty($error_message)): ?>
                    <div class="error-message">
                        <!-- Alert Icon SVG -->
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
                        <span><?php echo $error_message; ?></span>
                    </div>
                <?php endif; ?>
            </div>
        </div>

    </div>

</body>
</html>