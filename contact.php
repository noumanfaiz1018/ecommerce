<?php
require_once 'config/db.php';
require_once 'includes/functions.php';
$pageTitle = 'Contact Us';

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = clean($_POST['name'] ?? '');
    $email = clean($_POST['email'] ?? '');
    $message = clean($_POST['message'] ?? '');

    if ($name === '') $errors[] = 'Name is required.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid email address.';
    if ($message === '') $errors[] = 'Message cannot be empty.';

    // NOTE: In a production project you would email this or store it in a
    // "contact_messages" table. Kept simple here as per project scope.
    if (empty($errors)) {
        $success = true;
    }
}

include 'includes/header.php';
?>

<div class="form-box wide">
  <h2>Get in Touch</h2>
  <p class="subtitle">Have a question or need help with an order? Send us a message.</p>

  <?php if ($success): ?>
    <div class="alert alert-success">Thanks for reaching out! We'll get back to you within 24 hours.</div>
  <?php elseif (!empty($errors)): ?>
    <div class="alert alert-error"><?php foreach ($errors as $err) echo e($err) . '<br>'; ?></div>
  <?php endif; ?>

  <form method="POST" data-validate="true">
    <div class="form-row">
      <div class="form-group">
        <label>Your Name</label>
        <input type="text" name="name" required>
      </div>
      <div class="form-group">
        <label>Email Address</label>
        <input type="email" name="email" required>
      </div>
    </div>
    <div class="form-group">
      <label>Message</label>
      <textarea name="message" rows="5" required></textarea>
    </div>
    <button type="submit" class="btn btn-primary">Send Message</button>
  </form>
</div>

<?php include 'includes/footer.php'; ?>
