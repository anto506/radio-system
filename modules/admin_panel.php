<?php
include_once __DIR__ . '/../config.php';

if (!isset($_SESSION['user_id']) || !in_array('Admin', $_SESSION['roles'])) {
    die("🔒 Access Denied: Admins Only!");
}



// --- ACTION A: IF THE ADMIN CLICKS "UPDATE STAFF" ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_user'])) {
    $target_user_id = intval($_POST['target_user_id']);
    $new_status = $_POST['account_status'];
    
    // 1. Update their account status (Pending or Active)
    $conn->query("UPDATE users SET account_status='$new_status' WHERE id=$target_user_id");
    
    // 2. Clear out their old roles so we can save the fresh new checkboxes
    $conn->query("DELETE FROM user_roles WHERE user_id=$target_user_id");
    
    // 3. Look at which boxes the admin checked and save them to the bridge table
    if (!empty($_POST['roles']) && $new_status === 'Active') {
        foreach ($_POST['roles'] as $role_id) {
            $role_id = intval($role_id);
            $conn->query("INSERT INTO user_roles (user_id, role_id) VALUES ($target_user_id, $role_id)");
        }
    }
    
    // Refresh page to show updated information
    header("Location: dashboard.php");
    exit();
}

// Fetch all registered staff members from the filing cabinet
$all_users = $conn->query("SELECT id, username, full_name, account_status FROM users ORDER BY id DESC");
// Fetch all 5 official station jobs
$all_roles = $conn->query("SELECT * FROM roles");
$roles_array = [];
while($r = $all_roles->fetch_assoc()) {
    $roles_array[] = $r;
}
?>

<style>
    /* Styling for our admin management grid table */
    .admin-table { width: 100%; border-collapse: collapse; margin-top: 15px; background: white; font-size: 0.9rem; }
    .admin-table th, .admin-table td { border: 1px solid #e2e8f0; padding: 12px; text-align: left; }
    .admin-table th { background: #f1f5f9; color: #1e293b; font-weight: bold; }
    .status-badge { padding: 4px 8px; border-radius: 4px; font-weight: bold; font-size: 0.8rem; }
    .status-Pending { background: #fef3c7; color: #d97706; }
    .status-Active { background: #dcfce7; color: #15803d; }
    .role-check-group { display: flex; flex-wrap: wrap; gap: 10px; }
    .role-label { display: flex; align-items: center; gap: 4px; background: #f8fafc; padding: 4px 8px; border-radius: 4px; border: 1px solid #e2e8f0; font-size: 0.8rem; cursor: pointer; }
    .save-btn { background: #2563eb; color: white; padding: 6px 12px; border: none; border-radius: 4px; font-weight: bold; cursor: pointer; font-size: 0.8rem; }
    .save-btn:hover { background: #1d4ed8; }
</style>

<div class="role-panel" style="border-left: 5px solid #2563eb;">
    <h3>🛠️ Administrator Management Console</h3>
    <p>Manage employee access permissions, activate profiles, and assign cross-functional operational roles.</p>
    
    <table class="admin-table">
        <thead>
            <tr>
                <th>Staff Name</th>
                <th>Username</th>
                <th>Account Status</th>
                <th>Assign Job Roles (Check all that apply)</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php while($staff = $all_users->fetch_assoc()): 
                // Find out what roles this user currently has turned on
                $user_id = $staff['id'];
                $current_roles_query = $conn->query("SELECT role_id FROM user_roles WHERE user_id=$user_id");
                $my_active_roles = [];
                while($cr = $current_roles_query->fetch_assoc()) { $my_active_roles[] = $cr['role_id']; }
            ?>
            <tr>
                <form method="POST" action="dashboard.php">
                    <input type="hidden" name="target_user_id" value="<?php echo $user_id; ?>">
                    
                    <td><b><?php echo htmlspecialchars($staff['full_name']); ?></b></td>
                    <td><?php echo htmlspecialchars($staff['username']); ?></td>
                    
                    <td>
                        <select name="account_status" style="padding: 4px; border-radius:4px;">
                            <option value="Pending" <?php if($staff['account_status']=='Pending') echo 'selected'; ?>>Pending</option>
                            <option value="Active" <?php if($staff['account_status']=='Active') echo 'selected'; ?>>Active</option>
                        </select>
                    </td>
                    
                    <td>
                        <div class="role-check-group">
                            <?php foreach($roles_array as $role): ?>
                                <label class="role-label">
                                    <input type="checkbox" name="roles[]" value="<?php echo $role['id']; ?>" 
                                        <?php if(in_array($role['id'], $my_active_roles)) echo 'checked'; ?>>
                                    <?php echo $role['role_name']; ?>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </td>
                    
                    <td>
                        <button type="submit" name="update_user" class="save-btn">Save Changes</button>
                    </td>
                </form>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>