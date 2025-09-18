<?php
session_start();

// Redirect to login if not logged in
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header("Location: login.php");
    exit();
}

$servername = "localhost";
$dbusername = "root";
$dbpassword = "";
$dbname = "booksite";
$resultsPerPage = 5;

// Database connection
$conn = new mysqli($servername, $dbusername, $dbpassword, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Handle reservation submission
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['isbn'])) {
    $isbn = $_POST['isbn'];
    $username = $_SESSION['username']; // Get username from session
    $reservationDate = date('Y-m-d'); // Current date

    // Check if the book is available
    $checkQuery = "SELECT Reserved FROM books WHERE ISBN = '$isbn'";
    $result = $conn->query($checkQuery);
    $book = $result->fetch_assoc();

    if ($book && $book['Reserved'] === 'N') {
        // Reserve the book and track the reservation
        $conn->query("UPDATE books SET Reserved = 'Y' WHERE ISBN = '$isbn'");
        $conn->query("INSERT INTO reservations (ISBN, Username, ReservedDate) 
                      VALUES ('$isbn', '$username', '$reservationDate')");
        echo "<p style='color:green;'>Book reserved successfully!</p>";
    } else {
        echo "<p style='color:red;'>The book is already reserved.</p>";
    }
}

// Fetch categories from the database
$categoriesQuery = "SELECT CategoryID, CategoryDescription FROM categories";
$categoriesResult = $conn->query($categoriesQuery);

?>

<!DOCTYPE html>
<html lang="en">

<link rel="stylesheet" type="text/css" href="style.css">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Search for Cillian Library</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

<div class="search-page">

    <div class="container">
    <nav class="navbar">
            <ul class="nav-list">
                <li><a href="searchprop.php">Search</a></li>
                <li><a href="reserveprop.php">My Reserved Books</a></li>
                <li><a href="loginprop.php">Logout</a></li>
            </ul>
        </nav>

        <h1>Search Books in the Cillian Library</h1>
        <p>Welcome, <?php echo $_SESSION['username']; ?>!</p>

        <!-- Search Form -->
        <form method="GET" action="">
            <label for="Category">Select a Category:</label>
            <select name="Category" id="Category">
                <option value="">-- All Categories --</option>
                <?php
                while ($Category = $categoriesResult->fetch_assoc()) {
                    $selected = (isset($_GET['Category']) && $_GET['Category'] == $Category['CategoryID']) ? 'selected' : '';
                    echo "<option value='" . $Category['CategoryID'] . "' $selected>" . $Category['CategoryDescription'] . "</option>";
                }
                ?>
            </select>

            <label for="searchTitle">Search by Title:</label>
            <input type="text" name="searchTitle" id="searchTitle" 
                   value="<?php echo isset($_GET['searchTitle']) ? $_GET['searchTitle'] : ''; ?>">

            <label for="searchAuthor">Search by Author:</label>
            <input type="text" name="searchAuthor" id="searchAuthor" 
                   value="<?php echo isset($_GET['searchAuthor']) ? $_GET['searchAuthor'] : ''; ?>">

            <button type="submit">Search</button>
        </form>

        <?php
        // Pagination and search logic
        $page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
        $offset = ($page - 1) * $resultsPerPage;

        $searchTitle = isset($_GET['searchTitle']) ? $_GET['searchTitle'] : '';
        $searchAuthor = isset($_GET['searchAuthor']) ? $_GET['searchAuthor'] : '';
        $categoryFilter = isset($_GET['Category']) ? "AND Category = '{$_GET['Category']}'" : '';

        // Count total results
        $countQuery = "SELECT COUNT(*) AS total FROM books 
                       WHERE BookTitle LIKE '%$searchTitle%' AND Author LIKE '%$searchAuthor%' $categoryFilter";
        $result = $conn->query($countQuery);
        $totalResults = $result->fetch_assoc()['total'];

        // Fetch paginated results
        $query = "SELECT ISBN, BookTitle, Author, Reserved FROM books 
                  WHERE BookTitle LIKE '%$searchTitle%' AND Author LIKE '%$searchAuthor%' $categoryFilter 
                  LIMIT $resultsPerPage OFFSET $offset";
        $searchResult = $conn->query($query);

        // Display search results
        if ($searchResult->num_rows > 0) {
            echo "<h3>Search Results (Page $page):</h3><ul>";
            while ($book = $searchResult->fetch_assoc()) {
                echo "<li><strong>" . $book['BookTitle'] . "</strong> by " . $book['Author'];
                if ($book['Reserved'] === 'N') {
                    echo " <form method='POST' action='' style='display:inline;'>
                                <input type='hidden' name='isbn' value='" . $book['ISBN'] . "'>
                                <button type='submit'>Reserve</button>
                          </form>";
                } else {
                    echo " <span style='color:red;'>Currently Reserved</span>";
                }
                echo "</li>";
            }
            echo "</ul>";
        } else {
            echo "<p>No books match your search criteria.</p>";
        }

        // Pagination links
        $totalPages = ceil($totalResults / $resultsPerPage);
        if ($totalPages > 1) {
            echo '<div class="pagination">';
            if ($page > 1) {
                echo '<a href="?page=' . ($page - 1) . '"> Previous</a>';
            }
            if ($page < $totalPages) {
                echo '<a href="?page=' . ($page + 1) . '"> Next</a>';
            }
            echo '</div>';
        }

        $conn->close();
        ?>
        <p>CHECK YOUR RESERVE LIST HERE <a href="reserve.php">Reserve List</a>.</p>
    </div>
</div>
</body>

</html>
