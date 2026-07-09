<?php
include_once __DIR__ . '/../config.php';

if (!isset($_SESSION['user_id']) || !in_array('Producer Presenter', $_SESSION['roles'])) {
    die("🔒 Access Denied: Production Team Only!");
}

$user_id = intval($_SESSION['user_id']);
$alert_msg = "";

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit_show_plan'])) {
    $b_date = $conn->real_escape_string($_POST['broadcast_date']);
    $presenter = $conn->real_escape_string($_POST['presenter_name']);
    $show = $conn->real_escape_string($_POST['show_title']);
    $segment = $conn->real_escape_string($_POST['segment_name']);
    $play_url = $conn->real_escape_string($_POST['playlist_link']);
    $doc_url = $conn->real_escape_string($_POST['script_link']);
    
    $has_cohost = isset($_POST['has_cohost']) ? 'Yes' : 'No';
    $cohost_names = $has_cohost === 'Yes' ? $conn->real_escape_string($_POST['cohost_names']) : '';

    $sql = "INSERT INTO scripts (user_id, broadcast_date, presenter_name, show_title, segment_name, playlist_link, script_link, has_cohost, cohost_names) 
            VALUES ($user_id, '$b_date', '$presenter', '$show', '$segment', '$play_url', '$doc_url', '$has_cohost', '$cohost_names')";
            
    if ($conn->query($sql)) {
        $alert_msg = "<p style='color:#10b981; font-weight:bold; margin-bottom:15px;'>✅ Google workspace paths successfully updated in the tracking grid!</p>";
    }
}

$my_queue = $conn->query("SELECT * FROM scripts WHERE user_id = $user_id ORDER BY id DESC");
?>

<style>
    .grid-form { background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 8px; padding: 20px; margin-top: 15px; }
    .grid-form h4 { color: #1e293b; margin-bottom: 15px; border-bottom: 2px solid #e2e8f0; padding-bottom: 6px; text-align: left; }
    .playlist-row { display: flex; gap: 12px; flex-wrap: wrap; margin-bottom: 15px; }
    .input-field { display: flex; flex-direction: column; flex: 1; min-width: 150px; text-align: left; }
    .input-field label { font-size: 0.8rem; font-weight: bold; color: #475569; margin-bottom: 4px; }
    .input-field input, .input-field select { padding: 10px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 0.9rem; }
    .cohost-panel { background: #f1f5f9; padding: 12px; border-radius: 6px; margin-bottom: 15px; text-align: left; display: flex; align-items: center; gap: 10px; }
    .live-monitor-table { width: 100%; border-collapse: collapse; margin-top: 20px; background: white; font-size: 0.85rem; }
    .live-monitor-table th, .live-monitor-table td { border: 1px solid #e2e8f0; padding: 10px; text-align: left; }
    .live-monitor-table th { background: #0f172a; color: white; }
    .badge { padding: 3px 6px; border-radius: 4px; font-weight: bold; font-size: 0.75rem; }
    .badge-Pending { background: #fef3c7; color: #d97706; }
    .badge-Approved { background: #dcfce7; color: #15803d; }
    .badge-Changes { background: #fee2e2; color: #b91c1c; }
    .launch-btn { background: #2563eb; color: white; text-decoration: none; padding: 4px 8px; border-radius: 4px; font-size: 0.75rem; font-weight: bold; display: inline-block; margin-right: 5px;}
    .launch-btn:hover { background: #1d4ed8; }
</style>

<div class="role-panel" style="border-left: 5px solid #10b981;">
    <h3>🎙️ Producer & Presenter Control Desk</h3>
    <p>Submit your cloud-synchronized Google Workspace production assets down the review pipeline.</p>
    
    <?php echo $alert_msg; ?>

    <div class="grid-form">
        <h4>🎵 Live Playlist Entry & Script Deck</h4>
        <form method="POST" action="dashboard.php">
            
            <div class="playlist-row">
                <div class="input-field">
                    <label>Broadcast Date</label>
                    <input type="date" name="broadcast_date" required>
                </div>
                <div class="input-field">
                    <label>Presenter / DJ Name</label>
                    <input type="text" name="presenter_name" value="<?php echo htmlspecialchars($_SESSION['full_name']); ?>" required>
                </div>
                <div class="input-field" style="flex: 1.5;">
                    <label>Show / Program Title</label>
                    <input type="text" name="show_title" placeholder="e.g., Morning Drive" required>
                </div>
                <div class="input-field" style="flex: 1.5;">
                    <label>Show Segment Target</label>
                    <input type="text" name="segment_name" placeholder="e.g., Local Hour / Sports Wrap" required>
                </div>
            </div>

            <div class="playlist-row">
                <div class="input-field" style="flex: 2;">
                    <label style="color:#15803d;">📊 Google Sheets Link (Tabular Music Playlist)</label>
                    <input type="url" name="playlist_link" placeholder="https://docs.google.com/spreadsheets/d/..." required>
                </div>
                <div class="input-field" style="flex: 2;">
                    <label style="color:#1d4ed8;">📝 Google Docs Link (On-Air Continuity Script)</label>
                    <input type="url" name="script_link" placeholder="https://docs.google.com/document/d/..." required>
                </div>
            </div>

            <div class="cohost-panel">
                <input type="checkbox" id="cohost_trigger" name="has_cohost" value="Yes" style="transform: scale(1.2); cursor:pointer;" onclick="toggleCohostInput()">
                <label for="cohost_trigger" style="font-weight: bold; color: #334155; cursor:pointer; font-size:0.85rem;">
                    📢 This segment features a Co-host / Guest (Notify EP)
                </label>
            </div>

            <div class="input-field" id="cohost_details_box" style="display: none; margin-bottom: 15px;">
                <label style="color:#2563eb;">Specify Co-host Names or Guest Profiles</label>
                <input type="text" name="cohost_names" placeholder="e.g., DJ Kelly & Guest Artist">
            </div>

            <button type="submit" name="submit_show_plan" style="background:#10b981; color:white; border:none; padding:12px 20px; font-weight:bold; border-radius:6px; cursor:pointer;">
                Transmit Cloud References
            </button>
        </form>
    </div>

    <h4 style="text-align: left; margin-top: 30px; color:#334155;">📊 Live EP Monitoring Pipeline (Your Submissions)</h4>
    <table class="live-monitor-table">
        <thead>
            <tr>
                <th>Date / Show</th>
                <th>Segment Name</th>
                <th>Co-host Status</th>
                <th>Cloud Production Asset Links</th>
                <th>EP Action Status</th>
            </tr>
        </thead>
        <tbody>
            <?php if($my_queue->num_rows == 0): ?>
                <tr><td colspan="5" style="text-align:center; color:#94a3b8;">No entries submitted yet today.</td></tr>
            <?php else: ?>
                <?php while($row = $my_queue->fetch_assoc()): ?>
                    <tr>
                        <td>
                            <small><?php echo $row['broadcast_date']; ?></small><br>
                            <b><?php echo htmlspecialchars($row['show_title']); ?></b>
                        </td>
                        <td><span style="color:#2563eb; font-weight:bold;"><?php echo htmlspecialchars($row['segment_name']); ?></span></td>
                        <td>
                            <?php if($row['has_cohost'] === 'Yes'): ?>
                                <span style="color:#b91c1c; font-weight:bold;">📢 Yes</span><br>
                                <small style="color:#475569;"><?php echo htmlspecialchars($row['cohost_names']); ?></small>
                            <?php else: ?>
                                <span style="color:#64748b;">Solo</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <a href="<?php echo htmlspecialchars($row['playlist_link']); ?>" target="_blank" class="launch-btn" style="background:#15803d;">🟢 Open Sheet Playlist</a>
                            <a href="<?php echo htmlspecialchars($row['script_link']); ?>" target="_blank" class="launch-btn" style="background:#1d4ed8;">🔵 Open Doc Script</a>
                        </td>
                        <td>
                            <span class="badge badge-<?php echo str_replace(' ', '', $row['ep_approval']); ?>">
                                <?php echo $row['ep_approval']; ?>
                            </span>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<script>
function toggleCohostInput() {
    var checkbox = document.getElementById("cohost_trigger");
    var targetBox = document.getElementById("cohost_details_box");
    targetBox.style.display = checkbox.checked ? "flex" : "none";
}

</script>
<!-- ================================================================= -->
<!-- STUDIO B BOOKING COMPONENT (ADD TO BOTTOM OF PRODUCER_TOOLS.PHP) -->
<!-- ================================================================= -->
<div style="background: white; border: 1px solid #cbd5e1; padding: 20px; border-radius: 8px; margin-top: 30px;">
    <h3 style="color: #2563eb; margin-top: 0; margin-bottom: 15px;">🎙️ Book Studio B (Production & Tracking)</h3>
    
    <!-- Booking Request Form -->
    <form method="POST" action="dashboard.php" style="display: grid; gap: 12px; max-width: 500px; margin-bottom: 30px;">
        <div>
            <label style="display:block; font-weight:bold; margin-bottom:4px; font-size:0.9rem;">Booking Intent / Activity:</label>
            <input type="text" name="booking_activity" placeholder="e.g., Live Tracking, Voiceover Overdubs" required style="width:100%; padding:8px; border:1px solid #cbd5e1; border-radius:4px;">
        </div>
        
        <div style="display: flex; gap: 10px;">
            <div style="flex: 1;">
                <label style="display:block; font-weight:bold; margin-bottom:4px; font-size:0.9rem;">Target Date:</label>
                <input type="date" name="booking_date" required style="width:100%; padding:8px; border:1px solid #cbd5e1; border-radius:4px;">
            </div>
            <div style="flex: 1;">
                <label style="display:block; font-weight:bold; margin-bottom:4px; font-size:0.9rem;">Start Time:</label>
                <input type="time" name="start_time" required style="width:100%; padding:8px; border:1px solid #cbd5e1; border-radius:4px;">
            </div>
            <div style="flex: 1;">
                <label style="display:block; font-weight:bold; margin-bottom:4px; font-size:0.9rem;">End Time:</label>
                <input type="time" name="end_time" required style="width:100%; padding:8px; border:1px solid #cbd5e1; border-radius:4px;">
            </div>
        </div>
        
        <button type="submit" name="submit_studio_b_booking" style="background:#2563eb; color:white; border:none; padding:10px; border-radius:4px; font-weight:bold; cursor:pointer; width:fit-content; padding-left:20px; padding-right:20px;">
            File System Request
        </button>
    </form>

    <hr style="border:0; border-top:1px solid #e2e8f0; margin-bottom:20px;">

    <!-- Your Personal Booking Queue Status Table -->
    <h4 style="color: #475569; margin-top: 0; margin-bottom: 10px;">Your Studio B Allocation Matrix</h4>
    <table style="width:100%; border-collapse:collapse; font-size:0.85rem; border:1px solid #cbd5e1;">
        <tr style="background:#f8fafc; border-bottom:2px solid #cbd5e1;">
            <th style="padding:10px; text-align:left;">Activity</th>
            <th style="padding:10px; text-align:left;">Date & Time Slot</th>
            <th style="padding:10px; text-align:left;">Tech Sign-Off</th>
            <th style="padding:10px; text-align:left;">EP Sign-Off</th>
            <th style="padding:10px; text-align:left;">Status</th>
        </tr>
        <?php
        $my_id = intval($_SESSION['user_id']);
        $my_bookings = $conn->query("SELECT * FROM studio_bookings WHERE user_id = $my_id ORDER BY id DESC");
        
        if ($my_bookings && $my_bookings->num_rows > 0):
            while($b = $my_bookings->fetch_assoc()):
                // Calculate master status badge
                $master_status = "Pending System Clearance";
                $status_color = "#eab308"; // Amber
                
                if($b['engineer_approval'] == 'Approved' && $b['ep_approval'] == 'Approved') {
                    $master_status = "Fully Cleared & Booked";
                    $status_color = "#16a34a"; // Green
                } elseif($b['engineer_approval'] == 'Rejected' || $b['ep_approval'] == 'Rejected') {
                    $master_status = "Booking Cancelled/Denied";
                    $status_color = "#dc2626"; // Red
                }
        ?>
        <tr style="border-top:1px solid #e2e8f0;">
            <td style="padding:10px;"><b><?php echo htmlspecialchars($b['booking_activity']); ?></b></td>
            <td style="padding:10px;"><?php echo $b['booking_date']; ?> | <?php echo $b['start_time']; ?> - <?php echo $b['end_time']; ?></td>
            <td style="padding:10px; color: <?php echo ($b['engineer_approval'] == 'Approved') ? '#16a34a' : (($b['engineer_approval'] == 'Rejected') ? '#dc2626' : '#eab308'); ?>;">
                ● <?php echo $b['engineer_approval']; ?>
            </td>
            <td style="padding:10px; color: <?php echo ($b['ep_approval'] == 'Approved') ? '#16a34a' : (($b['ep_approval'] == 'Rejected') ? '#dc2626' : '#eab308'); ?>;">
                ● <?php echo $b['ep_approval']; ?>
            </td>
            <td style="padding:10px;"><span style="background:<?php echo $status_color; ?>; color:white; padding:3px 6px; border-radius:4px; font-weight:bold; font-size:0.75rem;"><?php echo $master_status; ?></span></td>
        </tr>
        <?php 
            endwhile; 
        else: 
        ?>
        <tr>
            <td colspan="5" style="padding:15px; text-align:center; color:#64748b;">You haven't filed any studio booking allocation matrices yet. Use the form above to check dates.</td>
        </tr>
        <?php endif; ?>
    </table>
</div>