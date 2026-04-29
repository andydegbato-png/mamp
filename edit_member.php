<?php
// edit_member.php
require_once 'includes/config.php';
if(!isLoggedIn()) redirect('login.php');

function processDate($date) {
    if (empty($date)) return null;
    $timestamp = strtotime(str_replace('/', '-', $date));
    return ($timestamp !== false && $timestamp > 0) ? date('Y-m-d', $timestamp) : null;
}

$member_id = $_GET['id'] ?? '';
if(!$member_id) {
    header("Location: search_member.php");
    exit();
}

$success = '';
$error = '';
$member = null;
$beneficiaries = [];

$stmt = $pdo->prepare("SELECT * FROM members WHERE ID = ?");
$stmt->execute([$member_id]);
$member = $stmt->fetch();
if(!$member) {
    header("Location: search_member.php?error=notfound");
    exit();
}

$beneficiaryStmt = $pdo->prepare("SELECT * FROM beneficiaries WHERE member_id = ? ORDER BY id");
$beneficiaryStmt->execute([$member_id]);
$beneficiaries = $beneficiaryStmt->fetchAll();

$professions = [];
try {
    $stmt = $pdo->query("SELECT ProfessionID, ProfessionName FROM Professions ORDER BY ProfessionName");
    $professions = $stmt->fetchAll();
} catch(PDOException $e) {}

$groups = [];
try {
    $stmt = $pdo->query("SELECT GroupID, GroupName FROM MemberGroups ORDER BY GroupName");
    $groups = $stmt->fetchAll();
} catch(PDOException $e) {}

// Determine return URL for Cancel button (use HTTP_REFERER if available)
$return_url = 'search_member.php';
if(isset($_SERVER['HTTP_REFERER']) && strpos($_SERVER['HTTP_REFERER'], 'search_member.php') !== false) {
    $return_url = $_SERVER['HTTP_REFERER'];
}

if($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo->beginTransaction();
        
        // --- PHOTO HANDLING: keep existing unless new file uploaded ---
        $photo_path = $member['Photo']; // default = current photo (never lose it)
        
        if(isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
            $allowed = ['image/jpeg', 'image/png', 'image/gif'];
            $file_type = $_FILES['photo']['type'];
            if(in_array($file_type, $allowed)) {
                $max_size = 2 * 1024 * 1024;
                if($_FILES['photo']['size'] <= $max_size) {
                    $upload_dir = 'assets/uploads/';
                    if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);
                    $ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
                    $safe_member_id = preg_replace('/[^a-zA-Z0-9_-]/', '_', $member_id);
                    $new_name = $safe_member_id . '_' . time() . '.' . $ext;
                    $dest = $upload_dir . $new_name;
                    if(move_uploaded_file($_FILES['photo']['tmp_name'], $dest)) {
                        // Delete old photo if not default placeholder
                        if(!empty($member['Photo']) && file_exists($member['Photo']) && $member['Photo'] != 'assets/images/default-avatar.png') {
                            unlink($member['Photo']);
                        }
                        $photo_path = 'assets/uploads/' . $new_name;
                    } else {
                        $error .= "Failed to move uploaded file. ";
                    }
                } else {
                    $error .= "File too large (max 2MB). ";
                }
            } else {
                $error .= "Only JPG, PNG, GIF allowed. ";
            }
        } elseif(isset($_FILES['photo']) && $_FILES['photo']['error'] !== UPLOAD_ERR_NO_FILE) {
            $error .= "Upload error code: " . $_FILES['photo']['error'] . " ";
        }
        // ------------------------------------------------------------
        
        $dateOfBirth = processDate($_POST['DateOfBirth']);
        $memberDate = processDate($_POST['MemberDate']);
        $dateOfBaptism = processDate($_POST['DateOfBaptism']);
        $dateOfConfirmation = processDate($_POST['DateOfConfirmation']);
        
        $sql = "UPDATE members SET 
                Title = ?, MiddleName = ?, FirstName = ?, LastName = ?, MaidenName = ?,
                Sex = ?, DateOfBirth = ?, HomeTown = ?, MaritalStatus = ?, SpouseName = ?, SpouseHometown = ?,
                ProfessionID = ?, FathersName = ?, MothersName = ?, NextOfKin = ?, KinsNumber = ?,
                ResidentialAddressM = ?, PostAddress = ?, MobileNumberM = ?, EmailT = ?, TelephoneM = ?,
                MemberDate = ?, IsMember = ?, DateOfBaptism = ?, BaptismLocation = ?, PastorBaptism = ?,
                DateOfConfirmation = ?, LocationOfConfirmation = ?, PastorOfConfirmation = ?,
                GroupID = ?, PositionM = ?, EmploymentStatus = ?, Employer = ?, Photo = ?
                WHERE ID = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $_POST['Title'], $_POST['MiddleName'], $_POST['FirstName'], $_POST['LastName'], $_POST['MaidenName'],
            $_POST['Sex'], $dateOfBirth, $_POST['HomeTown'], $_POST['MaritalStatus'], $_POST['SpouseName'], $_POST['SpouseHometown'],
            empty($_POST['ProfessionID']) ? null : $_POST['ProfessionID'],
            $_POST['FathersName'], $_POST['MothersName'], $_POST['NextOfKin'], $_POST['KinsNumber'],
            $_POST['ResidentialAddressM'], $_POST['PostAddress'], $_POST['MobileNumberM'], $_POST['EmailT'], $_POST['TelephoneM'],
            $memberDate, $_POST['IsMember'], $dateOfBaptism, $_POST['BaptismLocation'], $_POST['PastorBaptism'],
            $dateOfConfirmation, $_POST['LocationOfConfirmation'], $_POST['PastorOfConfirmation'],
            empty($_POST['GroupID']) ? null : $_POST['GroupID'],
            $_POST['PositionM'], $_POST['EmploymentStatus'], $_POST['Employer'],
            $photo_path,  // preserves old photo if no upload
            $member_id
        ]);
        
        // Update beneficiaries
        $delStmt = $pdo->prepare("DELETE FROM beneficiaries WHERE member_id = ?");
        $delStmt->execute([$member_id]);
        for($i = 1; $i <= 4; $i++) {
            $beneficiary_name = trim($_POST["beneficiary_name_$i"] ?? '');
            if(!empty($beneficiary_name)) {
                $relationship = trim($_POST["relationship_$i"] ?? '');
                $percentage = !empty($_POST["percentage_$i"]) ? floatval($_POST["percentage_$i"]) : null;
                $phone = trim($_POST["beneficiary_phone_$i"] ?? '');
                $beneficiary_sql = "INSERT INTO beneficiaries (member_id, beneficiary_name, relationship, percentage, phone) VALUES (?, ?, ?, ?, ?)";
                $beneficiary_stmt = $pdo->prepare($beneficiary_sql);
                $beneficiary_stmt->execute([$member_id, $beneficiary_name, $relationship, $percentage, $phone]);
            }
        }
        
        $pdo->commit();
        $success = "Member and beneficiaries updated successfully!";
        // Refresh data
        $stmt = $pdo->prepare("SELECT * FROM members WHERE ID = ?");
        $stmt->execute([$member_id]);
        $member = $stmt->fetch();
        $beneficiaryStmt = $pdo->prepare("SELECT * FROM beneficiaries WHERE member_id = ? ORDER BY id");
        $beneficiaryStmt->execute([$member_id]);
        $beneficiaries = $beneficiaryStmt->fetchAll();
    } catch(Exception $e) {
        $pdo->rollBack();
        $error = 'Error: ' . $e->getMessage();
    }
}

include 'includes/header.php';
?>
<section class="section">
    <div class="container">
        <div class="form-container" style="max-width:950px;">
            <h2 class="section-title">Edit Member: <?php echo htmlspecialchars($member['FirstName'] . ' ' . $member['LastName']); ?></h2>
            <?php if($success): ?><div class="alert alert-success"><?php echo $success; ?></div><?php endif; ?>
            <?php if($error): ?><div class="alert alert-error"><?php echo $error; ?></div><?php endif; ?>
            
            <form method="POST" enctype="multipart/form-data">
                <div style="display:grid; grid-template-columns:repeat(auto-fit,minmax(250px,1fr)); gap:20px;">
                    <div class="form-group"><label>Member ID</label><input type="text" value="<?php echo htmlspecialchars($member['ID']); ?>" readonly style="background:#f5f5f5;"></div>
                    
                    <div class="form-group">
                        <label>Profile Photo</label>
                        <?php 
                        $currentPhoto = (!empty($member['Photo']) && file_exists($member['Photo'])) ? $member['Photo'] : 'assets/images/default-avatar.png';
                        ?>
                        <div><img src="<?php echo htmlspecialchars($currentPhoto); ?>" style="max-width:100px; border-radius:8px; margin-bottom:10px;" alt="Current Photo"></div>
                        <input type="file" name="photo" accept="image/jpeg,image/png,image/gif">
                        <small>Leave empty to keep current photo. Max 2MB, JPG/PNG/GIF</small>
                    </div>
                    
                    <!-- all other fields (unchanged) -->
                    <div class="form-group"><label>Title</label><select name="Title"><option <?php echo $member['Title']=='Mr'?'selected':''; ?>>Mr</option><option <?php echo $member['Title']=='Mrs'?'selected':''; ?>>Mrs</option><option <?php echo $member['Title']=='Ms'?'selected':''; ?>>Ms</option><option <?php echo $member['Title']=='Dr'?'selected':''; ?>>Dr</option><option <?php echo $member['Title']=='Rev'?'selected':''; ?>>Rev</option></select></div>
                    <div class="form-group"><label>First Name</label><input type="text" name="FirstName" value="<?php echo htmlspecialchars($member['FirstName']); ?>"></div>
                    <div class="form-group"><label>Middle Name</label><input type="text" name="MiddleName" value="<?php echo htmlspecialchars($member['MiddleName']); ?>"></div>
                    <div class="form-group"><label>Last Name</label><input type="text" name="LastName" value="<?php echo htmlspecialchars($member['LastName']); ?>"></div>
                    <div class="form-group"><label>Sex</label><select name="Sex" id="sexSelect"><option <?php echo $member['Sex']=='Male'?'selected':''; ?>>Male</option><option <?php echo $member['Sex']=='Female'?'selected':''; ?>>Female</option></select></div>
                    <div class="form-group" id="maidenNameGroup" style="<?php echo ($member['Sex']=='Female') ? 'display:block' : 'display:none'; ?>"><label>Maiden Name</label><input type="text" name="MaidenName" value="<?php echo htmlspecialchars($member['MaidenName']); ?>"></div>
                    
                    <div class="form-group"><label>Date of Birth</label><input type="date" name="DateOfBirth" value="<?php echo htmlspecialchars($member['DateOfBirth']); ?>"></div>
                    <div class="form-group"><label>Home Town</label><input type="text" name="HomeTown" value="<?php echo htmlspecialchars($member['HomeTown']); ?>"></div>
                    <div class="form-group"><label>Marital Status</label><select name="MaritalStatus"><option <?php echo $member['MaritalStatus']=='Single'?'selected':''; ?>>Single</option><option <?php echo $member['MaritalStatus']=='Married'?'selected':''; ?>>Married</option><option <?php echo $member['MaritalStatus']=='Divorced'?'selected':''; ?>>Divorced</option><option <?php echo $member['MaritalStatus']=='Widowed'?'selected':''; ?>>Widowed</option></select></div>
                    <div class="form-group"><label>Spouse Name</label><input type="text" name="SpouseName" value="<?php echo htmlspecialchars($member['SpouseName']); ?>"></div>
                    <div class="form-group"><label>Spouse Hometown</label><input type="text" name="SpouseHometown" value="<?php echo htmlspecialchars($member['SpouseHometown']); ?>"></div>
                    
                    <div class="form-group"><label>Profession</label><select name="ProfessionID"><option value="">-- Select --</option><?php foreach($professions as $p): ?><option value="<?php echo $p['ProfessionID']; ?>" <?php echo ($p['ProfessionID']==$member['ProfessionID'])?'selected':''; ?>><?php echo htmlspecialchars($p['ProfessionName']); ?></option><?php endforeach; ?></select></div>
                    
                    <div class="form-group"><label>Father's Name</label><input type="text" name="FathersName" value="<?php echo htmlspecialchars($member['FathersName']); ?>"></div>
                    <div class="form-group"><label>Mother's Name</label><input type="text" name="MothersName" value="<?php echo htmlspecialchars($member['MothersName']); ?>"></div>
                    <div class="form-group"><label>Next of Kin</label><input type="text" name="NextOfKin" value="<?php echo htmlspecialchars($member['NextOfKin']); ?>"></div>
                    <div class="form-group"><label>Kin's Number</label><input type="text" name="KinsNumber" value="<?php echo htmlspecialchars($member['KinsNumber']); ?>"></div>
                    <div class="form-group"><label>Residential Address</label><input type="text" name="ResidentialAddressM" value="<?php echo htmlspecialchars($member['ResidentialAddressM']); ?>"></div>
                    <div class="form-group"><label>Post Address</label><input type="text" name="PostAddress" value="<?php echo htmlspecialchars($member['PostAddress']); ?>"></div>
                    <div class="form-group"><label>Mobile Number</label><input type="text" name="MobileNumberM" value="<?php echo htmlspecialchars($member['MobileNumberM']); ?>"></div>
                    <div class="form-group"><label>Email</label><input type="email" name="EmailT" value="<?php echo htmlspecialchars($member['EmailT']); ?>"></div>
                    <div class="form-group"><label>Telephone</label><input type="text" name="TelephoneM" value="<?php echo htmlspecialchars($member['TelephoneM']); ?>"></div>
                    <div class="form-group"><label>Member Date</label><input type="date" name="MemberDate" value="<?php echo htmlspecialchars($member['MemberDate']); ?>"></div>
                    <div class="form-group"><label>Are you a Member?</label><select name="IsMember"><option <?php echo ($member['IsMember']=='Yes')?'selected':''; ?>>Yes</option><option <?php echo ($member['IsMember']=='No')?'selected':''; ?>>No</option></select></div>
                    <div class="form-group"><label>Date of Baptism</label><input type="date" name="DateOfBaptism" value="<?php echo htmlspecialchars($member['DateOfBaptism']); ?>"></div>
                    <div class="form-group"><label>Baptism Location</label><input type="text" name="BaptismLocation" value="<?php echo htmlspecialchars($member['BaptismLocation']); ?>"></div>
                    <div class="form-group"><label>Pastor (Baptism)</label><input type="text" name="PastorBaptism" value="<?php echo htmlspecialchars($member['PastorBaptism']); ?>"></div>
                    <div class="form-group"><label>Date of Confirmation</label><input type="date" name="DateOfConfirmation" value="<?php echo htmlspecialchars($member['DateOfConfirmation']); ?>"></div>
                    <div class="form-group"><label>Location of Confirmation</label><input type="text" name="LocationOfConfirmation" value="<?php echo htmlspecialchars($member['LocationOfConfirmation']); ?>"></div>
                    <div class="form-group"><label>Pastor (Confirmation)</label><input type="text" name="PastorOfConfirmation" value="<?php echo htmlspecialchars($member['PastorOfConfirmation']); ?>"></div>
                    
                    <div class="form-group"><label>Member Group</label><select name="GroupID"><option value="">-- Select --</option><?php foreach($groups as $g): ?><option value="<?php echo $g['GroupID']; ?>" <?php echo ($g['GroupID']==$member['GroupID'])?'selected':''; ?>><?php echo htmlspecialchars($g['GroupName']); ?></option><?php endforeach; ?></select></div>
                    <div class="form-group"><label>Position</label><input type="text" name="PositionM" value="<?php echo htmlspecialchars($member['PositionM']); ?>"></div>
                    <div class="form-group"><label>Employment Status</label><select name="EmploymentStatus"><option <?php echo $member['EmploymentStatus']=='Employed'?'selected':''; ?>>Employed</option><option <?php echo $member['EmploymentStatus']=='Unemployed'?'selected':''; ?>>Unemployed</option><option <?php echo $member['EmploymentStatus']=='Self-employed'?'selected':''; ?>>Self-employed</option><option <?php echo $member['EmploymentStatus']=='Retired'?'selected':''; ?>>Retired</option></select></div>
                    <div class="form-group"><label>Employer</label><input type="text" name="Employer" value="<?php echo htmlspecialchars($member['Employer']); ?>"></div>
                </div>
                
                <hr style="margin: 30px 0; border-color: var(--gold);">
                <h3 style="color: var(--gold); margin-bottom: 20px;">Beneficiaries (Max 4)</h3>
                <div id="beneficiariesContainer">
                    <?php for($i = 1; $i <= 4; $i++): $ben = $beneficiaries[$i-1] ?? null; ?>
                        <div class="beneficiary-block" style="border:1px solid #eee; padding:15px; margin-bottom:15px; border-radius:8px;">
                            <h4>Beneficiary <?php echo $i; ?></h4>
                            <div style="display:grid; grid-template-columns:repeat(auto-fit,minmax(200px,1fr)); gap:15px;">
                                <div class="form-group"><label>Full Name</label><input type="text" name="beneficiary_name_<?php echo $i; ?>" value="<?php echo $ben ? htmlspecialchars($ben['beneficiary_name']) : ''; ?>"></div>
                                <div class="form-group"><label>Relationship</label><input type="text" name="relationship_<?php echo $i; ?>" value="<?php echo $ben ? htmlspecialchars($ben['relationship']) : ''; ?>" placeholder="e.g., Spouse, Child"></div>
                                <div class="form-group"><label>Percentage (%)</label><input type="number" step="0.01" name="percentage_<?php echo $i; ?>" value="<?php echo $ben ? htmlspecialchars($ben['percentage']) : ''; ?>"></div>
                                <div class="form-group"><label>Phone Number</label><input type="text" name="beneficiary_phone_<?php echo $i; ?>" value="<?php echo $ben ? htmlspecialchars($ben['phone']) : ''; ?>"></div>
                            </div>
                        </div>
                    <?php endfor; ?>
                </div>
                
                <div style="margin-top: 20px;">
                    <button type="submit" class="btn">Save All Changes</button>
                    <a href="<?php echo htmlspecialchars($return_url); ?>" class="btn" style="background: #666; margin-left: 10px;">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</section>

<script>
document.getElementById('sexSelect').addEventListener('change', function() {
    const maidenGroup = document.getElementById('maidenNameGroup');
    if(this.value === 'Female') {
        maidenGroup.style.display = 'block';
    } else {
        maidenGroup.style.display = 'none';
        const maidenInput = maidenGroup.querySelector('input');
        if(maidenInput) maidenInput.value = '';
    }
});
</script>
<?php include 'includes/footer.php'; ?>