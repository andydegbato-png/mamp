<?php
// assessment.php – Finance department only: record, view, and delete payments
require_once 'includes/config.php';
if(!isLoggedIn()) redirect('login.php');

// Restrict access to finance department users
if(!isset($_SESSION['admin_role']) || ($_SESSION['admin_role'] !== 'finance' && $_SESSION['admin_role'] !== 'admin')) {
    die("<div style='text-align:center; padding:50px;'>Access denied. Only finance department personnel are allowed.</div>");
}

// --- Helper function to export CSV (Excel) ---
function exportToCSV($data, $filename) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    $output = fopen('php://output', 'w');
    fwrite($output, "\xEF\xBB\xBF");
    fputcsv($output, ['Receipt #', 'Member ID', 'Member Name', 'Amount (GHS)', 'Payment Date', 'Collected By']);
    foreach ($data as $row) {
        fputcsv($output, [
            $row['receipt_number'],
            $row['member_id'],
            $row['FirstName'] . ' ' . $row['LastName'],
            number_format($row['amount'], 2),
            $row['payment_date'],
            $row['collected_by'] ?? ''
        ]);
    }
    fclose($output);
    exit();
}

// --- Export to PDF (printable HTML) ---
function exportToPDF($data, $filterStart, $filterEnd) {
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <title>Assessment Payments Report (Finance)</title>
        <style>
            body { font-family: Arial, sans-serif; margin: 20px; }
            h2, h3 { text-align: center; color: #2D2D2D; }
            table { width: 100%; border-collapse: collapse; margin-top: 20px; }
            th, td { border: 1px solid #ccc; padding: 8px; text-align: left; }
            th { background-color: #f2f2f2; }
            .footer { margin-top: 30px; font-size: 12px; text-align: center; color: #888; }
            @media print { body { margin: 0; padding: 10px; } .no-print { display: none; } }
        </style>
    </head>
    <body onload="window.print();">
        <h2>Assessment Payments Report (Finance)</h2>
        <h3>Period: <?php echo htmlspecialchars($filterStart ?: 'All') . ' to ' . htmlspecialchars($filterEnd ?: 'All'); ?></h3>
        <table>
            <thead><tr><th>Receipt #</th><th>Member ID</th><th>Member Name</th><th>Amount (GHS)</th><th>Payment Date</th><th>Collected By</th></tr></thead>
            <tbody>
                <?php foreach($data as $row): ?>
                <tr>
                    <td><?php echo htmlspecialchars($row['receipt_number']); ?></td>
                    <td><?php echo htmlspecialchars($row['member_id']); ?></td>
                    <td><?php echo htmlspecialchars($row['FirstName'].' '.$row['LastName']); ?></td>
                    <td><?php echo number_format($row['amount'], 2); ?></td>
                    <td><?php echo htmlspecialchars($row['payment_date']); ?></td>
                    <td><?php echo htmlspecialchars($row['collected_by'] ?? ''); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <div class="footer">Generated on <?php echo date('Y-m-d H:i:s'); ?> | Evangelical Presbyterian Church, Ghana - Mamprobi</div>
        <div class="no-print" style="text-align:center; margin-top:20px;"><button onclick="window.close();">Close Window</button></div>
    </body>
    </html>
    <?php
    exit();
}

$member = null;
$message = '';
$memberId = '';
$searchResults = [];
$searchType = $_GET['search_type'] ?? 'id';
$searchValue = $_GET['search_value'] ?? '';

// --- Export handling (must happen before any HTML output) ---
$exportAction = $_GET['export'] ?? '';
$filterStart = $_GET['start_date'] ?? '';
$filterEnd = $_GET['end_date'] ?? '';

if ($exportAction && ($filterStart || $filterEnd)) {
    $startValid = empty($filterStart) || strtotime($filterStart);
    $endValid = empty($filterEnd) || strtotime($filterEnd);
    if ($startValid && $endValid) {
        $sql = "SELECT p.*, m.FirstName, m.LastName, m.ID as member_id 
                FROM payments p 
                JOIN members m ON p.member_id = m.ID 
                WHERE 1=1";
        $params = [];
        if ($filterStart) {
            $sql .= " AND p.payment_date >= ?";
            $params[] = $filterStart;
        }
        if ($filterEnd) {
            $sql .= " AND p.payment_date <= ?";
            $params[] = $filterEnd;
        }
        $sql .= " ORDER BY p.payment_date DESC, p.created_at DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $exportData = $stmt->fetchAll();
        
        if ($exportAction === 'excel') {
            exportToCSV($exportData, 'pledges_' . date('Y-m-d') . '.csv');
        } elseif ($exportAction === 'pdf') {
            exportToPDF($exportData, $filterStart, $filterEnd);
        }
    } else {
        $dateFilterError = "Invalid date format. Cannot export.";
    }
}

// Handle member search by name
if($searchType === 'name' && !empty($searchValue)) {
    $term = '%' . $searchValue . '%';
    $stmt = $pdo->prepare("SELECT ID, FirstName, LastName FROM members WHERE FirstName LIKE ? OR LastName LIKE ? ORDER BY FirstName LIMIT 20");
    $stmt->execute([$term, $term]);
    $searchResults = $stmt->fetchAll();
    if(empty($searchResults)) {
        $message = "No members found with that name.";
    }
}

// If a specific member ID is clicked (from search results)
if(isset($_GET['select_member'])) {
    $memberId = $_GET['select_member'];
    header("Location: assessment.php?member_id=" . urlencode($memberId));
    exit();
}

// If member ID is given directly (GET), fetch member details
if(isset($_GET['member_id']) && empty($_POST)) {
    $memberId = $_GET['member_id'];
    $stmt = $pdo->prepare("SELECT ID, FirstName, LastName FROM members WHERE ID = ?");
    $stmt->execute([$memberId]);
    $member = $stmt->fetch();
    if(!$member) $message = 'Member not found.';
}

// Handle receipt deletion
if(isset($_GET['delete_receipt_id'])) {
    $delete_id = intval($_GET['delete_receipt_id']);
    $stmt = $pdo->prepare("DELETE FROM payments WHERE id = ?");
    if($stmt->execute([$delete_id])) {
        header("Location: assessment.php?deleted=1");
        exit();
    } else {
        $delete_error = "Failed to delete receipt.";
    }
}

// Record a new payment – include the logged-in collector
if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['amount'])) {
    $amount = floatval($_POST['amount']);
    $notes = sanitizeInput($_POST['notes']);
    $receipt = generateReceiptNumber();
    $collected_by = $_SESSION['admin_name'] ?? 'Unknown';
    $memberId = $_POST['member_id'];
    $stmt = $pdo->prepare("INSERT INTO payments (member_id, amount, payment_date, receipt_number, notes, collected_by) VALUES (?, ?, CURDATE(), ?, ?, ?)");
    if($stmt->execute([$memberId, $amount, $receipt, $notes, $collected_by])) {
        $message = "Assessment recorded! Receipt: $receipt";
        $member = null;
        $memberId = '';
        $searchResults = [];
        $searchValue = '';
        header("Location: assessment.php?recorded=1");
        exit();
    } else {
        $message = "Error recording assessment.";
    }
}

// --- Payments list with date filtering ---
$payments = [];
$dateFilterError = $dateFilterError ?? '';

if($filterStart || $filterEnd) {
    $startValid = empty($filterStart) || strtotime($filterStart);
    $endValid = empty($filterEnd) || strtotime($filterEnd);
    if($startValid && $endValid) {
        $sql = "SELECT p.*, m.FirstName, m.LastName, m.ID as member_id 
                FROM payments p 
                JOIN members m ON p.member_id = m.ID 
                WHERE 1=1";
        $params = [];
        if($filterStart) {
            $sql .= " AND p.payment_date >= ?";
            $params[] = $filterStart;
        }
        if($filterEnd) {
            $sql .= " AND p.payment_date <= ?";
            $params[] = $filterEnd;
        }
        $sql .= " ORDER BY p.payment_date DESC, p.created_at DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $payments = $stmt->fetchAll();
        if(empty($payments)) {
            $dateFilterError = "No payments found for the selected date range.";
        }
    } else {
        $dateFilterError = "Invalid date format. Please use YYYY-MM-DD.";
    }
}

include 'includes/header.php';
?>
<style>
/* Text button style (same as other pages) */
.btn-text {
    background: none !important;
    border: none !important;
    padding: 0 !important;
    margin: 0 8px 0 0 !important;
    font-family: inherit !important;
    font-size: 0.9rem !important;
    font-weight: 500 !important;
    color: var(--gold, #C7A04B) !important;
    cursor: pointer !important;
    transition: color 0.2s, text-decoration 0.2s !important;
    text-decoration: none !important;
    display: inline-block !important;
}
.btn-text:hover {
    color: var(--gold-light, #DDB76C) !important;
    text-decoration: underline !important;
}
/* For form submit buttons */
button.btn-text {
    background: none !important;
    border: none !important;
    padding: 0 !important;
    margin: 0 !important;
    font-weight: 500 !important;
}
.table-container .btn-text {
    margin-right: 12px;
}
.member-select-list a {
    background: none !important;
    padding: 0 !important;
    color: var(--gold) !important;
}
.member-select-list a:hover {
    text-decoration: underline !important;
}
</style>

<section class="section">
    <div class="container">
        <div class="form-container" style="max-width:1100px;">
            <h2 class="section-title">Pledge Management (Finance)</h2>
            
            <?php if(isset($_GET['deleted'])): ?>
                <div class="alert alert-success">Receipt deleted successfully.</div>
            <?php endif; ?>
            <?php if(isset($_GET['recorded'])): ?>
                <div class="alert alert-success">Pledge recorded successfully!</div>
            <?php endif; ?>
            <?php if(isset($delete_error)): ?>
                <div class="alert alert-error"><?php echo $delete_error; ?></div>
            <?php endif; ?>
            
            <!-- Record new payment -->
            <div style="background:#f9f9f9; padding:20px; border-radius:12px; margin-bottom:40px;">
                <h3 style="color: var(--gold); margin-bottom:20px;">Record Pledge</h3>
                
                <!-- Search member form (by ID or Name) -->
                <form method="GET" action="assessment.php" style="margin-bottom:20px;">
                    <div style="display: flex; gap: 15px; flex-wrap: wrap; align-items: flex-end;">
                        <div class="form-group" style="flex:1;">
                            <label>Search by</label>
                            <select name="search_type" style="width:100%;">
                                <option value="id" <?php echo ($searchType == 'id') ? 'selected' : ''; ?>>Member ID</option>
                                <option value="name" <?php echo ($searchType == 'name') ? 'selected' : ''; ?>>Member Name</option>
                            </select>
                        </div>
                        <div class="form-group" style="flex:2;">
                            <label>Search value</label>
                            <input type="text" name="search_value" value="<?php echo htmlspecialchars($searchValue); ?>" required>
                        </div>
                        <div class="form-group">
                            <button type="submit" class="btn-text">Search</button>
                        </div>
                    </div>
                </form>
                
                <!-- Search results (when searching by name) -->
                <?php if($searchType === 'name' && !empty($searchValue)): ?>
                    <?php if(!empty($searchResults)): ?>
                        <div style="margin-top:10px;">
                            <strong>Select a member:</strong>
                            <ul style="list-style: none; margin-top:10px;" class="member-select-list">
                                <?php foreach($searchResults as $res): ?>
                                    <li style="margin-bottom:8px;">
                                        <a href="?select_member=<?php echo urlencode($res['ID']); ?>" class="btn-text">
                                            <?php echo htmlspecialchars($res['FirstName'] . ' ' . $res['LastName']); ?> (ID: <?php echo htmlspecialchars($res['ID']); ?>)
                                        </a>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-error">No members found with that name.</div>
                    <?php endif; ?>
                <?php endif; ?>
                
                <!-- Member selection result (by ID or after name click) -->
                <?php if($member): ?>
                    <div style="margin:20px 0; padding:15px; background:#fff; border-radius:8px;">
                        <strong>Member:</strong> <?php echo htmlspecialchars($member['FirstName'].' '.$member['LastName']); ?> (ID: <?php echo htmlspecialchars($member['ID']); ?>)
                    </div>
                    <form method="POST">
                        <input type="hidden" name="member_id" value="<?php echo htmlspecialchars($member['ID']); ?>">
                        <div class="form-group"><label>Amount (GHS)</label><input type="number" step="0.01" name="amount" required></div>
                        <div class="form-group"><label>Notes (optional)</label><textarea name="notes" rows="2"></textarea></div>
                        <button type="submit" class="btn-text">Submit Pledge</button>
                    </form>
                <?php elseif($searchType === 'id' && $searchValue !== '' && empty($member) && empty($searchResults)): ?>
                    <div class="alert alert-error">Member not found. Please check the ID or search by name.</div>
                <?php endif; ?>
            </div>

            <!-- View all payments with date filter -->
            <div>
                <h3 style="color: var(--gold); margin-bottom:20px;">View Pledges</h3>
                <form method="GET" action="assessment.php" style="display: flex; gap: 15px; flex-wrap: wrap; align-items: flex-end; margin-bottom: 20px;">
                    <div class="form-group" style="flex:1;">
                        <label>From Date</label>
                        <input type="date" name="start_date" value="<?php echo htmlspecialchars($filterStart); ?>">
                    </div>
                    <div class="form-group" style="flex:1;">
                        <label>To Date</label>
                        <input type="date" name="end_date" value="<?php echo htmlspecialchars($filterEnd); ?>">
                    </div>
                    <div class="form-group">
                        <button type="submit" class="btn-text">Filter</button>
                    </div>
                    <div class="form-group">
                        <a href="assessment.php" class="btn-text">Clear Filter</a>
                    </div>
                    <!-- Export buttons (only when filter applied and results exist) -->
                    <?php if(!empty($payments) && ($filterStart || $filterEnd)): ?>
                        <div class="form-group">
                            <a href="?start_date=<?php echo urlencode($filterStart); ?>&end_date=<?php echo urlencode($filterEnd); ?>&export=excel" class="btn-text">📊 Export to Excel</a>
                        </div>
                        <div class="form-group">
                            <a href="?start_date=<?php echo urlencode($filterStart); ?>&end_date=<?php echo urlencode($filterEnd); ?>&export=pdf" class="btn-text" target="_blank">🖨️ Export to PDF</a>
                        </div>
                    <?php endif; ?>
                </form>
                <?php if($dateFilterError): ?>
                    <div class="alert alert-error"><?php echo $dateFilterError; ?></div>
                <?php elseif($filterStart || $filterEnd): ?>
                    <?php if(!empty($payments)): ?>
                        <div class="table-container" style="overflow-x:auto;">
                            <table class="members-table" style="min-width:900px;">
                                <thead>
                                    <tr>
                                        <th>Receipt #</th>
                                        <th>Member ID</th>
                                        <th>Member Name</th>
                                        <th>Amount (GHS)</th>
                                        <th>Payment Date</th>
                                        <th>Collected By</th>
                                        <th>Receipt</th>
                                        <th>Delete</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($payments as $p): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($p['receipt_number']); ?></td>
                                        <td><?php echo htmlspecialchars($p['member_id']); ?></td>
                                        <td><?php echo htmlspecialchars($p['FirstName'].' '.$p['LastName']); ?></td>
                                        <td><?php echo number_format($p['amount'], 2); ?></td>
                                        <td><?php echo htmlspecialchars($p['payment_date']); ?></td>
                                        <td><?php echo htmlspecialchars($p['collected_by'] ?? '-'); ?></td>
                                        <td><a href="receipt.php?id=<?php echo $p['id']; ?>" target="_blank" class="btn-text">View</a></td>
                                        <td><a href="?delete_receipt_id=<?php echo $p['id']; ?>" class="btn-text" style="color:#c00;" onclick="return confirm('Permanently delete this receipt? This action cannot be undone.');">Delete</a></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-info">No payments found for the selected date range.</div>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="alert alert-info">Use the date filter above to view Pledges (by date range). Then click Export to Excel or PDF.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>
<?php include 'includes/footer.php'; ?>