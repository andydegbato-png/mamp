<?php
// manage_beneficiaries.php
require_once 'includes/config.php';
if(!isLoggedIn()) redirect('login.php');

$member_id = $_GET['member_id'] ?? '';
$message = '';
$beneficiaries = [];

if($member_id) {
    if(isset($_GET['delete_id'])) {
        $delStmt = $pdo->prepare("DELETE FROM beneficiaries WHERE id = ? AND member_id = ?");
        $delStmt->execute([$_GET['delete_id'], $member_id]);
        $message = "Beneficiary deleted.";
    }
    
    $stmt = $pdo->prepare("SELECT * FROM beneficiaries WHERE member_id = ?");
    $stmt->execute([$member_id]);
    $beneficiaries = $stmt->fetchAll();
    
    if($_SERVER['REQUEST_METHOD'] === 'POST') {
        $message = "Use the 'Add Member' page to update beneficiaries.";
    }
}
include 'includes/header.php';
?>
<style>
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
button.btn-text {
    background: none !important;
    border: none !important;
    padding: 0 !important;
    margin: 0 !important;
    font-weight: 500 !important;
}
</style>
<section class="section">
    <div class="container">
        <div class="form-container">
            <h2 class="section-title">Manage Beneficiaries</h2>
            <form method="GET">
                <div class="form-group"><label>Member ID</label><input type="text" name="member_id" value="<?php echo htmlspecialchars($member_id); ?>" required></div>
                <button type="submit" class="btn-text">Load Beneficiaries</button>
            </form>
            <?php if($message): ?><div class="alert alert-success"><?php echo $message; ?></div><?php endif; ?>
            <?php if($member_id && $beneficiaries): ?>
                <div class="table-container">
                    <table class="members-table">
                        <thead><tr><th>Name</th><th>Relationship</th><th>Percentage</th><th>Phone</th><th>Action</th></tr></thead>
                        <tbody>
                            <?php foreach($beneficiaries as $ben): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($ben['beneficiary_name']); ?></td>
                                <td><?php echo htmlspecialchars($ben['relationship']); ?></td>
                                <td><?php echo $ben['percentage'] ? $ben['percentage'].'%' : '-'; ?></td>
                                <td><?php echo htmlspecialchars($ben['phone']); ?></td>
                                <td><a href="?member_id=<?php echo urlencode($member_id); ?>&delete_id=<?php echo $ben['id']; ?>" class="btn-text" style="color:#c00;" onclick="return confirm('Delete this beneficiary?')">Delete</a></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <p><a href="add_member.php" class="btn-text">Add/Edit Full Member Info (including beneficiaries)</a></p>
            <?php elseif($member_id && empty($beneficiaries)): ?>
                <div class="alert alert-info">No beneficiaries for this member.</div>
            <?php endif; ?>
        </div>
    </div>
</section>
<?php include 'includes/footer.php'; ?>