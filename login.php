<?php
session_start();
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "auth";

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Debug function - only enable this when troubleshooting
function debug_to_console($data) {
    echo '<pre>';
    print_r($data);
    echo '</pre>';
}

// Initialize variables
$debug_output = [];
$message = "";

// Check if password reset is requested (only for development/testing)
if (isset($_GET['reset_password']) && $_GET['reset_password'] == 'yes') {
    $user_to_reset = isset($_GET['username']) ? $_GET['username'] : '';
    $new_pass = isset($_GET['new_pass']) ? $_GET['new_pass'] : 'test123';
    
    if (!empty($user_to_reset)) {
        $proper_hash = password_hash($new_pass, PASSWORD_DEFAULT);
        $debug_output['new_hash'] = $proper_hash;
        
        $update_sql = "UPDATE users SET password = ? WHERE username = ?";
        $update_stmt = $conn->prepare($update_sql);
        $update_stmt->bind_param("ss", $proper_hash, $user_to_reset);
        
        if ($update_stmt->execute()) {
            $message = "Password for user '{$user_to_reset}' has been reset to '{$new_pass}'";
        } else {
            $message = "Error resetting password: " . $update_stmt->error;
        }
        
        $update_stmt->close();
    }
}

// Normal login processing
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Get and sanitize user input
    $user = isset($_POST['username']) ? trim($_POST['username']) : '';
    $pass = isset($_POST['password']) ? $_POST['password'] : '';
    
    // Debug info
    $debug_output['entered_username'] = $user;
    $debug_output['entered_password'] = $pass;
    
    // Check if fields are empty
    if (empty($user) || empty($pass)) {
        $message = "Error: Username and password are required.";
    } else {
        // Prepare SQL statement to fetch user
        $sql = "SELECT id, username, password FROM users WHERE username = ?";
        $stmt = $conn->prepare($sql);
        
        if ($stmt) {
            $stmt->bind_param("s", $user);
            $stmt->execute();
            $result = $stmt->get_result();
            
            $debug_output['rows_found'] = $result->num_rows;
            
            if ($result->num_rows == 1) {
                $row = $result->fetch_assoc();
                $debug_output['stored_hash'] = $row['password'];
                
                // Test verification
                $verification_result = password_verify($pass, $row['password']);
                $debug_output['password_verify_result'] = $verification_result ? 'true' : 'false';
                
                if ($verification_result) {
                    // Password is correct, set session variables
                    $_SESSION['user_id'] = $row['id'];
                    $_SESSION['username'] = $row['username'];
                    $_SESSION['logged_in'] = true;
                    
                    $message = "Login successful! Welcome, " . $_SESSION['username'] . "!";
                    
                    // Redirect to dashboard or home page
                    header("Location: home.php");
                     exit();
                } else {
                    $message = "Error: Incorrect password.";
                }
            } else {
                $message = "Error: Username not found.";
            }
            
            $stmt->close();
        } else {
            $message = "Error: Database query failed.";
        }
    }
}

$conn->close();

// Display debug output for troubleshooting
echo "Login Status: " . $message . "<br><br>";

// Uncomment this section to enable debugging
echo "Debugging Information:<br>";
echo "Entered Username: " . ($debug_output['entered_username'] ?? 'none') . "<br>";
echo "Entered Password: " . ($debug_output['entered_password'] ?? 'none') . "<br>";
echo "Stored Hashed Password: " . ($debug_output['stored_hash'] ?? 'none') . "<br>";
echo "Password Verification Result: " . ($debug_output['password_verify_result'] ?? 'unknown') . "<br>";