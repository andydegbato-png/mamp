<?php
// search_member.php
require_once 'includes/config.php';
if(!isLoggedIn()) redirect('login.php');

// ------------------------------------------------------------------
// FIX for "picture disappears after cancel" – this requires changes in edit_member.php:
// In edit_member.php, when handling the cancel button, do NOT delete the uploaded file.
// Also, ensure that the photo field is not overwritten with empty value on cancel.
// In your edit form processing, only update the Photo column if a new file is uploaded,
// otherwise keep the existing value. See comments in the edit section below.
// ------------------------------------------------------------------

// --- Export helper functions (unchanged) ---
function exportToCSV($data, $filename) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    $output = fopen('php://output', 'w');
    fwrite($output, "\xEF\xBB\xBF");
    fputcsv($output, ['Photo URL', 'ID', 'Full Name', 'Mobile', 'Email', 'Member Status', 'Group']);
    foreach ($data as $row) {
        fputcsv($output, [
            $row['Photo'] ?? '',
            $row['ID'],
            $row['FirstName'] . ' ' . $row['LastName'],
            $row['MobileNumberM'],
            $row['EmailT'],
            $row['IsMember'],
            $row['GroupName'] ?? ''
        ]);
    }
    fclose($output);
    exit();
}

function exportToPDF($data, $searchType, $searchValue) {
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <title>Member Search Results</title>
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
        <h2>Member Search Results</h2>
        <h3>Search by: <?php echo ucfirst($searchType) . ' = ' . htmlspecialchars($searchValue); ?></h3>
        <table>
            <thead><tr><th>ID</th><th>Full Name</th><th>Mobile</th><th>Email</th><th>Status</th><th>Group</th></tr></thead>
            <tbody>
                <?php foreach($data as $row): ?>
                <tr>
                    <td><?php echo htmlspecialchars($row['ID']); ?></td>
                    <td><?php echo htmlspecialchars($row['FirstName'].' '.$row['LastName']); ?></td>
                    <td><?php echo htmlspecialchars($row['MobileNumberM']); ?></td>
                    <td><?php echo htmlspecialchars($row['EmailT']); ?></td>
                    <td><?php echo htmlspecialchars($row['IsMember']); ?></td>
                    <td><?php echo htmlspecialchars($row['GroupName'] ?? ''); ?></td>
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

// Handle member deletion
if(isset($_GET['delete_id'])) {
    $deleteId = $_GET['delete_id'];
    try {
        $stmt = $pdo->prepare("SELECT Photo FROM members WHERE ID = ?");
        $stmt->execute([$deleteId]);
        $member = $stmt->fetch();
        if($member && !empty($member['Photo'])) {
            if(file_exists($member['Photo'])) unlink($member['Photo']);
        }
        $stmt = $pdo->prepare("DELETE FROM beneficiaries WHERE member_id = ?");
        $stmt->execute([$deleteId]);
        $stmt = $pdo->prepare("DELETE FROM members WHERE ID = ?");
        $stmt->execute([$deleteId]);
        header("Location: search_member.php?deleted=1");
        exit();
    } catch(Exception $e) {
        $deleteError = "Error deleting member: " . $e->getMessage();
    }
}

$deleteSuccessMsg = isset($_GET['deleted']) ? "Member deleted successfully." : '';
$searchType = $_GET['type'] ?? 'name';
$searchValue = $_GET['search'] ?? '';
$selectedMember = null;
$beneficiaries = [];
$showResults = false;
$results = [];

// Preload groups for dropdown
$groups = [];
try {
    $stmt = $pdo->query("SELECT GroupID, GroupName FROM MemberGroups ORDER BY GroupName");
    $groups = $stmt->fetchAll();
} catch(PDOException $e) {}

// --- Check for export request BEFORE displaying HTML ---
$exportAction = $_GET['export'] ?? '';
if ($exportAction && isset($_GET['search']) && !empty($_GET['search'])) {
    // Re-run the search query to get the same data
    $searchTerm = '%' . $searchValue . '%';
    if($searchType == 'id') {
        $stmt = $pdo->prepare("SELECT ID, FirstName, LastName, Photo, MobileNumberM, EmailT, IsMember FROM members WHERE ID LIKE ?");
        $stmt->execute([$searchTerm]);
    } 
    elseif($searchType == 'name') {
        $stmt = $pdo->prepare("SELECT ID, FirstName, LastName, Photo, MobileNumberM, EmailT, IsMember FROM members WHERE FirstName LIKE ? OR LastName LIKE ? OR CONCAT(FirstName, ' ', LastName) LIKE ?");
        $term = '%' . $searchValue . '%';
        $stmt->execute([$term, $term, $term]);
    }
    elseif($searchType == 'dob') {
        $stmt = $pdo->prepare("SELECT ID, FirstName, LastName, Photo, MobileNumberM, EmailT, IsMember FROM members WHERE DateOfBirth = ?");
        $stmt->execute([$searchValue]);
    }
    elseif($searchType == 'group') {
        $stmt = $pdo->prepare("SELECT m.ID, m.FirstName, m.LastName, m.Photo, m.MobileNumberM, m.EmailT, m.IsMember, g.GroupName 
                               FROM members m 
                               LEFT JOIN MemberGroups g ON m.GroupID = g.GroupID 
                               WHERE m.GroupID = ?");
        $stmt->execute([$searchValue]);
    }
    elseif($searchType == 'birthday') {
        $dateObj = DateTime::createFromFormat('Y-m-d', $searchValue);
        if($dateObj) {
            $month = $dateObj->format('m');
            $day = $dateObj->format('d');
            $stmt = $pdo->prepare("SELECT ID, FirstName, LastName, Photo, DateOfBirth, MobileNumberM, EmailT, IsMember FROM members WHERE MONTH(DateOfBirth) = ? AND DAY(DateOfBirth) = ?");
            $stmt->execute([$month, $day]);
        } else {
            $results = [];
            $stmt = null;
        }
    }
    if(isset($stmt) && $stmt !== null) {
        $exportData = $stmt->fetchAll();
        if ($exportAction === 'excel') {
            exportToCSV($exportData, 'members_' . date('Y-m-d') . '.csv');
        } elseif ($exportAction === 'pdf') {
            exportToPDF($exportData, $searchType, $searchValue);
        }
    } else {
        header("Location: search_member.php?search=" . urlencode($searchValue) . "&type=" . urlencode($searchType));
        exit();
    }
}

// View member details
if(isset($_GET['view_id'])) {
    $viewId = $_GET['view_id'];
    $stmt = $pdo->prepare("SELECT * FROM members WHERE ID = ?");
    $stmt->execute([$viewId]);
    $selectedMember = $stmt->fetch();
    if($selectedMember) {
        $beneficiaryStmt = $pdo->prepare("SELECT * FROM beneficiaries WHERE member_id = ?");
        $beneficiaryStmt->execute([$viewId]);
        $beneficiaries = $beneficiaryStmt->fetchAll();
    }
} 
// Search
elseif($searchValue !== '') {
    $showResults = true;
    $results = [];
    
    if($searchType == 'id') {
        $stmt = $pdo->prepare("SELECT ID, FirstName, LastName, Photo, MobileNumberM, EmailT, IsMember FROM members WHERE ID LIKE ?");
        $stmt->execute(['%' . $searchValue . '%']);
    } 
    elseif($searchType == 'name') {
        $stmt = $pdo->prepare("SELECT ID, FirstName, LastName, Photo, MobileNumberM, EmailT, IsMember FROM members WHERE FirstName LIKE ? OR LastName LIKE ? OR CONCAT(FirstName, ' ', LastName) LIKE ?");
        $term = '%' . $searchValue . '%';
        $stmt->execute([$term, $term, $term]);
    }
    elseif($searchType == 'dob') {
        $stmt = $pdo->prepare("SELECT ID, FirstName, LastName, Photo, MobileNumberM, EmailT, IsMember FROM members WHERE DateOfBirth = ?");
        $stmt->execute([$searchValue]);
    }
    elseif($searchType == 'group') {
        $stmt = $pdo->prepare("SELECT m.ID, m.FirstName, m.LastName, m.Photo, m.MobileNumberM, m.EmailT, m.IsMember, g.GroupName 
                               FROM members m 
                               LEFT JOIN MemberGroups g ON m.GroupID = g.GroupID 
                               WHERE m.GroupID = ?");
        $stmt->execute([$searchValue]);
    }
    elseif($searchType == 'birthday') {
        $dateObj = DateTime::createFromFormat('Y-m-d', $searchValue);
        if($dateObj) {
            $month = $dateObj->format('m');
            $day = $dateObj->format('d');
            $stmt = $pdo->prepare("SELECT ID, FirstName, LastName, Photo, DateOfBirth, MobileNumberM, EmailT, IsMember FROM members WHERE MONTH(DateOfBirth) = ? AND DAY(DateOfBirth) = ?");
            $stmt->execute([$month, $day]);
        } else {
            $results = [];
            $stmt = null;
        }
    }
    
    if(isset($stmt) && $stmt !== null) {
        $results = $stmt->fetchAll();
    }
}

include 'includes/header.php';
?>
<style>
/* Text button style (used for all action links) */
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
.table-container .btn-text {
    margin-right: 12px;
}
.event-actions .btn-text {
    margin-right: 12px;
}
/* Back button styling */
.back-link {
    display: inline-block;
    margin-bottom: 20px;
    font-size: 0.95rem;
}
</style>

<section class="section">
    <div class="container">
        <div class="form-container" style="max-width:1100px;">
            <h2 class="section-title">Search Member</h2>
            <?php if($deleteSuccessMsg): ?>
                <div class="alert alert-success"><?php echo $deleteSuccessMsg; ?></div>
            <?php endif; ?>
            <?php if(isset($_GET['deceased'])): ?>
                <div class="alert alert-success">Member marked as deceased and moved to deceased records.</div>
            <?php endif; ?>
            <?php if(isset($_GET['transferred'])): ?>
                <div class="alert alert-success">Member marked as transferred and moved to transferred records.</div>
            <?php endif; ?>
            
            <form method="GET" id="searchForm" style="margin-bottom:20px;">
                <div style="display: flex; flex-wrap: wrap; gap: 15px; align-items: flex-end;">
                    <div class="form-group" style="flex:2;">
                        <label>Search by</label>
                        <select name="type" id="searchType" style="width:100%;">
                            <option value="name" <?php echo ($searchType == 'name') ? 'selected' : ''; ?>>Name</option>
                            <option value="id" <?php echo ($searchType == 'id') ? 'selected' : ''; ?>>Member ID</option>
                            <option value="dob" <?php echo ($searchType == 'dob') ? 'selected' : ''; ?>>Date of Birth (exact)</option>
                            <option value="birthday" <?php echo ($searchType == 'birthday') ? 'selected' : ''; ?>>Birthday (any year)</option>
                            <option value="group" <?php echo ($searchType == 'group') ? 'selected' : ''; ?>>Member Group</option>
                        </select>
                    </div>
                    <div class="form-group" style="flex:3;">
                        <div id="inputContainer"></div>
                    </div>
                    <div class="form-group">
                        <button type="submit" class="btn-text">Search</button>
                    </div>
                    <?php if($selectedMember): ?>
                        <div class="form-group">
                            <a href="search_member.php" class="btn-text">New Search</a>
                        </div>
                    <?php endif; ?>
                    <?php if(!empty($results) && !$selectedMember): ?>
                        <div class="form-group">
                            <a href="?<?php echo http_build_query(array_merge($_GET, ['export' => 'excel'])); ?>" class="btn-text">📊 Export to Excel</a>
                        </div>
                        <div class="form-group">
                            <a href="?<?php echo http_build_query(array_merge($_GET, ['export' => 'pdf'])); ?>" class="btn-text" target="_blank">🖨️ Export to PDF</a>
                        </div>
                    <?php endif; ?>
                </div>
            </form>
            
            <?php if($showResults): ?>
                <?php if(!empty($results)): ?>
                    <div class="table-container" style="overflow-x:auto;">
                        <table class="members-table" style="min-width:800px;">
                            <thead>
                                <tr>
                                    <th>Photo</th>
                                    <th>ID</th>
                                    <th>Name</th>
                                    <th>Mobile</th>
                                    <th>Email</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                    <th>Deceased</th>
                                    <th>Transferred</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($results as $row): ?>
                                <tr>
                                    <td style="text-align:center;">
                                        <?php 
                                        $photoPath = !empty($row['Photo']) ? $row['Photo'] : '';
                                        $photoExists = $photoPath && file_exists($photoPath);
                                        if($photoExists): ?>
                                            <img src="<?php echo htmlspecialchars($photoPath); ?>" style="width:50px; height:50px; object-fit:cover; border-radius:50%;" alt="Photo">
                                        <?php else: ?>
                                            <img src="assets/images/default-avatar.png" style="width:50px; height:50px; border-radius:50%;" alt="No Photo" onerror="this.src='https://via.placeholder.com/50?text=No+Img';">
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($row['ID']); ?></td>
                                    <td><a href="?view_id=<?php echo urlencode($row['ID']); ?>&type=<?php echo urlencode($searchType); ?>&search=<?php echo urlencode($searchValue); ?>" class="name-link"><?php echo htmlspecialchars($row['FirstName'].' '.$row['LastName']); ?></a></td>
                                    <td><?php echo htmlspecialchars($row['MobileNumberM']); ?></td>
                                    <td><?php echo htmlspecialchars($row['EmailT']); ?></td>
                                    <td><?php echo htmlspecialchars($row['IsMember']); ?></td>
                                    <td style="display: flex; gap: 8px; flex-wrap: wrap;">
                                        <a href="edit_member.php?id=<?php echo urlencode($row['ID']); ?>" class="btn-text">Edit</a>
                                        <a href="?delete_id=<?php echo urlencode($row['ID']); ?>" class="btn-text" style="color:#c00;" onclick="return confirm('Delete this member permanently?');">Delete</a>
                                    </td>
                                    <td style="text-align:center;">
                                        <a href="mark_deceased.php?id=<?php echo urlencode($row['ID']); ?>" class="btn-text" onclick="return confirm('Mark this member as deceased? This will move them to deceased records and remove from active members.');">Deceased</a>
                                    </td>
                                    <td style="text-align:center;">
                                        <a href="mark_transferred.php?id=<?php echo urlencode($row['ID']); ?>" class="btn-text" onclick="return confirm('Mark this member as transferred? This will move them to transferred records and remove from active members.');">🚚 Transferred</a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php elseif($searchValue !== ''): ?>
                    <div class="alert alert-error">No members found.</div>
                <?php endif; ?>
            <?php endif; ?>
            
            <?php if($selectedMember): ?>
                <!-- Back to Search Results link (only if a search was performed) -->
                <?php if(!empty($searchValue) || !empty($_GET['type'])): ?>
                    <div class="back-link">
                        <a href="search_member.php?type=<?php echo urlencode($searchType); ?>&search=<?php echo urlencode($searchValue); ?>" class="btn-text" style="font-size:1rem;">← Back to Search Results</a>
                    </div>
                <?php endif; ?>
                
                <hr style="margin: 30px 0;">
                <h3>Member Details</h3>
                <div style="display:grid; grid-template-columns:repeat(auto-fit,minmax(250px,1fr)); gap:15px; margin-top:20px;">
                    <?php 
                    $photoPath = !empty($selectedMember['Photo']) ? $selectedMember['Photo'] : '';
                    $photoExists = $photoPath && file_exists($photoPath);
                    if($photoExists): ?>
                    <div><strong>Photo:</strong><br><img src="<?php echo htmlspecialchars($photoPath); ?>" style="max-width:150px; border-radius:8px;" alt="Member Photo"></div>
                    <?php else: ?>
                    <div><strong>Photo:</strong><br><img src="assets/images/default-avatar.png" style="max-width:150px; border-radius:8px;" alt="No Photo"></div>
                    <?php endif; ?>
                    <div><strong>ID:</strong> <?php echo htmlspecialchars($selectedMember['ID']); ?></div>
                    <div><strong>Full Name:</strong> <?php echo htmlspecialchars($selectedMember['Title'] . ' ' . $selectedMember['FirstName'] . ' ' . $selectedMember['LastName']); ?></div>
                    <div><strong>Date of Birth:</strong> <?php echo htmlspecialchars($selectedMember['DateOfBirth']); ?></div>
                    <div><strong>Mobile:</strong> <?php echo htmlspecialchars($selectedMember['MobileNumberM']); ?></div>
                    <div><strong>Email:</strong> <?php echo htmlspecialchars($selectedMember['EmailT']); ?></div>
                    <div><strong>Residential Address:</strong> <?php echo htmlspecialchars($selectedMember['ResidentialAddressM']); ?></div>
                    <div><strong>Member Since:</strong> <?php echo htmlspecialchars($selectedMember['MemberDate']); ?></div>
                </div>
                
                <?php if($beneficiaries): ?>
                    <h3 style="margin-top:30px;">Beneficiaries</h3>
                    <div class="table-container">
                        <table>
                            <thead><tr><th>Name</th><th>Relationship</th><th>Percentage</th><th>Phone</th></tr></thead>
                            <tbody>
                                <?php foreach($beneficiaries as $ben): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($ben['beneficiary_name']); ?></td>
                                    <td><?php echo htmlspecialchars($ben['relationship']); ?></td>
                                    <td><?php echo $ben['percentage'] ? $ben['percentage'].'%' : '-'; ?></td>
                                    <td><?php echo htmlspecialchars($ben['phone']); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="alert alert-info" style="margin-top:20px;">No beneficiaries recorded for this member.</div>
                <?php endif; ?>
                <div style="margin-top:20px; display: flex; gap: 15px; flex-wrap: wrap;">
                    <a href="edit_member.php?id=<?php echo urlencode($selectedMember['ID']); ?>" class="btn-text">✏️ Edit Member</a>
                    <a href="?delete_id=<?php echo urlencode($selectedMember['ID']); ?>" class="btn-text" style="color:#c00;" onclick="return confirm('Delete this member permanently?');">🗑️ Delete Member</a>
                    <a href="mark_deceased.php?id=<?php echo urlencode($selectedMember['ID']); ?>" class="btn-text" onclick="return confirm('Mark this member as deceased? This will move them to deceased records.');">Deceased</a>
                    <a href="mark_transferred.php?id=<?php echo urlencode($selectedMember['ID']); ?>" class="btn-text" onclick="return confirm('Mark this member as transferred? This will move them to transferred records.');">🚚 Mark as Transferred</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<script>
const groups = <?php echo json_encode($groups); ?>;
function updateInputField() {
    const searchType = document.getElementById('searchType').value;
    const container = document.getElementById('inputContainer');
    const currentValue = "<?php echo htmlspecialchars($searchValue); ?>";
    
    let inputHtml = '';
    if (searchType === 'dob') {
        inputHtml = '<input type="date" name="search" value="' + currentValue + '" required>';
    } else if (searchType === 'birthday') {
        inputHtml = '<input type="date" name="search" value="' + currentValue + '" required><small>Pick any date – matches month/day</small>';
    } else if (searchType === 'group') {
        inputHtml = '<select name="search" required><option value="">-- Select Group --</option>';
        groups.forEach(group => {
            const selected = (group.GroupID == currentValue) ? 'selected' : '';
            inputHtml += `<option value="${group.GroupID}" ${selected}>${escapeHtml(group.GroupName)}</option>`;
        });
        inputHtml += '</select>';
    } else {
        inputHtml = '<input type="text" name="search" placeholder="Enter search value" value="' + currentValue + '" required>';
    }
    container.innerHTML = inputHtml;
}
function escapeHtml(str) {
    if (!str) return '';
    return str.replace(/[&<>]/g, function(m) {
        if (m === '&') return '&amp;';
        if (m === '<') return '&lt;';
        if (m === '>') return '&gt;';
        return m;
    });
}
document.getElementById('searchType').addEventListener('change', updateInputField);
updateInputField();
</script>

<?php include 'includes/footer.php'; ?>