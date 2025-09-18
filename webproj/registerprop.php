<?php

// To-do list
// 1 cont.: ERROR messages?
// 2: Understand and simplify code wherever possible
// 4: Write report

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "booksite";

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Check if the form is submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Directly use user input without escaping (not recommended for production)
    $username = $_POST['Username'];
    $password = $_POST['Passkey']; // User-entered password
    $confirmPassword = $_POST['ConfirmPasskey']; // Password confirmation
    $firstname = $_POST['FirstName'];
    $surname = $_POST['Surname'];
    $addressLine1 = $_POST['AddressLine1'];
    $addressLine2 = $_POST['AddressLine2'];
    $city = $_POST['City'];
    $telephone = $_POST['Telephone'];
    $mobile = $_POST['Mobile'];

    // Validate passwords match
    if ($password !== $confirmPassword) {
        echo "<p style='color:red;'>Passwords do not match. Please try again.</p>";
    } else {
        // Check if username already exists
        $checkUser = "SELECT * FROM Users WHERE Username = '$username'";
        $result = $conn->query($checkUser);

        if ($result->num_rows > 0) {
            echo "<p style='color:red;'>Username already exists. Please choose a different username.</p>";
        } else {
            // Insert new user into the database
            $sql = "INSERT INTO Users (Username, Passkey, FirstName, Surname, AddressLine1, AddressLine2, City, Telephone, Mobile)
                    VALUES ('$username', '$password', '$firstname', '$surname', '$addressLine1', '$addressLine2', '$city', '$telephone', '$mobile')";

            // Execute the query and check if it succeeded
            if ($conn->query($sql) === TRUE) {
                echo "<p style='color:green;'>Registration successful. You can now <a href='loginprop.php'>log in</a>.</p>";
            } else {
                echo "<p style='color:red;'>Error: " . $conn->error . "</p>";
            }
        }
    }
}

$conn->close();
?>

<!DOCTYPE html>

<link rel="stylesheet" type="text/css" href="style.css">

<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register for Cillian Library</title>
</head>
<body>

<div class="register-page">
    <div class="container">
        <h2>Register</h2>
        <form action="register.php" method="POST">
            <label>Username:</label>
            <input type="text" name="Username" required><br>

            <label>Password:</label>
            <input type="password" name="Passkey" maxlength="6" required><br>

            <label>Confirm Password:</label>
            <input type="password" name="ConfirmPasskey" maxlength="6" required><br>

            <label>First Name:</label>
            <input type="text" name="FirstName" required><br>

            <label>Surname:</label>
            <input type="text" name="Surname" required><br>

            <label>Address Line 1:</label>
            <input type="text" name="AddressLine1" required><br>

            <label>Address Line 2:</label>
            <input type="text" name="AddressLine2"><br>

            <label>City:</label>
            <input type="text" name="City" required><br>

            <label>Telephone:</label>
            <input type="text" name="Telephone" pattern="\d{7}" placeholder="7 digits" required><br>

            <label>Mobile:</label>
            <input type="text" name="Mobile" pattern="\d{9}" placeholder="9 digits" required><br>

            <input type="submit" name="register" value="Register">
        </form>

        <p>Already have an account? <a href="loginprop.php">Log in here</a>.</p>
</div>
</div>

</body>
</html>

