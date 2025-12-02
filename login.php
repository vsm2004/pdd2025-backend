<?php
require 'config.php';
require 'validate_input.php'; // include our central validation file
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $errors = [];

    // Use validate_input.php function
    if (($r = validate_email($email)) !== true) $errors['email'] = $r;
    if (empty($password)) $errors['password'] = "Password is required.";

    if (!empty($errors)) {
        echo json_encode([
            'status' => 'error',
            'message' => 'Validation failed',
            'errors' => $errors
        ]);
        exit;
    }

    // Check if user exists
    $stmt = $conn->prepare("SELECT id, name, email, password FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();

        // Verify password
        if (password_verify($password, $user['password'])) {
            echo json_encode([
                "status" => "success",
                "message" => "Login successful.",
                "user" => [
                    "id" => $user['id'],
                    "name" => $user['name'],
                    "email" => $user['email']
                ]
            ]);
        } else {
            echo json_encode([
                "status" => "error",
                "message" => "Invalid password.",
                "options" => ["re_enter", "regenerate"]
            ]);
        }
    } else {
        echo json_encode([
            "status" => "error",
            "message" => "User not found.",
            "options" => ["re_enter"]
        ]);
    }

    $stmt->close();
    $conn->close();
    exit;

} else {
    // Existing GET logic (HTML form)
    $registered = isset($_GET['registered']) && $_GET['registered'] == 1;
    $prefill_email = $_SESSION['registered_email'] ?? '';
    ?>
    <!doctype html>
    <html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Login</title>
        <style>
            body { font-family: Arial, sans-serif; padding: 2rem; }
            .container { max-width: 400px; margin: 0 auto; }
            label { display:block; margin-top: .5rem; }
            input { width:100%; padding:.5rem; margin-top:.25rem }
            .notice { background:#e6ffed; padding:.5rem; margin-bottom:1rem; border:1px solid #b7f0c3 }
        </style>
    </head>
    <body>
    <div class="container">
        <h2>Login</h2>
        <?php if ($registered): ?>
            <div class="notice">Registration successful. Please login with your credentials.</div>
        <?php endif; ?>
        <form id="loginForm" method="POST" action="login.php">
            <label for="email">Email</label>
            <input id="email" name="email" type="email" value="<?php echo htmlspecialchars($prefill_email); ?>" required />

            <label for="password">Password</label>
            <input id="password" name="password" type="password" required />

            <button id="loginBtn" type="submit" style="margin-top:1rem;">Login</button>
            <button id="forgotBtn" type="button" style="margin-top:1rem; margin-left:.5rem;">Forgot password</button>
        </form>
    </div>
    <script>
        // Sends the email to reset_password_request_via_otp.php as JSON
        document.getElementById('forgotBtn').addEventListener('click', function(){
            const email = document.getElementById('email').value;
            if (!email) {
                alert('Please enter your email in the email field before requesting OTP');
                return;
            }

            fetch('reset_password_request_via_otp.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ email: email })
            })
            .then(r => r.json())
            .then(data => {
                if (data.status === 'success') {
                    alert(data.message || 'OTP sent to email');
                    // Optionally redirect to a page where user enters OTP
                } else {
                    alert(data.message || 'Error sending OTP');
                }
            })
            .catch(err => {
                console.error(err);
                alert('Network error while requesting OTP');
            });
        });
    </script>
    </body>
    </html>
    <?php
    exit;
}
?>
