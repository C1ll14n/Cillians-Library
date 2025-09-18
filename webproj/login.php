<?php
session_start(); // Start the session
?>

<!DOCTYPE html>
<html lang="en">

<link rel="stylesheet" type="text/css" href="style.css">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Login for Cillian Library</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="login-page">
    <div class="container">
        <h2>Login to the Book Reservation Site</h2>

        <?php
        $servername = "localhost";
        $dbusername = "root";
        $dbpassword = "";
        $dbname = "booksite";

        // Connect to the database
        $conn = new mysqli($servername, $dbusername, $dbpassword, $dbname);

        // Check for connection errors
        if ($conn->connect_error) {
            die("Connection failed: " . $conn->connect_error);
        }

        // Initialize error message
        $error = "";

        // Process form submission
        if ($_SERVER["REQUEST_METHOD"] == "POST") {
            $username = trim($_POST['Username']);
            $password = trim($_POST['Passkey']); // Plain-text password input

            // Check if fields are empty
            if (empty($username) || empty($password)) {
                $error = "Please fill in both fields.";
            } else {
                // Prepare a query to find the user by username
                $stmt = $conn->prepare("SELECT * FROM Users WHERE Username = ?");
                $stmt->bind_param("s", $username);
                $stmt->execute();
                $result = $stmt->get_result();

                // Check if the user exists
                if ($result->num_rows > 0) {
                    $user = $result->fetch_assoc();

                    // Direct string comparison of passwords
                    if ($password === $user['Passkey']) { 
                        // Save user info in session and redirect to search page
                        $_SESSION['loggedin'] = true;
                        $_SESSION['username'] = $user['Username']; // Save the username
                        $_SESSION['userid'] = $user['UserID']; // Save the user ID (unique identifier)
                    
                        header("Location: search.php");
                        exit();
                    } else {
                        $error = "Invalid password. Please try again.";
                    }
                } else {
                    $error = "Invalid username. Please try again.";
                }

                $stmt->close();
            }
        }

        $conn->close();
        ?>

        <!-- Display error message -->
        <?php if (!empty($error)) : ?>
            <p style="color: red;"><?php echo htmlspecialchars($error); ?></p>
        <?php endif; ?>

        <form action="login.php" method="POST">
            <label>Username:</label>
            <input type="text" name="Username" required><br>

            <label>Password:</label>
            <input type="password" name="Passkey" required><br>

            <input type="submit" value="Login">
        </form>

        <p>Don't have an account? <a href="register.php">Register here</a>.</p>
    </div>
        </div>
</body>
</html>
