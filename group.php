<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: signin.html");
  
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
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("Invalid group ID. Please go back and select a valid group.");
}

$group_id = intval($_GET['id']);

// Fetch group details
$group_sql = "SELECT name, description FROM groups WHERE id = ?";
$stmt = $conn->prepare($group_sql);
$stmt->bind_param("i", $group_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("Group not found.");
}

$group = $result->fetch_assoc();

// Fetch members
$members_sql = "SELECT users.username, users.whatsapp_num, users.instagram_link, users.linkedin_link 
                FROM group_members 
                JOIN users ON group_members.user_id = users.id 
                WHERE group_members.group_id = ?";
$stmt = $conn->prepare($members_sql);
$stmt->bind_param("i", $group_id);
$stmt->execute();
$members_result = $stmt->get_result();

// Generate members' HTML
$members_html = "";
if ($members_result->num_rows > 0) {
    while ($member = $members_result->fetch_assoc()) {
        $members_html .= "<div class='member-card'>";
        $members_html .= "<h4>" . htmlspecialchars($member['username']) . "</h4>";
        $members_html .= "<p>WhatsApp: <a href='https://wa.me/" . htmlspecialchars($member['whatsapp_num']) . "' target='_blank'>" . htmlspecialchars($member['whatsapp_num']) . "</a></p>";
        $members_html .= "<p>Instagram: <a href='" . htmlspecialchars($member['instagram_link']) . "' target='_blank'>Instagram</a></p>";
        $members_html .= "<p>LinkedIn: <a href='" . htmlspecialchars($member['linkedin_link']) . "' target='_blank'>LinkedIn</a></p>";
        $members_html .= "</div>";
    }
} else {
    $members_html = "<p>No members in this group.</p>";
}

// Load the HTML template
$template = file_get_contents("group.html");

// Replace placeholders with actual data
$template = str_replace("{{GROUP_NAME}}", htmlspecialchars($group['name']), $template);
$template = str_replace("{{GROUP_DESCRIPTION}}", htmlspecialchars($group['description']), $template);
$template = str_replace("{{MEMBERS_HTML}}", $members_html, $template);

// Output the final HTML
echo $template;

// Close the database connection
$conn->close();
?>
