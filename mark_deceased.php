<?php
// mark_deceased.php
require_once 'includes/config.php';
if(!isLoggedIn()) redirect('login.php');

$member_id = $_GET['id'] ?? '';
if(!$member_id) {
    header("Location: search_member.php?error=invalid");
    exit();
}

// Fetch member data
$stmt = $pdo->prepare("SELECT * FROM members WHERE ID = ?");
$stmt->execute([$member_id]);
$member = $stmt->fetch();
if(!$member) {
    header("Location: search_member.php?error=notfound");
    exit();
}

// Insert into deceased table
$sql = "INSERT INTO deceased (member_id, Title, MiddleName, FirstName, LastName, MaidenName, Sex, DateOfBirth, HomeTown, MaritalStatus, SpouseName, SpouseHometown, ProfessionID, FathersName, MothersName, NextOfKin, KinsNumber, ResidentialAddressM, PostAddress, MobileNumberM, EmailT, TelephoneM, MemberDate, IsMember, DateOfBaptism, BaptismLocation, PastorBaptism, DateOfConfirmation, LocationOfConfirmation, PastorOfConfirmation, GroupID, PositionM, EmploymentStatus, Employer, Photo, marked_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)";
$stmt2 = $pdo->prepare($sql);
$stmt2->execute([
    $member['ID'], $member['Title'], $member['MiddleName'], $member['FirstName'], $member['LastName'], $member['MaidenName'],
    $member['Sex'], $member['DateOfBirth'], $member['HomeTown'], $member['MaritalStatus'], $member['SpouseName'], $member['SpouseHometown'],
    $member['ProfessionID'], $member['FathersName'], $member['MothersName'], $member['NextOfKin'], $member['KinsNumber'],
    $member['ResidentialAddressM'], $member['PostAddress'], $member['MobileNumberM'], $member['EmailT'], $member['TelephoneM'],
    $member['MemberDate'], $member['IsMember'], $member['DateOfBaptism'], $member['BaptismLocation'], $member['PastorBaptism'],
    $member['DateOfConfirmation'], $member['LocationOfConfirmation'], $member['PastorOfConfirmation'],
    $member['GroupID'], $member['PositionM'], $member['EmploymentStatus'], $member['Employer'], $member['Photo'],
    $_SESSION['admin_name'] ?? 'Unknown'
]);

// Delete from members table
$stmt3 = $pdo->prepare("DELETE FROM members WHERE ID = ?");
$stmt3->execute([$member_id]);

// Delete associated beneficiaries
$stmt4 = $pdo->prepare("DELETE FROM beneficiaries WHERE member_id = ?");
$stmt4->execute([$member_id]);

// Redirect with success message
header("Location: search_member.php?deceased=1");
exit();
?>