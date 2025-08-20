<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Help - Library of Everything</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .animated-title,
        .animated-paragraph,
        .animated-link {
            opacity: 0;
        }
    </style>
</head>
<body>
    <header class="animated-header">
        <h2 class="animated-title">Help & Guide</h2>
    </header>

    <div class="container animated-container">
        <p class="animated-paragraph">Welcome to the Library of Everything! Here's how you can use this site:</p>

        <ul class="animated-paragraph">
            <li><strong>Create:</strong> Go to <a href="create.php" class="animated-link">Create</a> to make a new book. Choose between a texted or linked book.</li>
            <li><strong>Search:</strong> Use the <a href="search.php" class="animated-link">Search</a> page to find existing books using keywords.</li>
            <li><strong>View:</strong> Every book has a unique ID. You can view a book by visiting <code>view.php?id=BOOK_ID</code>.</li>
        </ul>

        <p class="animated-paragraph">Need more help? Contact the site admin or explore the code to contribute!</p>

        <a href="index.php" class="back-link animated-link">← Back to Library</a>
    </div>

    <footer class="footer animated-footer">© 2025 Library of Everything</footer>

    <script type="module">
        document.addEventListener('DOMContentLoaded', () => {
            const titles = document.querySelectorAll('.animated-title');
            titles.forEach((el, i) => {
                el.style.animation = `fadeInUp 0.6s ease-out ${0.2 + i * 0.1}s forwards`;
            });

            const paragraphs = document.querySelectorAll('.animated-paragraph');
            paragraphs.forEach((el, i) => {
                el.style.animation = `fadeInUp 0.6s ease-out ${0.3 + i * 0.1}s forwards`;
            });

            const links = document.querySelectorAll('.animated-link');
            links.forEach((el, i) => {
                el.style.animation = `popIn 0.6s ease-out ${0.4 + i * 0.1}s forwards`;
            });
        });
    </script>
</body>
</html>
