<?php
// <<< PHP LOGIC: This essential block remains unchanged at the top of the file. >>>
require_once 'config.php'; // Ensures session is started

// If user is already logged in, redirect them to their dashboard
if (isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true) {
    if (isset($_SESSION["user_type"])) {
        if ($_SESSION["user_type"] === 'student') {
            header("location: student_dashboard.php");
            exit;
        } elseif ($_SESSION["user_type"] === 'teacher') {
            // The card says "Faculty", but the system uses "teacher". This correctly redirects.
            header("location: teacher_dashboard.php");
            exit;
        } elseif ($_SESSION["user_type"] === 'admin') { // <<< ADDED: Admin redirect logic >>>
            header("location: admin_dashboard.php");
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Welcome | LearnWays</title>
  <!-- Font Awesome for icons -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />

  <!-- <<< CSS: All new CSS is integrated directly into the <head> section. >>> -->
  <style>
    body {
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
      margin: 0;
      padding: 0;
      min-height: 100vh;
      display: flex;
      justify-content: center;
      align-items: center;
      color: #333;
    }

    .container {
      text-align: center;
      max-width: 950px; /* Increased width to accommodate the new card */
      padding: 2rem;
    }

    .header h1 {
      font-size: 2.2rem;
      margin-bottom: 0.5rem;
      color: #2c3e50;
    }

    .header p {
      font-size: 1.1rem;
      color: #7f8c8d;
      margin-bottom: 2rem;
    }

    /* Role Cards */
    .roles {
      display: flex;
      gap: 1.5rem;
      justify-content: center;
      flex-wrap: wrap;
      margin-bottom: 2rem;
    }

    .role-card {
      background: white;
      border-radius: 12px;
      padding: 1.5rem;
      width: 220px;
      box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
      transition: all 0.3s ease;
      cursor: pointer;
      border: 2px solid transparent;
    }

    .role-card:hover {
      transform: translateY(-5px);
      box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
    }

    .role-card:focus, .role-card:focus-within {
      outline: none;
      border-color: #3498db;
    }

    .role-card.selected {
      background: #3a4f8a; /* Using the color from your login page */
      color: white;
      border-color: #2a3a6b;
    }

    .role-icon {
      font-size: 2.5rem;
      margin-bottom: 1rem;
      color: #3a4f8a; /* Using the color from your login page */
    }

    .role-card.selected .role-icon {
      color: white;
    }

    .role-card h2 {
      font-size: 1.3rem;
      margin-bottom: 0.5rem;
    }

    .role-card p {
      font-size: 0.9rem;
      color: #7f8c8d;
    }

    .role-card.selected p {
      color: rgba(255, 255, 255, 0.9);
    }

    .continue-btn {
      background: #3a4f8a; /* Using the color from your login page */
      color: white;
      border: none;
      padding: 0.8rem 2rem;
      font-size: 1rem;
      border-radius: 8px;
      cursor: pointer;
      transition: all 0.3s ease;
      opacity: 0.5;
      transform: scale(0.95);
    }

    .continue-btn:not(:disabled) {
        opacity: 1;
        transform: scale(1);
    }
    
    .continue-btn:not(:disabled):hover {
      background: #2a3a6b; /* Darker shade from your login page */
      transform: translateY(-2px) scale(1.02);
      box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
    }

    .continue-btn:disabled {
      cursor: not-allowed;
    }

    @media (max-width: 850px) { /* Adjusted breakpoint for three cards */
      .roles {
        flex-direction: column;
        align-items: center;
      }

      .role-card {
        width: 80%;
        max-width: 300px;
      }
    }
  </style>
</head>
<body>
  <!-- <<< HTML: The old body is replaced with this new, modern structure. >>> -->
  <div class="container">
    <div class="header">
      <h1>Welcome to the LearnWays</h1>
      <p>Please select your role to continue</p>
    </div>

    <div class="roles">
      <!-- Student Card -->
      <div class="role-card" tabindex="0" id="student">
        <div class="role-icon">
          <i class="fas fa-user-graduate"></i>
        </div>
        <h2>Student</h2>
        <p>Log in to view your profile, apply for leave, and check status.</p>
      </div>

      <!-- Faculty/Teacher Card -->
      <div class="role-card" tabindex="0" id="faculty">
        <div class="role-icon">
          <i class="fas fa-chalkboard-teacher"></i>
        </div>
        <h2>Faculty</h2>
        <p>Log in to manage student leave requests and view records.</p>
      </div>

      <!-- <<< ADDED: Admin Card >>> -->
      <div class="role-card" tabindex="0" id="admin">
        <div class="role-icon">
          <i class="fas fa-user-shield"></i>
        </div>
        <h2>Admin</h2>
        <p>Log in to manage system settings and all user accounts.</p>
      </div>
      
    </div>

    <button class="continue-btn" id="continueBtn" disabled>Continue</button>
  </div>

  <!-- <<< JAVASCRIPT: The interactive logic is placed at the end of the body. >>> -->
  <script>
    const cards = document.querySelectorAll('.role-card');
    const continueBtn = document.getElementById('continueBtn');
    let selectedRole = null;

    cards.forEach(card => {
      // Function to handle selection
      const selectCard = () => {
        cards.forEach(c => c.classList.remove('selected'));
        card.classList.add('selected');
        selectedRole = card.id;
        continueBtn.disabled = false;
      };
      
      // Select on click
      card.addEventListener('click', selectCard);

      // Select on pressing Enter/Space when focused
      card.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' || event.key === ' ') {
          event.preventDefault(); // Prevent page scroll on Space
          selectCard();
          continueBtn.focus(); // Move focus to the button after selection
        }
      });
    });

    continueBtn.addEventListener('click', () => {
      if (selectedRole === 'student') {
        window.location.href = 'login.php?type=student';
      } else if (selectedRole === 'faculty') {
        window.location.href = 'login.php?type=teacher';
      } else if (selectedRole === 'admin') { // <<< ADDED: Handle 'admin' role >>>
        // This will redirect to an admin-specific login page.
        // This is the recommended, secure approach.
        window.location.href = 'admin_login.php';
      }
    });
  </script>
</body>
</html>