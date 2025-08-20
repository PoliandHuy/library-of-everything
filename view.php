<?php
$conn = new mysqli('localhost', 'root', '', 'library');
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$book = null;
$message = '';

if ($id <= 0) {
    $message = "Invalid book ID. Please provide a valid ID.";
} else {
    $stmt = $conn->prepare("SELECT type, content, is_private, password FROM books WHERE id = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $book = $result->fetch_assoc();
    } else {
        $message = "Book not found.";
    }
    $stmt->close();
}
$conn->close();

$display_content = false;
$prompt_password = false;

$book_type = isset($book['type']) ? $book['type'] : '';
$book_content = isset($book['content']) ? $book['content'] : '';

// Function to do a HEAD request using cURL and return HTTP status code
function curl_header_status($url) {
    $curl = curl_init($url);
    curl_setopt($curl, CURLOPT_NOBODY, true);
    curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($curl, CURLOPT_TIMEOUT, 5);
    curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false); // Skip ssl cert verification (optional)
    curl_exec($curl);
    $status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);
    return $status;
}

if ($book) {
    if ((int)$book['is_private'] === 1) {
        if (isset($_POST['book_password'])) {
            if (password_verify($_POST['book_password'], $book['password'])) {
                $display_content = true;
            } else {
                $message = "Incorrect password.";
                $prompt_password = true;
            }
        } else {
            $prompt_password = true;
        }
    } else {
        $display_content = true;
    }
}

if ($display_content && $book_type === 'linked') {
    $url = $book_content;

    // Ensure URL includes scheme (http/https)
    if (!preg_match('#^https?://#i', $url)) {
        $url = 'https://' . $url;
    }

    // Add trailing slash if URL has host but no path/query/fragment
    $parsed = parse_url($url);
    if (isset($parsed['host']) && empty($parsed['path']) && empty($parsed['query']) && empty($parsed['fragment'])) {
        $url .= '/';
    }

    if (filter_var($url, FILTER_VALIDATE_URL)) {
        $status_code = curl_header_status($url);
        if ($status_code >= 200 && $status_code < 400) {
            header("Location: $url");
            exit;
        } else {
            $message = "The linked URL returned HTTP status $status_code, which is not accessible.";
            $display_content = false;
        }
    } else {
        $message = "The linked content is not a valid URL.";
        $display_content = false;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>View Book - Library of Everything</title>
    <link rel="stylesheet" href="style.css" />
    <style>
        .animated-content,
        .animated-image-container,
        .animated-image-url-text,
        .animated-no-content-message,
        .animated-password-form {
            opacity: 0;
        }
    </style>
</head>
<body>
    <header class="animated-header">
        <h1>Book Content</h1>
    </header>

    <div class="container">
        <?php if ($message): ?>
            <p class="message animated-message"><?php echo htmlspecialchars($message); ?></p>
        <?php endif; ?>

        <?php if ($prompt_password): ?>
            <form method="POST" class="animated-password-form">
                <p>This book is private. Please enter the password to view it:</p>
                <input type="password" name="book_password" placeholder="Book Password" required class="animated-form-element" />
                <button type="submit" class="animated-button">Unlock Book</button>
            </form>
        <?php elseif ($display_content): ?>
            <?php if ($book_type === 'texted'): ?>
                <pre class="animated-content"><?php echo htmlspecialchars($book_content); ?></pre>
            <?php elseif ($book_type === 'imaged'): ?>
                <div class="image-book-container animated-image-container">
                    <img src="<?php echo htmlspecialchars($book_content); ?>" alt="Book Image" class="responsive-image animated-image" />
                </div>
                <p class="image-url-text animated-image-url-text">
                    Image URL: <a href="<?php echo htmlspecialchars($book_content); ?>" target="_blank"><?php echo htmlspecialchars($book_content); ?></a>
                </p>
            <?php else: ?>
                <p class="animated-no-content-message">Content for this book type is not directly displayed here, or there was an issue with the linked content. It's a linked book that would have redirected you if valid.</p>
            <?php endif; ?>
        <?php endif; ?>

        <a href="index.php" class="back-link animated-back-link">Back to Library</a>
    </div>

    <footer class="footer animated-footer">© 2025 Library of Everything</footer>

    <script type="module">
        document.addEventListener('DOMContentLoaded', () => {
            const contentElement = document.querySelector('.animated-content');
            const imageContainer = document.querySelector('.animated-image-container');
            const imageUrlText = document.querySelector('.animated-image-url-text');
            const noContentMessage = document.querySelector('.animated-no-content-message');
            const passwordForm = document.querySelector('.animated-password-form');
            const backLink = document.querySelector('.animated-back-link');
            const messageElement = document.querySelector('.animated-message');

            if (contentElement) {
                contentElement.style.animation = `fadeInUp 0.8s ease-out 0.2s forwards`;
            } else if (imageContainer) {
                imageContainer.style.animation = `popIn 0.8s ease-out 0.2s forwards`;
                if (imageUrlText) {
                    imageUrlText.style.animation = `fadeInUp 0.8s ease-out 0.4s forwards`;
                }
            } else if (noContentMessage) {
                noContentMessage.style.animation = `fadeInUp 0.8s ease-out 0.2s forwards`;
            } else if (passwordForm) {
                passwordForm.style.animation = `fadeInUp 0.8s ease-out 0.2s forwards`;
                const formElements = passwordForm.querySelectorAll('.animated-form-element, .animated-button');
                formElements.forEach((el, index) => {
                    el.style.animation = `fadeInUp 0.6s ease-out ${0.4 + index * 0.1}s forwards`;
                });
            }

            if (messageElement) {
                messageElement.style.animation = `popIn 0.5s ease-out 0.1s forwards`;
            }

            if (backLink) {
                backLink.style.animation = `fadeInUp 0.6s ease-out 0.6s forwards`;
            }
        });
    </script>
</body>
</html>
