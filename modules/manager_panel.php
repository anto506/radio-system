<?php
include_once __DIR__ . '/../config.php';

if (!isset($_SESSION['user_id']) || !in_array('Station Manager', $_SESSION['roles'])) {
    die("🔒 Access Denied: Executive Oversight Division Only!");
}

// --- DATA PIPELINE A: EXECUTIVE SUMMARY AGGREGATION ---
$count_users = $conn->query("SELECT COUNT(*) as total FROM users WHERE account_status='Active'")->fetch_assoc()['total'];
$open_faults = $conn->query("SELECT COUNT(*) as total FROM studio_faults WHERE resolution_status='Open'")->fetch_assoc()['total'];
$pending_scripts = $conn->query("SELECT COUNT(*) as total FROM scripts WHERE ep_approval='Pending'")->fetch_assoc()['total'];
$pending_passes = $conn->query("SELECT COUNT(*) as total FROM gate_passes WHERE manager_approval='Pending'")->fetch_assoc()['total'];

// --- DATA PIPELINE B: FETCH PENDING GATE PASSES ---
$gate_queue = $conn->query("SELECT g.*, u.full_name FROM gate_passes g 
                            JOIN users u ON g.engineer_id = u.id 
                            WHERE g.manager_approval = 'Pending' ORDER BY g.id DESC");

// --- DATA PIPELINE C: LOGISTICS HISTORICAL RECORD ---
$gate_history = $conn->query("SELECT g.*, u.full_name FROM gate_passes g 
                              JOIN users u ON g.engineer_id = u.id 
                              WHERE g.manager_approval != 'Pending' ORDER BY g.id DESC LIMIT 5");
?>

<style>
    .manager-kpi-grid { display: flex; gap: 15px; margin-top: 15px; margin-bottom: 20px; flex-wrap: wrap; }
    .kpi-card { flex: 1; min-width: 160px; background: white; border: 1px solid #e2e8f0; padding: 15px; border-radius: 8px; text-align: center; box-shadow: 0 1px 3px rgba(0,0,0,0.05); }
    .kpi-card h5 { margin: 0; font-size: 0.8rem; color: #64748b; text-transform: uppercase; letter-spacing: 0.5px; }
    .kpi-card p { margin: 8px 0 0 0; font-size: 1.8rem; font-weight: bold; color: #0f172a; }
    
    .mgr-layout { display: grid; grid-template-columns: 1.5fr 1fr; gap: 20px; text-align: left; }
    .mgr-block { background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 8px; padding: 15px; }
    .mgr-block h4 { margin-top: 0; color: #0f172a; border-bottom: 2px solid #cbd5e1; padding-bottom: 6px; }
    
    .decision-btn { padding: 6px 12px; border: none; border-radius: 4px; font-weight: bold; cursor: pointer; color: white; font-size: 0.75rem; }
    .btn-approve { background: #10b981; } .btn-approve:hover { background: #059669; }
    .btn-reject { background: #ef4444; } .btn-reject:hover { background: #dc2626; }
</style>

<div class="role-panel" style="border-left: 5px solid #ec4899;">
    <h3>📊 Station Executive Console</h3>
    <p>Welcome, Director. Review cross-department operational summaries and execute corporate logistic authorizations.</p>

    <div class="manager-kpi-grid">
        <div class="kpi-card" style="border-top: 4px solid #3b82f6;">
            <h5>Active Personnel</h5>
            <p>👥 <?php echo $count_users; ?></p>
        </div>
        <div class="kpi-card" style="border-top: 4px solid #ef4444;">
            <h5>Open Studio Faults</h5>
            <p>🚨 <?php echo $open_faults; ?></p>
        </div>
        <div class="kpi-card" style="border-top: 4px solid #8b5cf6;">
            <h5>Unapproved Run-Sheets</h5>
            <p>📝 <?php echo $pending_scripts; ?></p>
        </div>
        <div class="kpi-card" style="border-top: 4px solid #ec4899;">
            <h5>Gate Passes Awaiting You</h5>
            <p>🔑 <?php echo $pending_passes; ?></p>
        </div>
    </div>

    <div class="mgr-layout">
        <div class="mgr-block">
            <h4>🎫 Pending Logistics Gate Passes</h4>
            <table class="live-monitor-table" style="font-size:0.8rem; margin-top:10px;">
                <thead>
                    <tr style="background:#ec4899;">
                        <th>Filing Engineer</th>
                        <th>Asset Nomenclature & Serial</th>
                        <th>Direction</th>
                        <th>Action Matrix Decision</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if($gate_queue->num_rows == 0): ?>
                        <tr><td colspan="4" style="text-align:center; color:#64748b; padding:15px;">No equipment gate passes currently pending authorization.</td></tr>
                    <?php else: ?>
                        <?php while($pass = $gate_queue->fetch_assoc()): ?>
                            <tr>
                                <td><b><?php echo htmlspecialchars($pass['full_name']); ?></b><br><small style="color:#64748b;"><?php echo $pass['timestamp']; ?></small></td>
                                <td>📦 <b><?php echo htmlspecialchars($pass['equipment_name']); ?></b><br><small>S/N: <?php echo htmlspecialchars($pass['serial_number']); ?></small></td>
                                <td>
                                    <span style="color: <?php echo ($pass['pass_direction'] == 'Outbound') ? '#d97706':'#2563eb'; ?>; font-weight:bold;">
                                        <?php echo $pass['pass_direction']; ?>
                                    </span>
                                </td>
                                <td>
                                    <form method="POST" action="dashboard.php" style="display:flex; gap:5px;">
                                        <input type="hidden" name="pass_id" value="<?php echo $pass['id']; ?>">
                                        <button type="submit" name="manager_decision" value="Approved" class="decision-btn btn-approve">Authorize</button>
                                        <button type="submit" name="manager_decision" value="Rejected" class="decision-btn btn-reject">Deny</button>
                                        <input type="hidden" name="process_gate_pass" value="1">
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="mgr-block">
            <h4>📜 Recent Logistics Log (Past 5 Actions)</h4>
            <div style="display:flex; flex-direction:column; gap:8px; margin-top:10px;">
                <?php if($gate_history->num_rows == 0): ?>
                    <p style="font-size:0.8rem; color:#64748b; text-align:center;">No historical entries found.</p>
                <?php else: ?>
                    <?php while($hist = $gate_history->fetch_assoc()): ?>
                        <div style="background:white; border:1px solid #e2e8f0; padding:10px; border-radius:6px; font-size:0.75rem;">
                            <div style="display:flex; justify-content:space-between; font-weight:bold; margin-bottom:4px;">
                                <span>📦 <?php echo htmlspecialchars($hist['equipment_name']); ?></span>
                                <span style="color: <?php echo ($hist['manager_approval']=='Approved') ? '#10b981':'#ef4444'; ?>;">
                                    <?php echo $hist['manager_approval']; ?>
                                </span>
                            </div>
                            <span style="color:#64748b;">Filed by: <?php echo htmlspecialchars($hist['full_name']); ?> (<?php echo $hist['pass_direction']; ?>)</span>
                        </div>
                    <?php endwhile; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>