<?php
// DB connection
$conn = new mysqli('localhost', 'root', '', 'library');
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

// Fetch total books count for random
$result = $conn->query("SELECT COUNT(*) as total FROM books");
$row = $result->fetch_assoc();
$totalBooks = (int)$row['total'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Library of Everything</title>
    <link rel="stylesheet" href="style.css">
    <style>
        /* This internal style block is only for demonstrating initial hidden state before JS kicks in.
           You can move these to style.css if you prefer. */
        .button-group .button, .button-group button {
            opacity: 0; /* Initially hide buttons to prevent FOUC before animation */
        }
    </style>
</head>
<body>
    <header class="animated-header">
        <h1>Library of Everything</h1>
        <p class="description animated-description">Explore a vast collection of books, either linked to the web , linked to an image or text-based. Create your own and open random picks or search what you want!</p>
    </header>

    <div class="container" style="text-align:center;">
        <div class="button-group"> <button class="btn-random animated-button" id="randomBookBtn">Open a Random Book</button>
            <button class="btn-latest animated-button" id="latestBookBtn">View Latest Book</button>
            <button class="btn-create animated-button" onclick="window.location='create.php'">Create a New Book</button>
            <button class="button animated-button" onclick="window.location='search.php'">Search Books</button>
            <button class="button animated-button" onclick="window.location='help.php'">Help</button>
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', () => {
        // Staggered animation for buttons
        const buttons = document.querySelectorAll('.animated-button');
        buttons.forEach((button, index) => {
            button.style.animationDelay = `${0.3 + index * 0.1}s`; // Stagger delay
            button.style.opacity = 1; // Make them visible after delay kicks in
        });

        document.getElementById('randomBookBtn').addEventListener('click', () => {
            const totalBooks = <?php echo $totalBooks; ?>;
            if (totalBooks === 0) {
                alert("No books available yet. Please create one!");
                return;
            }
            // Generate random id
            // We'll fetch random book id from server for safety.
            fetch('random_book.php')
                .then(res => res.json())
                .then(data => {
                    if (data && data.id) {
                        window.location = `view.php?id=${data.id}`;
                    } else {
                        alert("No books found.");
                    }
                })
                .catch(() => alert("Error fetching a random book."));
        });

        // New JavaScript for the "View Latest Book" button
        document.getElementById('latestBookBtn').addEventListener('click', () => {
            fetch('latest_book.php')
                .then(res => res.json())
                .then(data => {
                    if (data && data.id) {
                        window.location = `view.php?id=${data.id}`;
                    } else {
                        alert("No books available yet. Please create one!");
                    }
                })
                .catch(() => alert("Error fetching the latest book."));
        });
    });
    </script>

    <footer class="footer animated-footer">© 2025 Library of Everything</footer>
</body>
</html>
<?php $conn->close(); ?>