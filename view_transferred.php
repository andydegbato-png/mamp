<?php
// view_transferred.php
require_once 'includes/config.php';
if(!isLoggedIn()) redirect('login.php');

// Optional: restrict access to finance/admin only
// if(!isset($_SESSION['admin_role']) || ($_SESSION['admin_role'] !== 'admin' && $_SESSION['admin_role'] !== 'finance')) {
//     die("Access denied.");
// }

$search = $_GET['search'] ?? '';
$transferred = [];

if($search) {
    $term = '%' . $search . '%';
    $stmt = $pdo->prepare("SELECT * FROM transferred WHERE FirstName LIKE ? OR LastName LIKE ? OR member_id LIKE ? ORDER BY date_transferred DESC");
    $stmt->execute([$term, $term, $term]);
} else {
    $stmt = $pdo->query("SELECT * FROM transferred ORDER BY date_transferred DESC");
}
$transferred = $stmt->fetchAll();

include 'includes/header.php';
?>
<section class="section">
    <div class="container">
        <div class="form-container" style="max-width:1100px;">
            <h2 class="section-title">Transferred Members</h2>
            
            <form method="GET" style="margin-bottom:20px;">
                <div style="display: flex; gap: 10px;">
                    <input type="text" name="search" placeholder="Search by name or ID" value="<?php echo htmlspecialchars($search); ?>" style="flex:1;">
                    <button type="submit" class="btn">Search</button>
                    <a href="view_transferred.php" class="btn" style="background:#666;">Reset</a>
                </div>
            </form>
            
            <?php if(empty($transferred)): ?>
                <div class="alert alert-info">No transferred members found.</div>
            <?php else: ?>
                <div class="table-container">
                    <table class="members-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Date Transferred</th>
                                <th>Marked By</th>
                                <th>Photo</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($transferred as $t): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($t['member_id']); ?></td>
                                <td><?php echo htmlspecialchars($t['FirstName'].' '.$t['LastName']); ?></td>
                                <td><?php echo date('Y-m-d', strtotime($t['date_transferred'])); ?></td>
                                <td><?php echo htmlspecialchars($t['marked_by']); ?></td>
                                <td>
                                    <?php if(!empty($t['Photo']) && file_exists($t['Photo'])): ?>
                                        <img src="<?php echo htmlspecialchars($t['Photo']); ?>" style="width:40px; height:40px; border-radius:50%; object-fit:cover;">
                                    <?php else: ?>
                                        <span>-</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>
<?php include 'includes/footer.php'; ?>