<?php
session_start();

// Redirect to login if not logged in
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header("Location: login.php");
    exit();
}

// Database connection
$servername = "localhost";
$dbusername = "root";
$dbpassword = "";
$dbname = "booksite";
$resultsPerPage = 5;

$conn = new mysqli($servername, $dbusername, $dbpassword, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Handle reservation submission
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['isbn'])) {
    $isbn = $_POST['isbn'];
    $username = $_SESSION['username']; // Get username from session
    $reservationDate = date('Y-m-d'); // Current date

    $conn->begin_transaction();
    try {
        // Check if the book is available
        $checkQuery = "SELECT Reserved FROM books WHERE ISBN = ?";
        $stmt = $conn->prepare($checkQuery);
        $stmt->bind_param("s", $isbn);
        $stmt->execute();
        $result = $stmt->get_result();
        $book = $result->fetch_assoc();

        if ($book && $book['Reserved'] === 'N') {
            // Reserve the book
            $reserveQuery = "UPDATE books SET Reserved = 'Y' WHERE ISBN = ?";
            $stmt = $conn->prepare($reserveQuery);
            $stmt->bind_param("s", $isbn);
            $stmt->execute();

            // Track reservation
            $trackReservation = "INSERT INTO reservations (ISBN, Username, ReservedDate) VALUES (?, ?, ?)";
            $stmt = $conn->prepare($trackReservation);
            $stmt->bind_param("sss", $isbn, $username, $reservationDate);
            $stmt->execute();

            $conn->commit();
            echo "<p style='color:green;'>Book reserved successfully!</p>";
        } else {
            echo "<p style='color:red;'>The book is already reserved.</p>";
        }
    } catch (Exception $e) {
        $conn->rollback();
        echo "<p style='color:red;'>Error reserving the book: " . htmlspecialchars($e->getMessage()) . "</p>";
    }
    $stmt->close();
}

// Fetch categories
$categoriesQuery = "SELECT CategoryID, CategoryDescription FROM categories";
$categoriesResult = $conn->query($categoriesQuery);
?>

<!DOCTYPE html>
<html lang="en">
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
                <li><a href="search.php">Search</a></li>
                <li><a href="reserve.php">My Reserved Books</a></li>
                <li><a href="login.php">Logout</a></li>
            </ul>
        </nav>
        <h1>Search Books in the Cillian Library</h1>
        <p>Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?>!</p>

        <!-- Search Form -->
        <form method="GET" action="">
            <label for="Category">Select a Category:</label>
            <select name="Category" id="Category">
                <option value="">-- All Categories --</option>
                <?php while ($Category = $categoriesResult->fetch_assoc()): ?>
                    <option value="<?php echo $Category['CategoryID']; ?>" 
                        <?php echo (isset($_GET['Category']) && $_GET['Category'] == $Category['CategoryID']) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($Category['CategoryDescription']); ?>
                    </option>
                <?php endwhile; ?>
            </select>

            <label for="searchTitle">Search by Title:</label>
            <input type="text" name="searchTitle" id="searchTitle" placeholder="Enter book title" 
                value="<?php echo isset($_GET['searchTitle']) ? htmlspecialchars($_GET['searchTitle']) : ''; ?>">

            <label for="searchAuthor">Search by Author:</label>
            <input type="text" name="searchAuthor" id="searchAuthor" placeholder="Enter author name" 
                value="<?php echo isset($_GET['searchAuthor']) ? htmlspecialchars($_GET['searchAuthor']) : ''; ?>">

            <button type="submit">Search</button>
        </form>

        <?php
        // Pagination setup
        $page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
        $offset = ($page - 1) * $resultsPerPage;

        // Build search query
        $searchTitle = isset($_GET['searchTitle']) ? "%" . $_GET['searchTitle'] . "%" : "%";
        $searchAuthor = isset($_GET['searchAuthor']) ? "%" . $_GET['searchAuthor'] . "%" : "%";
        $selectedCategoryID = isset($_GET['Category']) && !empty($_GET['Category']) ? $_GET['Category'] : null;

        // Count total results
        $countQuery = "SELECT COUNT(*) AS total FROM books WHERE BookTitle LIKE ? AND Author LIKE ?";
        $params = ["ss", $searchTitle, $searchAuthor];

        if ($selectedCategoryID) {
            $countQuery .= " AND Category = ?";
            $params[0] .= "s";
            $params[] = $selectedCategoryID;
        }

        $stmt = $conn->prepare($countQuery);
        $stmt->bind_param(...$params);
        $stmt->execute();
        $result = $stmt->get_result();
        $totalResults = ($result && $row = $result->fetch_assoc()) ? $row['total'] : 0;
        $stmt->close();

        // Fetch paginated results
        $query = "SELECT ISBN, BookTitle, Author, Reserved FROM books WHERE BookTitle LIKE ? AND Author LIKE ?";
        if ($selectedCategoryID) {
            $query .= " AND Category = ?";
        }
        $query .= " LIMIT ? OFFSET ?";
        $params[0] .= "ii";
        $params[] = $resultsPerPage;
        $params[] = $offset;

        $stmt = $conn->prepare($query);
        $stmt->bind_param(...$params);
        $stmt->execute();
        $searchResult = $stmt->get_result();

        // Display results
        if ($searchResult->num_rows > 0) {
            echo "<h3>Search Results (Page $page):</h3><ul>";
            while ($book = $searchResult->fetch_assoc()) {
                echo "<li><strong>" . htmlspecialchars($book['BookTitle']) . "</strong> by " . htmlspecialchars($book['Author']);
                if ($book['Reserved'] === 'N') {
                    echo " <form method='POST' action='' style='display:inline;'>
                            <input type='hidden' name='isbn' value='" . htmlspecialchars($book['ISBN']) . "'>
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
                echo '<a href="?' . http_build_query(array_merge($_GET, ['page' => $page - 1])) . '">Previous</a>';
            }
            if ($page < $totalPages) {
                echo '<a href="?' . http_build_query(array_merge($_GET, ['page' => $page + 1])) . '">Next</a>';
            }
            echo '</div>';
        }

        $stmt->close();
        $conn->close();
        ?>
    </div>
</div>
</body>
</html>
