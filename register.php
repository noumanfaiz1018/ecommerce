<?php
require_once 'config/db.php';
require_once 'includes/functions.php';

$pageTitle = 'Register';

// Redirect if already logged in
if (isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$errors = [];
$name = $email = $phone = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = clean($_POST['name'] ?? '');
    $email    = clean($_POST['email'] ?? '');
    $phone    = clean($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    // ---------- Server-side validation ----------
    if ($name === '') $errors[] = 'Name is required.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid email address.';
    if (strlen($password) < 6) $errors[] = 'Password must be at least 6 characters long.';
    if ($password !== $confirm) $errors[] = 'Passwords do not match.';

    // Check if email already exists
    if (empty($errors)) {
        $check = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $check->execute([$email]);
        if ($check->fetch()) {
            $errors[] = 'An account with this email already exists.';
        }
    }

    if (empty($errors)) {
        // Secure password hashing
        $hashedPassword = password_hash($password, PASSWORD_BCRYPT);

        $stmt = $pdo->prepare("INSERT INTO users (name, email, password, phone, role) VALUES (?, ?, ?, ?, 'user')");
        $stmt->execute([$name, $email, $hashedPassword, $phone]);

        setFlash('success', 'Account created successfully! Please login.');
        header('Location: login.php');
        exit;
    }
}

include 'includes/header.php';
?>

<div class="form-box">
  <h2>Create an Account</h2>
  <p class="subtitle">Join ShopEase and start shopping today.</p>

  <?php if (!empty($errors)): ?>
    <div class="alert alert-error">
      <?php foreach ($errors as $err) echo e($err) . '<br>'; ?>
    </div>
  <?php endif; ?>

  <form method="POST" data-validate="true">
    <div class="form-group">
      <label>Full Name</label>
      <input type="text" name="name" required value="<?php echo e($name); ?>">
    </div>
    <div class="form-group">
      <label>Email Address</label>
      <input type="email" name="email" required value="<?php echo e($email); ?>">
    </div>
    <div class="form-group">
      <label>Phone Number</label>
      <input type="text" name="phone" value="<?php echo e($phone); ?>">
    </div>
    <div class="form-group">
      <label>Password</label>
      <input type="password" name="password" required data-minlength="6">
    </div>
    <div class="form-group">
      <label>Confirm Password</label>
      <input type="password" name="confirm_password" required>
    </div>
    <button type="submit" class="btn btn-primary btn-block">Register</button>
  </form>

  <div class="form-footer-link">
    Already have an account? <a href="login.php">Login here</a>
  </div>
</div>

<?php include 'includes/footer.php'; ?>
