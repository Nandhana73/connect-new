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

// Initialize message variable
$message = "";

// Ensure form is submitted via POST
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Retrieve and sanitize user input
    $user = isset($_POST['username']) ? trim($_POST['username']) : '';
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $pass = isset($_POST['password']) ? $_POST['password'] : '';
    $whatsapp = isset($_POST['whatsapp_num']) ? trim($_POST['whatsapp_num']) : '';
    $insta = isset($_POST['instagram_link']) ? trim($_POST['instagram_link']) : '';
    $linkedin = isset($_POST['linkedin_link']) ? trim($_POST['linkedin_link']) : '';

    // Check if fields are empty
    if (empty($user) || empty($pass) || empty($email)) {
        $message = "Error: All fields are required.";
    } else {
        // Check if username or email already exists
        $sql = "SELECT id FROM users WHERE username = ? OR email = ?";
        $stmt = $conn->prepare($sql);
        
        if ($stmt) {
            $stmt->bind_param("ss", $user, $email);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                $message = "Error: Username or email already exists.";
            } else {
                // Hash password before saving to database
                $hashed_pass = password_hash($pass, PASSWORD_DEFAULT);

                // Prepare SQL statement to insert new user
                $sql = "INSERT INTO users (username, email, password, whatsapp_num, instagram_link, linkedin_link) 
                        VALUES (?, ?, ?, ?, ?, ?)";
                $stmt = $conn->prepare($sql);
                
                if ($stmt) {
                    $stmt->bind_param("ssssss", $user, $email, $hashed_pass, $whatsapp, $insta, $linkedin);
                    $stmt->execute();
                    $message = "Registration successful! Please log in.";

                    // Redirect to signin page after successful registration
                    header("Location: signin.html");
                    exit();
                } else {
                    $message = "Error: Registration failed.";
                }
            }
            $stmt->close();
        } else {
            $message = "Error: Database query failed.";
        }
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Signup - Connect App</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
    <style>
        /* Include your existing CSS */
    </style>
</head>
<body>
    <div class="container">
        <form action="register.php" method="POST">
            <h2>Create an Account</h2>
            <input type="text" id="username" name="username" placeholder="Username" required />
            <input type="email" id="email" name="email" placeholder="Email" required />
            <input type="password" id="password" name="password" placeholder="Password" required />
            <input type="tel" id="whatsapp_num" name="whatsapp_num" placeholder="Whatsapp number" required />
            <input type="url" id="instagram_link" name="instagram_link" placeholder="Instagram link" required />
            <input type="url" id="linkedin_link" name="linkedin_link" placeholder="LinkedIn link" required />
            <button class="btn" type="submit">Sign Up</button>
        </form>
        
        <a href="index.html" class="link">Back to Home</a> 
        <a href="signin.php" class="link">Already have an account? Login</a>

        <!-- Display any error or success message -->
        <?php if (!empty($message)) echo "<p>$message</p>"; ?>
    </div>
</body>
</html>
