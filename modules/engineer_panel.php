<?php
include_once __DIR__ . '/../config.php';

if (!isset($_SESSION['user_id']) || !in_array('Engineer', $_SESSION['roles'])) {
    die("🔒 Access Denied: Engineering Division Only!");
}

// Check current Shift Lock states for ZESA and Generator channels
$zesa_lock_query = $conn->query("SELECT shift_state, engineer_id FROM utility_logs WHERE log_type='ZESA' ORDER BY id DESC LIMIT 1");
$gen_lock_query = $conn->query("SELECT shift_state, engineer_id FROM utility_logs WHERE log_type='Generator' ORDER BY id DESC LIMIT 1");

$zesa_status = $zesa_lock_query->num_rows > 0 ? $zesa_lock_query->fetch_assoc() : ['shift_state' => 'ClockOut', 'engineer_id' => 0];
$gen_status = $gen_lock_query->num_rows > 0 ? $gen_lock_query->fetch_assoc() : ['shift_state' => 'ClockOut', 'engineer_id' => 0];

$current_user = intval($_SESSION['user_id']);
?>

<style>
    .eng-dashboard { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; text-align: left; }
    .eng-card { background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 8px; padding: 15px; margin-top: 10px; }
    .eng-card h4 { margin-top: 0; color: #1e293b; border-bottom: 2px solid #e2e8f0; padding-bottom: 5px; }
    .input-group { display: flex; flex-direction: column; margin-bottom: 10px; }
    .input-group label { font-size: 0.8rem; font-weight: bold; color: #475569; margin-bottom: 3px; }
    .input-group input, .input-group select, .input-group textarea { padding: 8px; border: 1px solid #cbd5e1; border-radius: 4px; font-size: 0.85rem; }
    .eng-btn { background: #f59e0b; color: white; border: none; padding: 8px 12px; border-radius: 4px; font-weight: bold; cursor: pointer; }
    .eng-btn:hover { background: #d97706; }
    .lock-banner { background: #fee2e2; color: #991b1b; padding: 10px; border-radius: 4px; border: 1px solid #fca5a5; font-size: 0.8rem; font-weight: bold; margin-bottom: 10px; }
</style>

<div class="role-panel" style="border-left: 5px solid #f59e0b;">
    <h3>⚡ Engineering Logbook & Power Console</h3>
    <p>Manage real-time telemetry tracking, process out-of-facility infrastructure passes, and report facility defects.</p>

    <div class="eng-card" style="background: #fffbeb; border-color: #fef3c7; margin-bottom: 20px;">
        <h4>📊 Live Analytics Reports Engine</h4>
        <div style="display: flex; gap: 15px; flex-wrap: wrap;">
            <a href="modules/generate_report.php?type=ZESA" target="_blank" class="eng-btn" style="background: #2563eb; text-decoration:none; text-align:center;">Generate ZESA Metrics Report ↗</a>
            <a href="modules/generate_report.php?type=Generator" target="_blank" class="eng-btn" style="background: #15803d; text-decoration:none; text-align:center;">Generate Fuel/Gen Consumption Report ↗</a>
        </div>
    </div>

    <div class="eng-dashboard">
        <div class="eng-card">
            <h4>⏱️ Shift Entry Metrics</h4>
            
            <div style="border:1px dashed #cbd5e1; padding:10px; border-radius:6px; margin-bottom:15px; background:white;">
                <h5>💡 ZESA Grid Monitoring</h5>
                <?php if ($zesa_status['shift_state'] == 'ClockIn' && $zesa_status['engineer_id'] != $current_user): ?>
                    <div class="lock-banner">🔒 Locked: Another engineer is clocked in on this line.</div>
                <?php else: ?>
                    <form method="POST" action="dashboard.php">
                        <input type="hidden" name="log_type" value="ZESA">
                        <input type="hidden" name="shift_state" value="<?php echo ($zesa_status['shift_state']=='ClockIn') ? 'ClockOut' : 'ClockIn'; ?>">
                        <div class="input-group">
                            <label>Current Meter Reading (Units)</label>
                            <input type="number" step="0.01" name="meter_reading" required>
                        </div>
                        <button type="submit" name="submit_utility_log" class="eng-btn" style="background:#2563eb;">
                            <?php echo ($zesa_status['shift_state']=='ClockIn') ? 'Execute ZESA Clock-Out' : 'Execute ZESA Clock-In'; ?>
                        </button>
                    </form>
                <?php endif; ?>
            </div>

            <div style="border:1px dashed #cbd5e1; padding:10px; border-radius:6px; background:white;">
                <h5>⚙️ Generator Telemetry</h5>
                <?php if ($gen_status['shift_state'] == 'ClockIn' && $gen_status['engineer_id'] != $current_user): ?>
                    <div class="lock-banner">🔒 Locked: Another engineer is clocked in on this line.</div>
                <?php else: ?>
                    <form method="POST" action="dashboard.php">
                        <input type="hidden" name="log_type" value="Generator">
                        <input type="hidden" name="shift_state" value="<?php echo ($gen_status['shift_state']=='ClockIn') ? 'ClockOut' : 'ClockIn'; ?>">
                        <div style="display:flex; gap:10px;">
                            <div class="input-group" style="flex:1;">
                                <label>Meter Reading (Hours)</label>
                                <input type="number" step="0.01" name="meter_reading" required>
                            </div>
                            <div class="input-group" style="flex:1;">
                                <label>Current Fuel Level (Liters)</label>
                                <input type="number" step="0.01" name="fuel_level" required>
                            </div>
                        </div>
                        <button type="submit" name="submit_utility_log" class="eng-btn" style="background:#15803d;">
                            <?php echo ($gen_status['shift_state']=='ClockIn') ? 'Execute Gen Clock-Out' : 'Execute Gen Clock-In'; ?>
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>

        <div class="eng-card">
            <h4>⛽ Asset Top-ups Loading</h4>
            <form method="POST" action="dashboard.php">
                <div class="input-group">
                    <label>Resource Target</label>
                    <select name="topup_type">
                        <option value="ZESA Units">ZESA Prepaid Token Units</option>
                        <option value="Generator Fuel">Generator Diesel Topup</option>
                    </select>
                </div>
                <div class="input-group">
                    <label>Volume / Units Added</label>
                    <input type="number" step="0.01" name="amount" required placeholder="e.g. 250">
                </div>
                <button type="submit" name="submit_topup" class="eng-btn" style="background:#7c3aed;">Inject Top-up Supply</button>
            </form>
        </div>

        <div class="eng-card">
            <h4>🛠️ Studio Hardware Fault Log</h4>
            <form method="POST" action="dashboard.php">
                <div class="input-group">
                    <label>Target Facility</label>
                    <input type="text" name="studio_name" placeholder="e.g. On-Air Studio A" required>
                </div>
                <div class="input-group">
                    <label>Severity Tier</label>
                    <select name="severity">
                        <option value="Low">Low (Minor Glitch)</option>
                        <option value="Medium">Medium (Workaround In Place)</option>
                        <option value="Critical">Critical (Dead Air Risk / Off-Air)</option>
                    </select>
                </div>
                <div class="input-group">
                    <label>Diagnostic Fault Description</label>
                    <textarea name="fault_description" rows="2" placeholder="Detail hardware faults..." required></textarea>
                </div>
                <button type="submit" name="submit_fault" class="eng-btn" style="background:#dc2626;">Log Facility Fault</button>
            </form>
        </div>

        <div class="eng-card">
            <h4>🎫 Logistics Gate Pass Entry</h4>
            <form method="POST" action="dashboard.php">
                <div class="input-group">
                    <label>Equipment Nomenclature / Model</label>
                    <input type="text" name="equipment_name" placeholder="e.g. Behringer Mixer Board" required>
                </div>
                <div class="input-group">
                    <label>Serial Identifier</label>
                    <input type="text" name="serial_number" placeholder="e.g. SN-984214-X" required>
                </div>
                <div class="input-group">
                    <label>Logistics Direction</label>
                    <select name="pass_direction">
                        <option value="Outbound">Outbound (Leaving Studio Facility)</option>
                        <option value="Inbound">Inbound (Returning to Facility Asset Vault)</option>
                    </select>
                </div>
                <p style="font-size:0.75rem; color:#475569; margin: 5px 0;">⚠️ This action locks instantly in a pending state until authorized by the Station Manager.</p>
                <button type="submit" name="submit_gate_pass" class="eng-btn" style="background:#0f172a;">File Gate Pass Application</button>
            </form>
        </div>
    </div>
</div>
<div style="background: white; border: 1px solid #e2e8f0; padding: 20px; border-radius: 8px; margin-top: 30px; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
    <h3 style="color:#d97706; margin-top:0; margin-bottom: 15px;">🎙️ Studio B Hardware Technical Authorizations</h3>
    <table style="width:100%; border-collapse:collapse; font-size:0.85rem; border:1px solid #cbd5e1;">
        <thead>
            <tr style="background:#f59e0b; color:white;">
                <th style="padding:10px; text-align:left;">Filing Staff ID</th>
                <th style="padding:10px; text-align:left;">Operation Purpose</th>
                <th style="padding:10px; text-align:left;">Time Frame Slot</th>
                <th style="padding:10px; text-align:left;">Action Deck Decision</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $eng_b = $conn->query("SELECT * FROM studio_bookings WHERE engineer_approval='Pending' ORDER BY id DESC");
            if(!$eng_b || $eng_b->num_rows == 0): 
                echo "<tr><td colspan='4' style='color:#64748b; text-align:center; padding:15px;'>No technical hardware clearances pending for Studio B.</td></tr>";
            else: 
                while($eb = $eng_b->fetch_assoc()): 
            ?>
                <tr style="border-top:1px solid #cbd5e1;">
                    <td style="padding:10px;">User #<?php echo $eb['user_id']; ?></td>
                    <td style="padding:10px;"><code><?php echo htmlspecialchars($eb['booking_activity']); ?></code></td>
                    <td style="padding:10px;">📅 <?php echo $eb['booking_date']; ?> | ⏱️ <?php echo $eb['start_time']; ?> - <?php echo $eb['end_time']; ?></td>
                    <td style="padding:10px;">
                        <form method="POST" action="dashboard.php" style="display:inline;">
                            <input type="hidden" name="booking_id" value="<?php echo $eb['id']; ?>">
                            <button type="submit" name="eng_decision" value="Approved" style="background:#15803d; color:white; border:none; padding:6px 12px; border-radius:4px; font-weight:bold; cursor:pointer;">Verify Ready</button>
                            <button type="submit" name="eng_decision" value="Rejected" style="background:#dc2626; color:white; border:none; padding:6px 12px; border-radius:4px; font-weight:bold; cursor:pointer; margin-left:4px;">Deny</button>
                            <input type="hidden" name="eng_process_studio_b" value="1">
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