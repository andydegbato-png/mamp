<?php
// add_member.php
function processDate($date) {
    if (empty($date)) {
        return null;
    }
    // Convert common formats (DD-MM-YYYY, MM/DD/YYYY, etc.) to timestamp
    $timestamp = strtotime(str_replace('/', '-', $date));
    if ($timestamp !== false && $timestamp > 0) {
        return date('Y-m-d', $timestamp);
    }
    return null;
}

require_once 'includes/config.php';
if(!isLoggedIn()) redirect('login.php');

$success = '';
$error = '';
$generated_id = '';

function generateNextMemberID($pdo) {
    $year = date('Y');
    $prefix = "EPCGM/{$year}/";
    $stmt = $pdo->prepare("SELECT ID FROM members WHERE ID LIKE ? ORDER BY ID DESC LIMIT 1");
    $stmt->execute([$prefix . '%']);
    $last = $stmt->fetchColumn();
    if ($last) {
        $parts = explode('/', $last);
        $lastNum = intval(end($parts));
        $nextNum = $lastNum + 1;
    } else {
        $nextNum = 1;
    }
    $newNumber = str_pad($nextNum, 3, '0', STR_PAD_LEFT);
    return $prefix . $newNumber;
}

$generated_id = generateNextMemberID($pdo);

$professions = [];
try {
    $stmt = $pdo->query("SELECT ProfessionID, ProfessionName FROM Professions ORDER BY ProfessionName");
    $professions = $stmt->fetchAll();
} catch (PDOException $e) {
    $error .= "Warning: Could not load professions list. ";
}

$groups = [];
try {
    $stmt = $pdo->query("SELECT GroupID, GroupName FROM MemberGroups ORDER BY GroupName");
    $groups = $stmt->fetchAll();
} catch (PDOException $e) {
    $error .= "Warning: Could not load groups list. ";
}

if($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo->beginTransaction();
        
        $member_id = $_POST['generated_id'];
        $photo_path = null;
 // Handle file upload – store relative path
// Handle file upload – store relative path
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
                $photo_path = 'assets/uploads/' . $new_name;   // ✅ relative URL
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
        // ---- DATE PROCESSING (empty → NULL, any valid format → YYYY-MM-DD) ----
        $dateOfBirth      = processDate($_POST['DateOfBirth']);
        $memberDate       = processDate($_POST['MemberDate']);
        $dateOfBaptism    = processDate($_POST['DateOfBaptism']);
        $dateOfConfirmation = processDate($_POST['DateOfConfirmation']);
        
        $sql = "INSERT INTO members (ID, Title, MiddleName, FirstName, LastName, MaidenName, Sex, DateOfBirth, HomeTown, MaritalStatus, SpouseName, SpouseHometown, ProfessionID, FathersName, MothersName, NextOfKin, KinsNumber, ResidentialAddressM, PostAddress, MobileNumberM, EmailT, TelephoneM, MemberDate, IsMember, DateOfBaptism, BaptismLocation, PastorBaptism, DateOfConfirmation, LocationOfConfirmation, PastorOfConfirmation, GroupID, PositionM, EmploymentStatus, Employer, Photo) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $member_id, $_POST['Title'], $_POST['MiddleName'], $_POST['FirstName'], $_POST['LastName'], $_POST['MaidenName'],
            $_POST['Sex'], $dateOfBirth, $_POST['HomeTown'], $_POST['MaritalStatus'], $_POST['SpouseName'], $_POST['SpouseHometown'],
            $_POST['ProfessionID'], $_POST['FathersName'], $_POST['MothersName'], $_POST['NextOfKin'], $_POST['KinsNumber'],
            $_POST['ResidentialAddressM'], $_POST['PostAddress'], $_POST['MobileNumberM'], $_POST['EmailT'], $_POST['TelephoneM'],
            $memberDate, $_POST['IsMember'], $dateOfBaptism, $_POST['BaptismLocation'], $_POST['PastorBaptism'],
            $dateOfConfirmation, $_POST['LocationOfConfirmation'], $_POST['PastorOfConfirmation'],
            !empty($_POST['GroupID']) ? $_POST['GroupID'] : null,
            $_POST['PositionM'], $_POST['EmploymentStatus'], $_POST['Employer'],
            $photo_path
        ]);
        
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
        $success = "Member added successfully! ID: $member_id" . ($photo_path ? " Photo uploaded." : "");
        $generated_id = generateNextMemberID($pdo);
    } catch(Exception $e) {
        $pdo->rollBack();
        $error = 'Error: ' . $e->getMessage();
    }
}

include 'includes/header.php';
?>
<!-- HTML form (unchanged) -->
<section class="section">
    <div class="container">
        <div class="form-container" style="max-width:900px;">
            <h2 class="section-title">Add New Member</h2>
            <?php if($success): ?><div class="alert alert-success"><?php echo $success; ?></div><?php endif; ?>
            <?php if($error): ?><div class="alert alert-error"><?php echo $error; ?></div><?php endif; ?>
            <form method="POST" enctype="multipart/form-data">
                <div style="display:grid; grid-template-columns:repeat(auto-fit,minmax(250px,1fr)); gap:20px;">
                    
                    <!-- Auto-generated Member ID -->
                    <div class="form-group">
                        <label>Member ID (Auto-generated)</label>
                        <input type="text" name="generated_id" value="<?php echo htmlspecialchars($generated_id); ?>" readonly style="background:#f5f5f5; cursor:not-allowed;">
                        <small>Format: EPCGM/YYYY/XXX (auto increments)</small>
                    </div>
                    
                    <!-- Profile Photo Upload -->
                    <div class="form-group">
                        <label>Profile Photo</label>
                        <input type="file" name="photo" accept="image/jpeg,image/png,image/gif">
                        <small>Max 2MB, JPG/PNG/GIF</small>
                    </div>
                    
                    <div class="form-group"><label>Title</label><select name="Title"><option>Mr</option><option>Mrs</option><option>Ms</option><option>Dr</option><option>Rev</option></select></div>
                    <div class="form-group"><label>First Name</label><input type="text" name="FirstName"></div>
                    <div class="form-group"><label>Middle Name</label><input type="text" name="MiddleName"></div>
                    <div class="form-group"><label>Last Name</label><input type="text" name="LastName"></div>
                    
                    <!-- Sex field (before Maiden Name) -->
                    <div class="form-group">
                        <label>Sex</label>
                        <select name="Sex" id="sexSelect">
                            <option value="Male">Male</option>
                            <option value="Female">Female</option>
                        </select>
                    </div>
                    
                    <!-- Maiden Name (conditionally shown) -->
                    <div class="form-group" id="maidenNameGroup" style="display:none;">
                        <label>Maiden Name</label>
                        <input type="text" name="MaidenName">
                    </div>
                    
                    <div class="form-group"><label>Date of Birth</label><input type="date" name="DateOfBirth"></div>
                    <div class="form-group"><label>Home Town</label><input type="text" name="HomeTown"></div>
                    <div class="form-group"><label>Marital Status</label><select name="MaritalStatus"><option>Single</option><option>Married</option><option>Divorced</option><option>Widowed</option></select></div>
                    <div class="form-group"><label>Spouse Name</label><input type="text" name="SpouseName"></div>
                    <div class="form-group"><label>Spouse Hometown</label><input type="text" name="SpouseHometown"></div>
                    
                    <!-- Profession dropdown -->
                    <div class="form-group">
                        <label>Profession</label>
                        <select name="ProfessionID">
                            <option value="">-- Select Profession --</option>
                            <?php foreach($professions as $prof): ?>
                                <option value="<?php echo htmlspecialchars($prof['ProfessionID']); ?>"><?php echo htmlspecialchars($prof['ProfessionName']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group"><label>Father's Name</label><input type="text" name="FathersName"></div>
                    <div class="form-group"><label>Mother's Name</label><input type="text" name="MothersName"></div>
                    <div class="form-group"><label>Next of Kin</label><input type="text" name="NextOfKin"></div>
                    <div class="form-group"><label>Kin's Number</label><input type="text" name="KinsNumber"></div>
                    <div class="form-group"><label>Residential Address</label><input type="text" name="ResidentialAddressM"></div>
                    <div class="form-group"><label>Post Address</label><input type="text" name="PostAddress"></div>
                    <div class="form-group"><label>Mobile Number</label><input type="text" name="MobileNumberM"></div>
                    <div class="form-group"><label>Email</label><input type="email" name="EmailT"></div>
                    <div class="form-group"><label>Telephone</label><input type="text" name="TelephoneM"></div>
                    <div class="form-group"><label>Membership Date</label><input type="date" name="MemberDate"></div>
                    <div class="form-group"><label>Are you a Member?</label><select name="IsMember"><option>Yes</option><option>No</option></select></div>
                    <div class="form-group"><label>Date of Baptism</label><input type="date" name="DateOfBaptism"></div>
                    <div class="form-group"><label>Baptism Location</label><input type="text" name="BaptismLocation"></div>
                    <div class="form-group"><label>Pastor (Baptism)</label><input type="text" name="PastorBaptism"></div>
                    <div class="form-group"><label>Date of Confirmation</label><input type="date" name="DateOfConfirmation"></div>
                    <div class="form-group"><label>Location of Confirmation</label><input type="text" name="LocationOfConfirmation"></div>
                    <div class="form-group"><label>Pastor (Confirmation)</label><input type="text" name="PastorOfConfirmation"></div>
                    
                    <!-- Member Group dropdown -->
                    <div class="form-group">
                        <label>Member's Group</label>
                        <select name="GroupID">
                            <option value="">-- Select Group --</option>
                            <?php foreach($groups as $group): ?>
                                <option value="<?php echo htmlspecialchars($group['GroupID']); ?>"><?php echo htmlspecialchars($group['GroupName']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group"><label>Position</label><input type="text" name="PositionM"></div>
                    <div class="form-group"><label>Employment Status</label><select name="EmploymentStatus"><option>Employed</option><option>Unemployed</option><option>Self-employed</option><option>Retired</option></select></div>
                    <div class="form-group"><label>Employer</label><input type="text" name="Employer"></div>
                </div>
                
                <!-- Beneficiaries Section (up to 4) -->
                <hr style="margin: 30px 0; border-color: var(--gold);">
                <h3 style="color: var(--gold); margin-bottom: 20px;">Beneficiaries (Max 4)</h3>
                <div id="beneficiaries-container">
                    <?php for($i = 1; $i <= 4; $i++): ?>
                        <div class="beneficiary-block" style="border:1px solid #eee; padding:15px; margin-bottom:15px; border-radius:8px;">
                            <h4>Beneficiary <?php echo $i; ?></h4>
                            <div style="display:grid; grid-template-columns:repeat(auto-fit,minmax(200px,1fr)); gap:15px;">
                                <div class="form-group"><label>Full Name</label><input type="text" name="beneficiary_name_<?php echo $i; ?>"></div>
                                <div class="form-group"><label>Relationship</label><input type="text" name="relationship_<?php echo $i; ?>" placeholder="e.g., Spouse, Child"></div>
                                <div class="form-group"><label>Percentage (%)</label><input type="number" step="0.01" name="percentage_<?php echo $i; ?>"></div>
                                <div class="form-group"><label>Phone Number</label><input type="text" name="beneficiary_phone_<?php echo $i; ?>"></div>
                            </div>
                        </div>
                    <?php endfor; ?>
                </div>
                
                <button type="submit" class="btn" style="margin-top:20px;">Add Member & Beneficiaries</button>
            </form>
        </div>
    </div>
</section>

<script>
// Toggle Maiden Name field based on Sex selection
document.addEventListener('DOMContentLoaded', function() {
    const sexSelect = document.getElementById('sexSelect');
    const maidenGroup = document.getElementById('maidenNameGroup');
    
    function toggleMaiden() {
        if (sexSelect.value === 'Female') {
            maidenGroup.style.display = 'block';
        } else {
            maidenGroup.style.display = 'none';
            const maidenInput = maidenGroup.querySelector('input');
            if (maidenInput) maidenInput.value = '';
        }
    }
    
    sexSelect.addEventListener('change', toggleMaiden);
    toggleMaiden();
});
</script>

<?php include 'includes/footer.php'; ?>