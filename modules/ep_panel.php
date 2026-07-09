<?php
include_once __DIR__ . '/../config.php';

if (!isset($_SESSION['user_id']) || !in_array('Executive Producer', $_SESSION['roles'])) {
    die("🔒 Access Denied: Executive Producers Only!");
}

$ep_queue = $conn->query("SELECT * FROM scripts ORDER BY id DESC");
?>

<div class="role-panel" style="border-left: 5px solid #8b5cf6;">
    <h3>📋 Executive Producer Validation Dashboard</h3>
    <p>Review and verify incoming production files. Click launch buttons to evaluate shared assets.</p>
    
    <table class="live-monitor-table" style="margin-top:15px; font-size:0.8rem;">
        <thead>
            <tr>
                <th>Broadcast & Cohost Details</th>
                <th>Target Segment Title</th>
                <th>Asset Links (Editable / Click to Launch)</th>
                <th>Status Action</th>
            </tr>
        </thead>
        <tbody>
            <?php if($ep_queue->num_rows == 0): ?>
                <tr><td colspan="4" style="text-align:center; color:#94a3b8;">No entries submitted for verification.</td></tr>
            <?php else: ?>
                <?php while($item = $ep_queue->fetch_assoc()): ?>
                    <tr <?php if($item['has_cohost']=='Yes') echo "style='background-color: #fff7ed;'"; ?>>
                        
                        <td style="vertical-align: top; width: 200px;">
                            <form method="POST" action="dashboard.php">
                            <input type="hidden" name="script_id" value="<?php echo $item['id']; ?>">
                            
                            <p>Date: <b><?php echo $item['broadcast_date']; ?></b></p>
                            <p>Host: <b><?php echo htmlspecialchars($item['presenter_name']); ?></b></p>
                            <p style="color:#2563eb;">Show: <b><?php echo htmlspecialchars($item['show_title']); ?></b></p>
                            
                            <?php if($item['has_cohost'] == 'Yes'): ?>
                                <div style="margin-top:8px; padding:6px; background:#ffedd5; border:1px solid #fed7aa; border-radius:4px; color:#c2410c; font-size:0.75rem;">
                                    ⚠️ <b>Co-hosts:</b> <?php echo htmlspecialchars($item['cohost_names']); ?>
                                </div>
                            <?php endif; ?>
                        </td>
                        
                        <td style="vertical-align: top; width: 180px;">
                            <input type="text" name="segment_name" value="<?php echo htmlspecialchars($item['segment_name']); ?>" style="padding:6px; border:1px solid #cbd5e1; border-radius:4px; width:100%;">
                        </td>
                        
                        <td style="vertical-align: top;">
                            <div style="display:flex; flex-direction:column; gap:8px;">
                                <div>
                                    <label style="font-size:0.7rem; font-weight:bold; color:#15803d; display:block;">Google Playlist Sheet:</label>
                                    <input type="url" name="playlist_link" value="<?php echo htmlspecialchars($item['playlist_link']); ?>" style="padding:6px; border:1px solid #cbd5e1; border-radius:4px; width:80%; font-size:0.75rem;">
                                    <a href="<?php echo htmlspecialchars($item['playlist_link']); ?>" target="_blank" class="launch-btn" style="background:#15803d; padding:6px;">Launch Sheet ↗</a>
                                </div>
                                <div>
                                    <label style="font-size:0.7rem; font-weight:bold; color:#1d4ed8; display:block;">Google Script Doc:</label>
                                    <input type="url" name="script_link" value="<?php echo htmlspecialchars($item['script_link']); ?>" style="padding:6px; border:1px solid #cbd5e1; border-radius:4px; width:80%; font-size:0.75rem;">
                                    <a href="<?php echo htmlspecialchars($item['script_link']); ?>" target="_blank" class="launch-btn" style="background:#1d4ed8; padding:6px;">Launch Doc ↗</a>
                                </div>
                            </div>
                        </td>
                        
                        <td style="vertical-align: top; text-align:center; width:130px;">
                            <select name="ep_approval" style="padding:5px; margin-bottom:10px; width:100%;">
                                <option value="Pending" <?php if($item['ep_approval']=='Pending') echo 'selected'; ?>>Pending</option>
                                <option value="Approved" <?php if($item['ep_approval']=='Approved') echo 'selected'; ?>>Approved</option>
                                <option value="Changes Requested" <?php if($item['ep_approval']=='Changes Requested') echo 'selected'; ?>>Changes Requested</option>
                            </select>
                            <button type="submit" name="ep_update_show" style="background:#8b5cf6; color:white; border:none; padding:8px; font-weight:bold; border-radius:4px; cursor:pointer; width:100%;">
                                Apply & Sync
                            </button>
                            </form>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>
<div style="background: white; border: 1px solid #cbd5e1; padding: 20px; border-radius: 8px; margin-top: 30px; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
    <h3 style="color:#7c3aed; margin-top:0; margin-bottom: 15px;">🗓️ Studio B Content & Programming Review</h3>
    <table style="width:100%; border-collapse:collapse; font-size:0.85rem; border:1px solid #cbd5e1;">
        <thead>
            <tr style="background:#8b5cf6; color:white;">
                <th style="padding:10px; text-align:left;">Producer ID</th>
                <th style="padding:10px; text-align:left;">Production Purpose</th>
                <th style="padding:10px; text-align:left;">Time Window Frame</th>
                <th style="padding:10px; text-align:left;">Tech Status</th>
                <th style="padding:10px; text-align:left;">Strategic Decision</th>
            </tr>
        </thead>
        <tbody>
            <?php
            // Pull any booking where ep_approval is still Pending
            $ep_b = $conn->query("SELECT * FROM studio_bookings WHERE ep_approval='Pending' ORDER BY id DESC");
            
            if(!$ep_b || $ep_b->num_rows == 0): 
                echo "<tr><td colspan='5' style='color:#64748b; text-align:center; padding:15px;'>No structural scheduling items pending review.</td></tr>";
            else: 
                while($epb = $ep_b->fetch_assoc()): 
            ?>
                <tr style="border-top:1px solid #cbd5e1;">
                    <td style="padding:10px;">User #<?php echo $epb['user_id']; ?></td>
                    <td style="padding:10px;"><code><?php echo htmlspecialchars($epb['booking_activity']); ?></code></td>
                    <td style="padding:10px;">📅 <?php echo $epb['booking_date']; ?> | ⏱️ <?php echo $epb['start_time']; ?> - <?php echo $epb['end_time']; ?></td>
                    <td style="padding:10px;">
                        <span style="font-weight:bold; color: <?php echo ($epb['engineer_approval'] == 'Approved') ? '#16a34a' : (($epb['engineer_approval'] == 'Rejected') ? '#dc2626' : '#eab308'); ?>;">
                            ● Tech: <?php echo $epb['engineer_approval']; ?>
                        </span>
                    </td>
                    <td style="padding:10px;">
                        <form method="POST" action="dashboard.php" style="display:inline;">
                            <input type="hidden" name="booking_id" value="<?php echo $epb['id']; ?>">
                            <button type="submit" name="ep_decision" value="Approved" style="background:#8b5cf6; color:white; border:none; padding:6px 12px; border-radius:4px; font-weight:bold; cursor:pointer;">Clear Slot</button>
                            <button type="submit" name="ep_decision" value="Rejected" style="background:#ef4444; color:white; border:none; padding:6px 12px; border-radius:4px; font-weight:bold; cursor:pointer; margin-left:4px;">Deny</button>
                            <input type="hidden" name="ep_process_studio_b" value="1">
                        </form>
                    </td>
                </tr>
            <?php 
                endwhile; 
            endif; 
            ?>
        </tbody>
    </table>
</div>