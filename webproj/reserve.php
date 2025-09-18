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

// Database connection
$conn = new mysqli($servername, $dbusername, $dbpassword, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Pagination setup
$resultsPerPage = 5;
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * $resultsPerPage;

// Fetch total reserved books count
$totalQuery = "SELECT COUNT(*) AS total FROM reservations WHERE Username = ?";
$stmt = $conn->prepare($totalQuery);
$stmt->bind_param("s", $_SESSION['username']);
$stmt->execute();
$totalResults = $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

$totalPages = ceil($totalResults / $resultsPerPage);

// Fetch reserved books for the current page
$reservedBooksQuery = "
    SELECT b.ISBN, b.BookTitle, b.Author 
    FROM books b 
    INNER JOIN reservations r ON b.ISBN = r.ISBN 
    WHERE r.Username = ? 
    LIMIT ? OFFSET ?";
$stmt = $conn->prepare($reservedBooksQuery);
$stmt->bind_param("sii", $_SESSION['username'], $resultsPerPage, $offset);
$stmt->execute();
$reservedBooks = $stmt->get_result();

// Handle unreserve
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['unreserve_isbn'])) {
    $isbn = $_POST['unreserve_isbn'];

    $conn->begin_transaction();
    try {
        $conn->query("UPDATE books SET Reserved = 'N' WHERE ISBN = '$isbn'");
        $conn->query("DELETE FROM reservations WHERE ISBN = '$isbn' AND Username = '{$_SESSION['username']}'");
        $conn->commit();
        echo "<p style='color:green;'>Book unreserved successfully!</p>";
    } catch (Exception $e) {
        $conn->rollback();
        echo "<p style='color:red;'>Error unreserving the book: " . $e->getMessage() . "</p>";
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Reserved Books</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="reserved-books-page">
    <div class="container">
    <nav class="navbar">
    <div class="container">
        <ul class="nav-list">
        <li><a href="search.php">Search</a></li>
            <li><a href="reserve.php">My Reserved Books</a></li>
            <li><a href="login.php">Logout</a></li>
        </ul>
    </div>
</nav>
        <h1>My Reserved Books</h1>

        <?php if ($reservedBooks->num_rows > 0): ?>
            <ul>
                <?php while ($book = $reservedBooks->fetch_assoc()): ?>
                    <li>
                        <strong><?php echo htmlspecialchars($book['BookTitle']); ?></strong> 
                        by <?php echo htmlspecialchars($book['Author']); ?>
                        <form method="POST" action="" style="display:inline;">
                            <input type="hidden" name="unreserve_isbn" value="<?php echo htmlspecialchars($book['ISBN']); ?>">
                            <button type="submit">Unreserve</button>
                        </form>
                    </li>
                <?php endwhile; ?>
            </ul>

            <!-- Pagination -->
            <div class="pagination">
                <?php if ($page > 1): ?>
                    <a href="?page=<?php echo $page - 1; ?>" class="prev">Previous</a>
                <?php endif; ?>


                <?php if ($page < $totalPages): ?>
                    <a href="?page=<?php echo $page + 1; ?>" class="next">Next</a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <p>You have no reserved books.</p>
        <?php endif; ?>

        <?php
        $stmt->close();
        $conn->close();
        ?>
    </div>
</div>
</body>
</html>
