<?php
session_start();
require_once '../db.php';

$pdo = getDBConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = 'Please fill in all fields';
    } else {
        try {
            $stmt = $pdo->prepare("SELECT id, name, email, mobile, password_hash, role FROM users WHERE email = ? OR mobile = ?");
            $stmt->execute([$email, $email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password_hash'])) {

                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_role'] = $user['role'];

                header('Location: dashboard.php');
                exit();

            } else {
                $error = 'Invalid email/mobile or password';
            }
        } catch(PDOException $e) {
            $error = 'Login failed. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Sahaay Setu</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/forms.css">
    <link rel="stylesheet" href="../css/responsive.css">
    <style>
        .alert { padding: 12px 20px; border-radius: 12px; margin-bottom: 20px; }
        .alert-error { background: #fee2e2; color: #dc2626; border-left: 4px solid #dc2626; }
        .alert-success { background: #dcfce7; color: #16a34a; border-left: 4px solid #16a34a; }
        .forgot-password { text-align: center; margin-top: 15px; }
        .forgot-password a { color: #2c7da0; text-decoration: none; font-size: 0.9rem; }
    </style>
</head>
<body>
<div id="navbar-container"></div>

<div class="form-container">
    <h2 style="text-align:center">Welcome Back <i class="fas fa-hand-peace"></i></h2>
    
    <?php if ($error): ?>
        <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
    
    <?php if ($success): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>
    
    <form id="loginForm" method="POST" action="">
        <div class="form-group">
            <label><i class="fas fa-envelope"></i> Email or Mobile Number</label>
            <input type="text" name="email" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required>
        </div>
        <div class="form-group">
            <label><i class="fas fa-lock"></i> Password</label>
            <input type="password" name="password" required>
        </div>
        <button type="submit" class="btn btn-primary btn-block">
            <i class="fas fa-arrow-right"></i> Login
        </button>
    </form>
    
    <div class="forgot-password">
        <a href="forgot-password.php"><i class="fas fa-question-circle"></i> Forgot Password?</a>
    </div>
    
    <div class="auth-alt">
        New user? <a href="register.php">Create account</a>
    </div>
</div>

<div id="footer-container"></div>

<script src="../js/main.js"></script>
<script>
    fetch('../components/navbar.php').then(r=>r.text()).then(d=>document.getElementById('navbar-container').innerHTML=d);
    fetch('../components/footer.php').then(r=>r.text()).then(d=>document.getElementById('footer-container').innerHTML=d);
</script>
</body>
</html>