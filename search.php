<?php
$conn = new mysqli('localhost', 'root', '', 'library');
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$searchTerm = '';
$results = array();
$message = '';

if (isset($_GET['q'])) {
    $searchTerm = trim($_GET['q']);

    if ($searchTerm === '') {
        $message = "Please enter a search term.";
    } else {
        $safeTerm = str_replace(array('%', '_'), array('\\%', '\\_'), $searchTerm);
        $likeTerm = '%' . $safeTerm . '%';

        // Select is_private as well
        $stmt = $conn->prepare("SELECT id, type, content, is_private FROM books WHERE content LIKE ? OR type LIKE ?");
        if ($stmt === false) {
            $message = "Database error: failed to prepare statement.";
        } else {
            $stmt->bind_param('ss', $likeTerm, $likeTerm);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result) {
                while ($row = $result->fetch_assoc()) {
                    $results[] = $row;
                }
                if (count($results) === 0) {
                    $message = "No books found matching your search.";
                }
                $result->free();
            } else {
                $message = "Database error: failed to execute query.";
            }
            $stmt->close();
        }
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Search Results - Library of Everything</title>
    <link rel="stylesheet" href="style.css">
    <style>
        /* Optional: Hide search form and results initially */
        .search-form > *, .results li, .animated-message {
            opacity: 0;
        }
    </style>
</head>
<body>

    <header class="animated-header">
        <h1>Search Books</h1>
    </header>

    <div class="container">
        <form class="search-form" action="search.php" method="GET">
            <input type="text" name="q" value="<?php echo htmlspecialchars($searchTerm); ?>" placeholder="Enter keyword or type" required class="animated-form-element" />
            <button type="submit" class="animated-button">Search</button>
        </form>

        <?php if ($message !== ''): ?>
            <p class="message animated-message"><?php echo htmlspecialchars($message); ?></p>
        <?php endif; ?>

        <?php if (count($results) > 0): ?>
            <ul class="results">
                <?php foreach ($results as $book): ?>
                    <li class="animated-list-item">
                        <a href="view.php?id=<?php echo intval($book['id']); ?>">
                            Book ID #<?php echo intval($book['id']); ?>
                            <?php if ($book['is_private']): ?>
                                🔒 (Private)
                            <?php endif; ?>
                        </a>
                        <div class="book-type">Type: <?php echo htmlspecialchars($book['type']); ?></div>
                        <div class="book-content-preview">
                            <?php
                            if ($book['is_private']) {
                                echo "This is a private book.";
                            } else {
                                $preview = strip_tags($book['content']);
                                if (strlen($preview) > 150) {
                                    $preview = substr($preview, 0, 150) . '...';
                                }
                                echo nl2br(htmlspecialchars($preview));
                            }
                            ?>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <a class="back-link animated-back-link" href="index.php">← Back to Library</a>
    </div>

    <footer class="footer animated-footer">© 2025 Library of Everything</footer>


    <script type="module">
        document.addEventListener('DOMContentLoaded', () => {
            // Animate search form elements
            const searchInput = document.querySelector('.search-form input');
            const searchButton = document.querySelector('.search-form button');

            if (searchInput) {
                searchInput.style.animation = `fadeInUp 0.6s ease-out 0.2s forwards`;
            }
            if (searchButton) {
                searchButton.style.animation = `popIn 0.6s ease-out 0.4s forwards`;
            }

            // Animate message if present
            const messageElement = document.querySelector('.animated-message');
            if (messageElement) {
                messageElement.style.animation = `popIn 0.5s ease-out 0.5s forwards`;
            }

            // Staggered animation for search results
            const resultItems = document.querySelectorAll('.animated-list-item');
            resultItems.forEach((item, index) => {
                item.style.animation = `fadeInUp 0.6s ease-out ${0.6 + index * 0.1}s forwards`;
            });

            // Animate back link
            const backLink = document.querySelector('.animated-back-link');
            if (backLink) {
                const delayOffset = resultItems.length > 0 ? resultItems.length * 0.1 : 0;
                backLink.style.animation = `fadeInUp 0.6s ease-out ${0.8 + delayOffset}s forwards`;
            }
        });
    </script>
</body>
</html>