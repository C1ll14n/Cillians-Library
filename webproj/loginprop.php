<?php
session_start();

// Database configuration
$servername = "localhost";
$dbusername = "root";
$dbpassword = "";
$dbname = "booksite";

// Connect to the database
$conn = new mysqli($servername, $dbusername, $dbpassword, $dbname);
if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}

$error = "";

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = $conn->real_escape_string($_POST['Username']); // Removed trim()
    $password = $_POST['Passkey']; // Removed trim()

    if (empty($username) || empty($password)) {
        $error = "Please fill in both fields.";
    } else {
        $query = "SELECT * FROM Users WHERE Username = '$username'";
        $result = $conn->query($query);

        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();
            if ($password === $user['Passkey']) { // Consider using password hashing
                $_SESSION['loggedin'] = true;
                $_SESSION['username'] = $user['Username'];
                $_SESSION['userid'] = $user['UserID'];
                header("Location: search.php");
                exit();
            } else {
                $error = "Invalid password.";
            }
        } else {
            $error = "Invalid username.";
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
    <title>Login for Cillian Library</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="login-page">
    <div class="container">
        <h2>Login to the Book Reservation Site</h2>

        <?php if (!empty($error)): ?>
            <p class="error-message"><?php echo $error; ?></p> <!-- Removed htmlspecialchars() -->
        <?php endif; ?>

        <form action="login.php" method="POST">
            <label for="Username">Username:</label>
            <input type="text" name="Username" id="Username" required><br>

            <label for="Passkey">Password:</label>
            <input type="password" name="Passkey" id="Passkey" required><br>

            <button type="submit">Login</button>
        </form>

        <p>Don't have an account? <a href="registerprop.php">Register here</a>.</p>
    </div>
</div>
</body>
</html>
