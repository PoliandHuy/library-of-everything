<?php
$conn = new mysqli('localhost', 'root', '', 'library');
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$step = 1;
$type = '';
$content = '';
$is_private = 0; // Default to public
$password = null; // Default to no password
$message = '';

// Function to check if URL is accessible
function url_is_accessible($url) {
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_NOBODY, true); // HEAD request
    curl_setopt($ch, CURLOPT_TIMEOUT, 5);   // Timeout after 5 seconds
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true); // Follow redirects
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); // Optional, disable SSL verify if needed
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

    curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    // Return true if HTTP status is 200-399 (OK or redirect)
    return ($http_code >= 200 && $http_code < 400);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['step']) && $_POST['step'] == 1 && isset($_POST['type'])) {
        $step = 2;
        $type = $_POST['type'];
    } elseif (isset($_POST['step']) && $_POST['step'] == 2 && isset($_POST['type'])) {
        $type = $_POST['type'];
        $is_private = isset($_POST['is_private']) ? 1 : 0; // Check if checkbox is ticked

        if ($type === 'texted' && !empty($_POST['text'])) {
            $content = $_POST['text'];

            // Filter bad words by replacing them with !*&^@#$%)*(
            $bad_words = array('fuck', 'niggar', 'nigger', 'kill', 'hell', 'shit', 'killer', 'stupid', 'bitch', 'dick', 'ass', 'sex', 'dick', 'pussy', 'porn', 'cum', 'penis', 'gay', 'tit', 'whore', 'jerk', 'wank', 'cock', 'fap', 'cunt', 'horny', 'anal', 'god dammit');
            $pattern = '/' . implode('|', array_map('preg_quote', $bad_words)) . '/i';
            $content = preg_replace($pattern, '!*&^@#$%)*(', $content);
        } elseif ($type === 'linked' && !empty($_POST['url'])) {
            $content = $_POST['url'];

            // Check if URL is accessible
            if (!url_is_accessible($content)) {
                $message = "The provided URL is not accessible. Please enter a valid URL.";
                $step = 2; // Stay on step 2 for correction
                $content = ''; // Clear the invalid URL
            }
        } else {
            $message = "Please fill the required fields.";
            $step = 2; // Stay on step 2 to allow correction
        }

        // Handle password for private books
        if ($is_private) {
            if (!empty($_POST['password'])) {
                $password = password_hash($_POST['password'], PASSWORD_DEFAULT); // Hash the password
            } else {
                $message = "Private books require a password.";
                $step = 2; // Stay on step 2
            }
        }

        if ($content && ($is_private == 0 || ($is_private == 1 && $password !== null))) {
            $stmt = $conn->prepare("INSERT INTO books (type, content, is_private, password) VALUES (?, ?, ?, ?)");
            $stmt->bind_param('ssis', $type, $content, $is_private, $password); // 's' for string, 'i' for integer
            if ($stmt->execute()) {
                header("Location: view.php?id=" . $stmt->insert_id);
                exit;
            } else {
                $message = "Database insert failed: " . $stmt->error;
            }
            $stmt->close();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Create New Book - Library of Everything</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .animated-form-element, .animated-button, .animated-message, .animated-back-link {
            opacity: 0;
        }
        .password-field {
            display: none; /* Hidden by default */
        }
    </style>
</head>
<body>
    <header class="animated-header">
        <h2>Create a New Book</h2>
    </header>

    <div class="container animated-container">
        <?php if ($message): ?>
            <p class="message animated-message"><?php echo htmlspecialchars($message); ?></p>
        <?php endif; ?>

        <?php if ($step == 1): ?>
            <form method="POST" class="animated-form">
                <input type="hidden" name="step" value="1" />
                <label for="type" class="animated-form-element">Choose Book Type:</label>
                <select name="type" id="type" required class="animated-form-element">
                    <option value="">--Select type--</option>
                    <option value="texted">Texted Book</option>
                    <option value="linked">Linked Book</option>
                </select>
                <button type="submit" class="animated-button">Next</button>
            </form>

        <?php elseif ($step == 2): ?>
            <form method="POST" class="animated-form" id="createBookForm">
                <input type="hidden" name="step" value="2" />
                <input type="hidden" name="type" value="<?php echo htmlspecialchars($type); ?>" />
                <?php if ($type === 'texted'): ?>
                    <label for="text" class="animated-form-element">Enter Text Content:</label>
                    <textarea name="text" id="text" required class="animated-form-element"><?php echo htmlspecialchars($content); ?></textarea>
                <?php else: /* type === 'linked' */ ?>
                    <label for="url" class="animated-form-element">Enter URL:</label>
                    <input type="text" name="url" id="url" placeholder="https://example.com" required class="animated-form-element" value="<?php echo htmlspecialchars($content); ?>" />
                <?php endif; ?>

                <label class="animated-form-element" style="margin-top: 20px;">
                    <input type="checkbox" name="is_private" id="is_private" <?php echo $is_private ? 'checked' : ''; ?>> Make this book private
                </label>
                
                <div id="passwordField" class="password-field animated-form-element" style="margin-top: 10px;">
                    <label for="password">Set Password:</label>
                    <input type="password" name="password" id="password" autocomplete="new-password">
                </div>

                <button type="submit" class="animated-button">Create Book</button>
            </form>
            <a href="create.php" class="button animated-button">Start Over</a>
        <?php endif; ?>

        <a href="index.php" class="back-link animated-back-link">← Back to Library</a>
    </div>

    <footer class="footer animated-footer">© 2025 Library of Everything</footer>

    <script type="module">
        document.addEventListener('DOMContentLoaded', () => {
            // Existing animations
            const formElements = document.querySelectorAll('.animated-form-element');
            formElements.forEach((el, index) => {
                el.style.animation = `fadeInUp 0.6s ease-out ${0.2 + index * 0.1}s forwards`;
            });

            const buttons = document.querySelectorAll('.animated-button');
            buttons.forEach((btn, index) => {
                btn.style.animation = `popIn 0.6s ease-out ${0.4 + index * 0.1}s forwards`;
            });

            const message = document.querySelector('.animated-message');
            if (message) {
                message.style.animation = `fadeInUp 0.6s ease-out 0.3s forwards`;
            }

            const backLink = document.querySelector('.animated-back-link');
            if (backLink) {
                backLink.style.animation = `fadeInUp 0.6s ease-out 0.6s forwards`;
            }

            // Private book password field toggle
            const isPrivateCheckbox = document.getElementById('is_private');
            const passwordField = document.getElementById('passwordField');
            const passwordInput = document.getElementById('password');

            function togglePasswordField() {
                if (isPrivateCheckbox.checked) {
                    passwordField.style.display = 'block';
                    passwordInput.setAttribute('required', 'required');
                } else {
                    passwordField.style.display = 'none';
                    passwordInput.removeAttribute('required');
                    passwordInput.value = ''; // Clear password when not private
                }
            }

            if (isPrivateCheckbox) {
                isPrivateCheckbox.addEventListener('change', togglePasswordField);
                // Initial check in case of a POST back where checkbox was checked
                togglePasswordField();
            }

            // Client-side URL validation for 'linked' type
            const createBookForm = document.getElementById('createBookForm');
            const urlInput = document.getElementById('url');

            if (createBookForm && urlInput) {
                createBookForm.addEventListener('submit', function(event) {
                    if (urlInput.value && !isValidUrl(urlInput.value)) {
                        alert('Please enter a valid URL (e.g., https://example.com or http://example.com).');
                        event.preventDefault(); // Stop form submission
                    }
                });
            }

            function isValidUrl(string) {
                try {
                    new URL(string);
                    return true;
                } catch (e) {
                    return false;
                }
            }
        });
    </script>
</body>
</html>
<?php $conn->close(); ?>
