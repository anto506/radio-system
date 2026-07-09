<?php
include_once __DIR__ . '/../config.php';
// Safety check: verify engineering role
if (!isset($_SESSION['user_id']) || !in_array('Engineer', $_SESSION['roles'])) {
    die("🔒 Access Denied.");
}

$type = isset($_GET['type']) ? $_GET['type'] : 'ZESA';
$logs = $conn->query("SELECT l.*, u.full_name FROM utility_logs l 
                      JOIN users u ON l.engineer_id = u.id 
                      WHERE l.log_type='$type' ORDER BY l.id DESC");
?>
<!DOCTYPE html>
<html>
<head>
    <title>Station Operational Analysis - <?php echo $type; ?></title>
    <style>
        body { font-family: sans-serif; padding: 30px; color: #333; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #ddd; padding: 12px; text-align: left; }
        th { background: #f4f4f4; }
        .header { border-bottom: 3px double #333; padding-bottom: 10px; margin-bottom: 20px; }
    </style>
</head>
<body onload="window.print()">
    <div class="header">
        <h2>📻 BROADCAST INFRASTRUCTURE UTILITY REPORT</h2>
        <h3>Diagnostic Target: <?php echo $type; ?> Core Engine Analysis</h3>
        <p>Generated on: <?php echo date('Y-m-d H:i:s'); ?></p>
    </div>

    <table>
        <thead>
            <tr>
                <th>Timestamp</th>
                <th>Operator</th>
                <th>Shift State</th>
                <th>Meter Reading</th>
                <?php echo ($type == 'Generator') ? '<th>Fuel Level</th>' : ''; ?>
                <th>Computed Diagnostics Consumption Allocation</th>
            </tr>
        </thead>
        <tbody>
            <?php while($row = $logs->fetch_assoc()): ?>
                <tr>
                    <td><?php echo $row['timestamp']; ?></td>
                    <td><?php echo htmlspecialchars($row['full_name']); ?></td>
                    <td><b><?php echo $row['shift_state']; ?></b></td>
                    <td><?php echo $row['meter_reading']; ?> <?php echo ($type == 'ZESA') ? 'Units' : 'Hrs'; ?></td>
                    <?php if($type == 'Generator'): ?>
                        <td><?php echo $row['fuel_level']; ?> Lts</td>
                    <?php endif; ?>
                    <td>
                        <?php if($row['shift_state'] == 'ClockOut'): ?>
                            <?php if($type == 'ZESA'): ?>
                                <span style="color:red; font-weight:bold;">📉 Consumed: <?php echo $row['calculated_units_used']; ?> Units</span>
                            <?php else: ?>
                                <span style="color:green; font-weight:bold;">⏱️ Run time: <?php echo $row['calculated_units_used']; ?> Hrs</span><br>
                                <span style="color:red; font-weight:bold;">⛽ Burned: <?php echo $row['calculated_fuel_used']; ?> Liters</span>
                            <?php endif; ?>
                        <?php else: ?>
                            <span style="color:#666;">Baseline Initialized</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</body>
</html>