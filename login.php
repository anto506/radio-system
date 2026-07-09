<?php
// Bring in our database connection and Wi-Fi security guard
include 'config.php';

$message = "";

// Check if the user clicked the "Log In" button
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $conn->real_escape_string($_POST['username']);
    $password = $_POST['password'];

    // Search our filing cabinet for this username
    $result = $conn->query("SELECT * FROM users WHERE username='$username'");
    
    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        
        // Check if the password matches the scrambled one in the cabinet
        if (password_verify($password, $user['password'])) {
            
            // Check if the Admin has activated the account
            if ($user['account_status'] !== 'Active') {
                $message = "<p class='error'>⚠️ Your account is still 'Pending'. Please wait for the Admin to activate you and assign your roles!</p>";
            } else {
                // SUCCESS! Let's save who this is into the system memory (Session)
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['full_name'] = $user['full_name'];
                
                // Find all the job roles the Admin gave to this user
                $role_query = $conn->query("SELECT r.role_name FROM roles r 
                                            INNER JOIN user_roles ur ON r.id = ur.role_id 
                                            WHERE ur.user_id = " . $user['id']);
                $roles = [];
                while($row = $role_query->fetch_assoc()) {
                    $roles[] = $row['role_name'];
                }
                $_SESSION['roles'] = $roles; // Save roles to memory

                // Clock-In: Record the exact start time for the Station Manager's report
                $conn->query("INSERT INTO shift_logs (user_id, login_time) VALUES (" . $user['id'] . ", CURRENT_TIMESTAMP)");
                $_SESSION['current_shift_id'] = $conn->insert_id; // Remember this shift number

                // Send them to the main radio control panel dashboard!
                header("Location: dashboard.php");
                exit();
            }
        } else {
            $message = "<p class='error'>❌ Wrong password. Try again.</p>";
        }
    } else {
        $message = "<p class='error'>❌ Username not found.</p>";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MSU Radio - Log In</title>
    <style>
        * { box-sizing: border-box; font-family: 'Segoe UI', sans-serif; margin: 0; padding: 0; }
        body { background: #0f172a; display: flex; justify-content: center; align-items: center; min-height: 100vh; padding: 15px; }
        .box { background: white; padding: 30px; border-radius: 12px; width: 100%; max-width: 400px; box-shadow: 0 4px 15px rgba(0,0,0,0.2); text-align: center; }
        
        .logo-area { width: 90px; height: 90px; margin: 0 auto 15px auto; background: #e2e8f0; border-radius: 50%; display: flex; align-items: center; justify-content: center; overflow: hidden; }
        .logo-area img { width: 100%; height: 100%; object-fit: cover; }
        
        h2 { color: #1e293b; margin-bottom: 5px; }
        p.sub { color: #64748b; margin-bottom: 20px; font-size: 0.9rem; }
        .input-group { text-align: left; margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; color: #475569; font-weight: bold; font-size: 0.85rem; }
        
        input { width: 100%; padding: 12px; border: 1.5px solid #cbd5e1; border-radius: 6px; font-size: 1rem; }
        button { width: 100%; padding: 12px; background: #10b981; color: white; border: none; font-size: 1rem; font-weight: bold; border-radius: 6px; cursor: pointer; margin-top: 10px; }
        button:hover { background: #059669; }
        
        .error { color: #dc2626; font-weight: bold; font-size: 0.9rem; margin-bottom: 10px; }
        .link { display: block; margin-top: 15px; color: #2563eb; text-decoration: none; font-size: 0.9rem; }
    </style>
</head>
<body>

<div class="box">
    <div class="logo-area">
        <?php if (!empty($system_logo)): ?>
            <img src="<?php echo $system_logo; ?>" alt="msuradio logo">
        <?php else: ?>
            <b style="color:#1e293b; font-size: 0.8rem;">MSU LOGO</b>
        <?php endif; ?>
    </div>
    
    <h2>Welcome Back</h2>
    <p class="sub">Log in to the Radio Management System</p>
    
    <?php echo $message; ?>

    <form action="login.php" method="POST">
        <div class="input-group">
            <label>Username</label>
            <input type="text" name="username" required placeholder="Enter your username">
        </div>
        <div class="input-group">
            <label>Password</label>
            <input type="password" name="password" required placeholder="Enter your password">
        </div>
        <button type="submit">Secure Log In</button>
    </form>
    
    <a class="link" href="register.php">New Staff member? Sign up here</a>
</div>

</body>
</html>