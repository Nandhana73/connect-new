<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: signin.html");
    header("Location: signup.html");
    exit();
}

// Database connection
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "auth";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Validate group ID
if (!isset($_POST['group_id']) || !is_numeric($_POST['group_id'])) {
    die("Invalid group ID.");
}

$group_id = intval($_POST['group_id']);
$user_id = $_SESSION['user_id'];

// Check if group exists
$group_check_sql = "SELECT id FROM groups WHERE id = ?";
$stmt = $conn->prepare($group_check_sql);
$stmt->bind_param("i", $group_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("Group does not exist.");
}

// Check if user is already a member
$check_member_sql = "SELECT id FROM group_members WHERE group_id = ? AND user_id = ?";
$stmt = $conn->prepare($check_member_sql);
$stmt->bind_param("ii", $group_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    echo "You are already a member.";
} else {
    // Add user to group
    $join_sql = "INSERT INTO group_members (group_id, user_id, joined_date) VALUES (?, ?, NOW())";
    $stmt = $conn->prepare($join_sql);
    $stmt->bind_param("ii", $group_id, $user_id);
    
    if ($stmt->execute()) {
        echo "Successfully joined the group!";
    } else {
        echo "Error joining group.";
    }
}

// Redirect to the group page
header("Location: group.php?id=" . $group_id);
exit();

$conn->close();
?>
