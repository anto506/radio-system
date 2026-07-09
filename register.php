<?php
// Bring in our database connection and Wi-Fi security guard
include 'config.php';

$message = "";

// Check if the user clicked the "Submit" button
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Clean up text entries so hackers can't break our filing cabinet
    $username = $conn->real_escape_string($_POST['username']);
    $full_name = $conn->real_escape_string($_POST['full_name']);
    
    // Scramble the password so nobody can read it in the database (Security Hashing)
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT); 

    // Look inside the filing cabinet to see if someone already took this username
    $check = $conn->query("SELECT id FROM users WHERE username='$username'");
    
    if ($check->num_rows > 0) {
        $message = "<p class='error'>❌ That username is already taken! Try another one.</p>";
    } else {
        // Put the new staff member into the cabinet with the 'Pending' status stamp
        $sql = "INSERT INTO users (username, full_name, password, account_status) VALUES ('$username', '$full_name', '$password', 'Pending')";
        
        if ($conn->query($sql) === TRUE) {
            $message = "<p class='success'>🎉 Registration sent! Please ask the Admin to activate your account and assign your roles.</p>";
        } else {
            $message = "<p class='error'>Something went wrong: " . $conn->error . "</p>";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MSU Radio - Sign Up</title>
    <style>
        /* This CSS makes the page look clean on both PC and mobile phones! */
        * { box-sizing: border-box; font-family: 'Segoe UI', sans-serif; }
        body { background: #b7ca0d; display: flex; justify-content: center; align-items: center; min-height: 100vh; margin: 0; padding: 15px; }
        .box { background: white; padding: 30px; border-radius: 12px; width: 100%; max-width: 400px; box-shadow: 0 4px 15px rgba(0,0,0,0.2); text-align: center; }
        
        /* The Logo Circle placeholder */
        .logo-area { width: 90px; height: 90px; margin: 0 auto 15px auto; background: #e2e8f0; border-radius: 50%; display: flex; align-items: center; justify-content: center; overflow: hidden; }
        .logo-area img { width: 100%; height: 100%; object-fit: cover; }
        
        h2 { color: #1e293b; margin-bottom: 5px; }
        p.sub { color: #64748b; margin-bottom: 20px; font-size: 0.9rem; }
        .input-group { text-align: left; margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; color: #475569; font-weight: bold; font-size: 0.85rem; }
        
        /* Large fields so it's easy to tap on mobile screens */
        input { width: 100%; padding: 12px; border: 1.5px solid #cbd5e1; border-radius: 6px; font-size: 1rem; }
        button { width: 100%; padding: 12px; background: #2563eb; color: white; border: none; font-size: 1rem; font-weight: bold; border-radius: 6px; cursor: pointer; margin-top: 10px; }
        button:hover { background: #1d4ed8; }
        
        .success { color: #16a34a; font-weight: bold; }
        .error { color: #dc2626; font-weight: bold; }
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
    
    <h2>Staff Registration</h2>
    <p class="sub">Create your account request below</p>
    
    <?php echo $message; ?>

    <form action="register.php" method="POST">
        <div class="input-group">
            <label>Your Full Name</label>
            <input type="text" name="full_name" required placeholder="e.g. John Doe">
        </div>
        <div class="input-group">
            <label>Pick a Username</label>
            <input type="text" name="username" required placeholder="e.g. johndoe12">
        </div>
        <div class="input-group">
            <label>Create Password</label>
            <input type="password" name="password" required placeholder="••••••••">
        </div>
        <button type="submit">Submit Request</button>
    </form>
    
    <a class="link" href="login.php">Already have an account? Log In</a>
</div>

</body>
</html>