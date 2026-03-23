<?php
/**
 * BITTWIZE - Daily ROI Cron Job
 * ==============================
 * Schedule this to run daily via cron:
 *   0 0 * * * php /path/to/bittwize/cron/daily_roi.php
 *
 * This script:
 * 1. Finds all active/in_progress investments
 * 2. Calculates daily ROI
 * 3. Credits ROI to user balance
 * 4. Marks expired plans as completed
 * 5. Returns capital on completed plans
 */

define('CLI_MODE', true);
require_once __DIR__ . '/../includes/config.php';

$today = date('Y-m-d');
$log   = [];

// Get all active investments where ROI hasn't been paid today
$investments = $pdo->query("
    SELECT i.*, p.capital_return, p.roi_type, u.email
    FROM investments i
    JOIN plans p ON i.plan_id = p.id
    JOIN users u ON i.user_id = u.id
    WHERE i.status IN ('active', 'in_progress')
      AND i.start_date IS NOT NULL
      AND (i.last_roi_date IS NULL OR i.last_roi_date < '$today')
")->fetchAll();

$processed = 0;
$completed = 0;

foreach ($investments as $inv) {
    $today_date = new DateTime($today);
    $end_date   = new DateTime($inv['end_date']);
    $start_date = new DateTime($inv['start_date']);

    // Check if investment has expired
    if ($today_date > $end_date) {
        // Mark as completed
        $pdo->prepare("UPDATE investments SET status='completed', last_roi_date=? WHERE id=?")
            ->execute([$today, $inv['id']]);

        // Return capital + remaining ROI if capital_return enabled
        if ($inv['capital_return']) {
            $return_amount = $inv['amount'] + $inv['roi_earned'];
            $pdo->prepare("UPDATE users SET balance=balance+?, total_earnings=total_earnings+? WHERE id=?")
                ->execute([$return_amount, $inv['roi_earned'], $inv['user_id']]);
            $pdo->prepare("UPDATE investments SET capital_returned=1 WHERE id=?")->execute([$inv['id']]);

            $ref = generate_ref('CPL');
            $pdo->prepare("INSERT INTO transactions (user_id, investment_id, type, amount, fee, net_amount, description, reference, status) VALUES (?,?,?,?,?,?,?,?,?)")
                ->execute([$inv['user_id'], $inv['id'], 'refund', $return_amount, 0, $return_amount, 'Investment matured – capital + ROI returned', $ref, 'completed']);

            add_notification($inv['user_id'], '🎉 Investment Matured!',
                "Your investment of \${$inv['amount']} has completed. \$$return_amount credited to your balance.",
                'success');
        }

        $log[] = "COMPLETED: Investment #{$inv['id']} for user #{$inv['user_id']}";
        $completed++;
        continue;
    }

    // Calculate ROI for today
    $daily_roi = 0;
    switch ($inv['roi_type']) {
        case 'daily':
            $daily_roi = $inv['amount'] * ($inv['roi_percent'] / 100);
            break;
        case 'weekly':
            // Weekly ROI divided by 7 for daily credit
            $daily_roi = ($inv['amount'] * ($inv['roi_percent'] / 100)) / 7;
            break;
        case 'monthly':
            $daily_roi = ($inv['amount'] * ($inv['roi_percent'] / 100)) / 30;
            break;
        case 'total':
            // Total ROI divided by duration days
            $duration = max(1, (int)(($end_date->getTimestamp() - $start_date->getTimestamp()) / 86400));
            $daily_roi = ($inv['amount'] * ($inv['roi_percent'] / 100)) / $duration;
            break;
    }

    $daily_roi = round($daily_roi, 2);
    if ($daily_roi <= 0) continue;

    // Credit ROI to user balance
    $pdo->prepare("UPDATE users SET balance=balance+?, total_earnings=total_earnings+? WHERE id=?")
        ->execute([$daily_roi, $daily_roi, $inv['user_id']]);

    // Update investment ROI earned + last paid date
    $pdo->prepare("UPDATE investments SET roi_earned=roi_earned+?, last_roi_date=? WHERE id=?")
        ->execute([$daily_roi, $today, $inv['id']]);

    // Log transaction
    $ref = generate_ref('ROI');
    $pdo->prepare("INSERT INTO transactions (user_id, investment_id, type, amount, fee, net_amount, description, reference, status) VALUES (?,?,?,?,?,?,?,?,?)")
        ->execute([$inv['user_id'], $inv['id'], 'roi', $daily_roi, 0, $daily_roi, "Daily ROI – Investment #{$inv['id']}", $ref, 'completed']);

    // Notify user
    add_notification($inv['user_id'], 'Daily ROI Credited',
        "Your daily return of \$$daily_roi has been credited to your balance.",
        'investment');

    $log[] = "ROI PAID: Investment #{$inv['id']} – User #{$inv['user_id']} – \$$daily_roi";
    $processed++;
}

// Log summary
$summary = date('Y-m-d H:i:s') . " | Processed: $processed ROI payments | Completed: $completed investments";
file_put_contents(__DIR__ . '/../logs/roi_cron.log', $summary . PHP_EOL, FILE_APPEND);

if (defined('CLI_MODE')) {
    echo $summary . PHP_EOL;
    foreach ($log as $entry) echo "  → $entry\n";
}
