<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: home.html");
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

// Get current user data
$user_id = $_SESSION['user_id'];
$sql = "SELECT * FROM users WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user_result = $stmt->get_result();
$user_data = $user_result->fetch_assoc();

// Get all groups
$groups_sql = "SELECT * FROM groups ORDER BY name";
$groups_result = $conn->query($groups_sql);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Available Groups</title>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="styles.css">
</head>
<body>

    <div class="container">
        <h1>Welcome, <?php echo htmlspecialchars($user_data['username']); ?>!</h1>
        <h2>Start your journey</h2>
        <h2>Explore the groups and create the connection</h2>

        <div id="groups-container">
            <?php
            if ($groups_result->num_rows > 0) {
                while ($group = $groups_result->fetch_assoc()) {
                    // Get member count
                    $member_count_sql = "SELECT COUNT(*) as count FROM group_members WHERE group_id = ?";
                    $count_stmt = $conn->prepare($member_count_sql);
                    $count_stmt->bind_param("i", $group['id']);
                    $count_stmt->execute();
                    $count_data = $count_stmt->get_result()->fetch_assoc();

                    // Check if user is a member
                    $is_member_sql = "SELECT * FROM group_members WHERE group_id = ? AND user_id = ?";
                    $member_stmt = $conn->prepare($is_member_sql);
                    $member_stmt->bind_param("ii", $group['id'], $user_id);
                    $member_stmt->execute();
                    $is_member = $member_stmt->get_result()->num_rows > 0;

                    echo '<div class="group-card">';
                    echo '<h3>' . htmlspecialchars($group['name']) . '</h3>';
                    echo '<p>' . htmlspecialchars($group['description']) . '</p>';
                    echo '<p><strong>Members:</strong> ' . $count_data['count'] . '</p>';

                    if ($is_member) {
                        echo '<a class="btn" href="group.php?id=' . $group['id'] . '">View Group</a>';
                    } else {
                        echo '<form action="join_group.php" method="POST">
                                <input type="hidden" name="group_id" value="' . $group['id'] . '">
                                <button type="submit" class="btn">Join Group</button>
                              </form>';
                    }
                    echo '</div>';
                }
            } else {
                echo "<p>No groups available at the moment.</p>";
            }
            ?>
        </div>
    </div>

</body>
</html>

<?php
$conn->close();
?>
