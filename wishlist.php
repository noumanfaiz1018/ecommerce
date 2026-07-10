<?php
require_once 'config/db.php';
require_once 'includes/functions.php';
requireLogin();

$pageTitle = 'My Wishlist';
$userId = currentUserId();

// ---------- Handle add/remove ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $productId = (int) ($_POST['product_id'] ?? 0);
    $action = $_POST['action'] ?? '';

    if ($action === 'add' && $productId > 0) {
        $stmt = $pdo->prepare("INSERT IGNORE INTO wishlist (user_id, product_id) VALUES (?, ?)");
        $stmt->execute([$userId, $productId]);
        setFlash('success', 'Added to your wishlist.');
    } elseif ($action === 'remove' && $productId > 0) {
        $stmt = $pdo->prepare("DELETE FROM wishlist WHERE user_id = ? AND product_id = ?");
        $stmt->execute([$userId, $productId]);
        setFlash('success', 'Removed from your wishlist.');
    }

    // Redirect back to the referring page if it's part of our own site, else wishlist page
    $referer = $_SERVER['HTTP_REFERER'] ?? 'wishlist.php';
    header('Location: ' . $referer);
    exit;
}

// ---------- Fetch wishlist items ----------
$stmt = $pdo->prepare("SELECT products.* FROM wishlist
                        JOIN products ON wishlist.product_id = products.id
                        WHERE wishlist.user_id = ? ORDER BY wishlist.added_at DESC");
$stmt->execute([$userId]);
$wishlistItems = $stmt->fetchAll();

include 'includes/header.php';
?>

<div class="container">
  <div class="section-title"><h2>My Wishlist</h2></div>

  <?php if (empty($wishlistItems)): ?>
    <div class="empty-state">
      <div class="icon">🤍</div>
      <h3>Your wishlist is empty</h3>
      <p>Save products you love for later.</p>
      <a href="shop.php" class="btn btn-primary">Browse Products</a>
    </div>
  <?php else: ?>
    <div class="product-grid">
      <?php foreach ($wishlistItems as $product): ?>
        <?php include 'includes/product-card.php'; ?>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>
