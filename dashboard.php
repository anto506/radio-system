<?php
session_start();
include_once 'config.php';

// A. GLOBAL EXIT ENGINE
if (isset($_GET['action']) && $_GET['action'] == 'logout') {
    $_SESSION = array();
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params["path"], $params["domain"], $params["secure"], $params["httponly"]);
    }
    session_destroy();
    header("Location: login.php");
    exit();
}

// B. WALL GUARD PROTECTION
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$my_roles = $_SESSION['roles'];
$my_id = intval($_SESSION['user_id']);

// ==========================================
// ENGINE 1: ADMIN DATA SYNC
// ==========================================
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_user_security'])) {
    if (!in_array('Admin', $my_roles)) die("🔒 Denied.");
    $target_user = intval($_POST['target_user_id']);
    $status = $_POST['account_status'];
    $role_array = isset($_POST['user_roles']) ? $_POST['user_roles'] : [];
    $roles_string = implode(', ', $role_array);

    if ($status == 'Pending') {
        $conn->query("UPDATE users SET account_status='Pending' WHERE id=$target_user");
    } else {
        if (!empty($roles_string)) {
            $conn->query("UPDATE users SET account_status='Active', roles='$roles_string' WHERE id=$target_user");
        }
    }
    header("Location: dashboard.php");
    exit();
}

// ==========================================
// ENGINE 2: PRODUCER ASSETS SUBMISSION
// ==========================================
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit_show_plan'])) {
    $b_date = $conn->real_escape_string($_POST['broadcast_date']);
    $presenter = $conn->real_escape_string($_POST['presenter_name']);
    $show = $conn->real_escape_string($_POST['show_title']);
    $segment = $conn->real_escape_string($_POST['segment_name']);
    $play_url = $conn->real_escape_string($_POST['playlist_link']);
    $doc_url = $conn->real_escape_string($_POST['script_link']);
    $has_cohost = isset($_POST['has_cohost']) ? 'Yes' : 'No';
    $cohost_names = ($has_cohost === 'Yes') ? $conn->real_escape_string($_POST['cohost_names']) : '';

    $conn->query("INSERT INTO scripts (user_id, broadcast_date, presenter_name, show_title, segment_name, playlist_link, script_link, has_cohost, cohost_names) 
                  VALUES ($my_id, '$b_date', '$presenter', '$show', '$segment', '$play_url', '$doc_url', '$has_cohost', '$cohost_names')");
    header("Location: dashboard.php");
    exit();
}

// =========================================================
// STUDIO B BOOKING DATA INGESTION ENGINE (SAFELY GATED)
// =========================================================

// This IF statement makes sure the code ONLY runs if a POST request 
// was made AND the user actually clicked the 'submit_studio_b_booking' button.
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit_studio_b_booking'])) {
    
    $presenter_id = intval($_SESSION['user_id']);
    $activity = $conn->real_escape_string($_POST['booking_activity']);
    $b_date = $conn->real_escape_string($_POST['booking_date']);
    $s_time = $conn->real_escape_string($_POST['start_time']);
    $e_time = $conn->real_escape_string($_POST['end_time']);
    
    $insert_query = "INSERT INTO studio_bookings (user_id, booking_activity, booking_date, start_time, end_time, engineer_approval, ep_approval) 
                     VALUES ($presenter_id, '$activity', '$b_date', '$s_time', '$e_time', 'Pending', 'Pending')";
    
    if ($conn->query($insert_query)) {
        header("Location: dashboard.php?booking=success");
        exit();
    } else {
        die("Database Error: " . $conn->error . " | SQL Sent: " . $insert_query);
    }
}


// ENGINE 4: EXECUTIVE PRODUCER DECK CONTROL
// ==========================================
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['ep_update_show'])) {
    $script_id = intval($_POST['script_id']);
    $updated_segment = $conn->real_escape_string($_POST['segment_name']);
    $updated_playlist = $conn->real_escape_string($_POST['playlist_link']);
    $updated_script = $conn->real_escape_string($_POST['script_link']);
    $status = $_POST['ep_approval'];
    
    $conn->query("UPDATE scripts SET segment_name='$updated_segment', playlist_link='$updated_playlist', script_link='$updated_script', ep_approval='$status' WHERE id=$script_id");
    header("Location: dashboard.php");
    exit();
}
// =========================================================
// STUDIO B EP PROGRAMMING APPROVAL PROCESSING ENGINE
// =========================================================
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['ep_process_studio_b'])) {
    
    $booking_id = intval($_POST['booking_id']);
    $decision = $conn->real_escape_string($_POST['ep_decision']); // Contains 'Approved' or 'Rejected'
    
    if (in_array($decision, ['Approved', 'Rejected'])) {
        $update_query = "UPDATE studio_bookings SET ep_approval = '$decision' WHERE id = $booking_id";
        
        if ($conn->query($update_query)) {
            header("Location: dashboard.php?ep_update=success");
            exit();
        } else {
            die("EP Processing Error: " . $conn->error);
        }
    }
}


// ==========================================
// ENGINE 5: ENGINEERING TELEMETRY OPERATIONS
// ==========================================
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit_utility_log'])) {
    $log_type = $_POST['log_type'];
    $shift_state = $_POST['shift_state'];
    $meter_reading = floatval($_POST['meter_reading']);
    $fuel_level = isset($_POST['fuel_level']) ? floatval($_POST['fuel_level']) : 0.00;
    $units_used = 0.00; $fuel_used = 0.00;

    if ($shift_state == 'ClockOut') {
        $prev_query = $conn->query("SELECT meter_reading, fuel_level FROM utility_logs WHERE log_type='$log_type' AND shift_state='ClockIn' ORDER BY id DESC LIMIT 1");
        if ($prev_query && $prev_query->num_rows > 0) {
            $prev = $prev_query->fetch_assoc();
            $topup_query = $conn->query("SELECT SUM(amount) as total FROM utility_topups WHERE topup_type = IF('$log_type'='ZESA', 'ZESA Units', 'Generator Fuel') AND timestamp > (SELECT MAX(timestamp) FROM utility_logs WHERE log_type='$log_type' AND shift_state='ClockIn')");
            $topups = ($topup_query) ? floatval($topup_query->fetch_assoc()['total']) : 0.00;

            if ($log_type == 'ZESA') { $units_used = ($prev['meter_reading'] + $topups) - $meter_reading; } 
            else { $units_used = $meter_reading - $prev['meter_reading']; $fuel_used = ($prev['fuel_level'] + $topups) - $fuel_level; }
        }
    }

    $conn->query("INSERT INTO utility_logs (engineer_id, log_type, shift_state, meter_reading, fuel_level, calculated_units_used, calculated_fuel_used) 
                  VALUES ($my_id, '$log_type', '$shift_state', $meter_reading, $fuel_level, $units_used, $fuel_used)");
    
    if ($shift_state == 'ClockOut') {
        $_SESSION = array(); session_destroy();
        header("Location: login.php?msg=ShiftEnded"); exit();
    }
    header("Location: dashboard.php"); exit();
}
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit_topup'])) {
    $topup_type = $_POST['topup_type']; $amount = floatval($_POST['amount']);
    $conn->query("INSERT INTO utility_topups (engineer_id, topup_type, amount) VALUES ($my_id, '$topup_type', $amount)");
    header("Location: dashboard.php"); exit();
}
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit_fault'])) {
    $studio = $conn->real_escape_string($_POST['studio_name']); $desc = $conn->real_escape_string($_POST['fault_description']); $severity = $_POST['severity'];
    $conn->query("INSERT INTO studio_faults (engineer_id, studio_name, fault_description, severity) VALUES ($my_id, '$studio', '$desc', '$severity')");
    header("Location: dashboard.php"); exit();
}
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit_gate_pass'])) {
    $eq_name = $conn->real_escape_string($_POST['equipment_name']); $serial = $conn->real_escape_string($_POST['serial_number']); $direction = $_POST['pass_direction'];
    $conn->query("INSERT INTO gate_passes (engineer_id, equipment_name, serial_number, pass_direction) VALUES ($my_id, '$eq_name', '$serial', '$direction')");
    header("Location: dashboard.php"); exit();
}
// =========================================================
// STUDIO B ENGINEER APPROVAL PROCESSING ENGINE
// =========================================================
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['eng_process_studio_b'])) {
    
    // 1. Grab the target booking record and the button choice safely
    $booking_id = intval($_POST['booking_id']);
    $decision = $conn->real_escape_string($_POST['eng_decision']); // Will contain 'Approved' or 'Rejected'
    
    // 2. Validate the action choice to prevent database tampering
    if (in_array($decision, ['Approved', 'Rejected'])) {
        
        // 3. Execute the database state update
        $update_query = "UPDATE studio_bookings SET engineer_approval = '$decision' WHERE id = $booking_id";
        
        if ($conn->query($update_query)) {
            // 4. Reload page cleanly so the booking moves out of the pending list
            header("Location: dashboard.php?update=success");
            exit();
        } else {
            die("Engineer Processing Error: " . $conn->error);
        }
    }
}


// ==========================================
// ENGINE 6: STATION MANAGER CONSOLE
// ==========================================
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['process_gate_pass'])) {
    if (!in_array('Station Manager', $my_roles)) die("🔒 Denied.");
    $pass_id = intval($_POST['pass_id']); $decision = $_POST['manager_decision'];
    $conn->query("UPDATE gate_passes SET manager_approval='$decision' WHERE id=$pass_id");
    header("Location: dashboard.php"); exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Radio Station Central Operations Desk</title>
    <style>
        body { font-family: sans-serif; background: #f1f5f9; padding: 20px; color: #334155; margin:0; }
        .container { max-width: 1200px; margin: 0 auto; }
        .role-panel { background: white; border: 1px solid #e2e8f0; border-radius: 8px; padding: 20px; margin-bottom: 25px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); }
        .role-panel h3 { margin-top:0; font-size:1.4rem; color: #0f172a; }
        .live-monitor-table { width: 100%; border-collapse: collapse; margin-top: 15px; font-size: 0.85rem; }
        .live-monitor-table th, .live-monitor-table td { border: 1px solid #e2e8f0; padding: 10px; text-align: left; }
        .live-monitor-table th { background: #0f172a; color: white; }
        .badge { padding: 3px 6px; border-radius: 4px; font-weight: bold; font-size: 0.75rem; display:inline-block; }
        .badge-Pending { background: #fef3c7; color: #d97706; }
        .badge-Approved { background: #dcfce7; color: #15803d; }
        .badge-Rejected { background: #fee2e2; color: #b91c1c; }
        .launch-btn { color: white; text-decoration: none; padding: 4px 8px; border-radius: 4px; font-size: 0.75rem; font-weight: bold; display: inline-block; }
    </style>
</head>
<body>
<main class="container">

    <div style="background: #1e293b; padding: 15px; display: flex; justify-content: space-between; align-items: center; color: white; border-radius: 8px; margin-bottom: 20px;">
        <div>
            <h2 style="margin: 0; font-size: 1.3rem;">📻 Station Operational Dashboard</h2>
            <small style="color: #94a3b8;">Active Session: <b><?php echo htmlspecialchars($_SESSION['full_name']); ?></b></small>
        </div>
        <a href="dashboard.php?action=logout" style="background: #dc2626; color: white; text-decoration: none; padding: 10px 18px; font-weight: bold; border-radius: 6px; font-size: 0.9rem;">🚪 Check Out & Exit</a>
    </div>

    <?php 
    if (in_array('Admin', $my_roles)) { include 'modules/admin_panel.php'; }
    if (in_array('Producer Presenter', $my_roles)) { include 'modules/producer_tools.php'; }
    if (in_array('Executive Producer', $my_roles)) { include 'modules/ep_panel.php'; }
    if (in_array('Engineer', $my_roles)) { include 'modules/engineer_panel.php'; }
    if (in_array('Station Manager', $my_roles)) { include 'modules/manager_panel.php'; }
    ?>

</main>
</body>
</html>