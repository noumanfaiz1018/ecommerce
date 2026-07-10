<?php
require_once 'config/db.php';
require_once 'includes/functions.php';

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

$stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) {
    setFlash('error', 'Product not found.');
    header('Location: shop.php');
    exit;
}

$pageTitle = $product['name'];

// ---------- Handle new review submission ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    if (!isLoggedIn()) {
        setFlash('error', 'Please login to write a review.');
        header('Location: login.php');
        exit;
    }
    $rating = (int) $_POST['rating'];
    $comment = clean($_POST['comment']);

    if ($rating < 1 || $rating > 5) {
        setFlash('error', 'Please select a rating between 1 and 5.');
    } else {
        $ins = $pdo->prepare("INSERT INTO reviews (product_id, user_id, rating, comment) VALUES (?, ?, ?, ?)");
        $ins->execute([$product['id'], currentUserId(), $rating, $comment]);
        setFlash('success', 'Thank you! Your review has been posted.');
    }
    header('Location: product.php?id=' . $product['id']);
    exit;
}

// ---------- Fetch reviews ----------
$reviewStmt = $pdo->prepare("SELECT reviews.*, users.name AS reviewer_name
                              FROM reviews JOIN users ON reviews.user_id = users.id
                              WHERE product_id = ? ORDER BY reviews.created_at DESC");
$reviewStmt->execute([$product['id']]);
$reviews = $reviewStmt->fetchAll();

$avgRating = count($reviews) ? round(array_sum(array_column($reviews, 'rating')) / count($reviews), 1) : null;

// ---------- Related products (same category) ----------
$relatedStmt = $pdo->prepare("SELECT * FROM products WHERE category = ? AND id != ? LIMIT 4");
$relatedStmt->execute([$product['category'], $product['id']]);
$related = $relatedStmt->fetchAll();

// Is in wishlist?
$inWishlist = false;
if (isLoggedIn()) {
    $wStmt = $pdo->prepare("SELECT id FROM wishlist WHERE user_id = ? AND product_id = ?");
    $wStmt->execute([currentUserId(), $product['id']]);
    $inWishlist = (bool) $wStmt->fetch();
}

include 'includes/header.php';
?>

<div class="container">
  <div class="product-detail">
    <div class="product-detail-img">
      <img src="<?php echo productImage($product['image']); ?>" alt="<?php echo e($product['name']); ?>">
    </div>
    <div class="product-detail-info">
      <span class="product-category"><?php echo e($product['category']); ?></span>
      <h1><?php echo e($product['name']); ?></h1>

      <?php if ($avgRating): ?>
        <div class="stars">⭐⭐⭐⭐⭐ <?php echo $avgRating; ?> (<?php echo count($reviews); ?> reviews)</div>
      <?php else: ?>
        <div style="color:#9ca3af;">No reviews yet — be the first!</div>
      <?php endif; ?>

      <div class="price"><?php echo formatPrice($product['price']); ?></div>
      <p><?php echo nl2br(e($product['description'])); ?></p>
      <p style="margin-top:10px; font-size:14px; color:<?php echo $product['stock'] > 0 ? '#16a34a' : '#dc2626'; ?>;">
        <?php echo $product['stock'] > 0 ? '✔ In Stock (' . (int)$product['stock'] . ' available)' : '✘ Out of Stock'; ?>
      </p>

      <form action="cart.php" method="POST">
        <input type="hidden" name="product_id" value="<?php echo (int)$product['id']; ?>">
        <input type="hidden" name="action" value="add">
        <div class="qty-selector">
          <button type="button" class="qty-minus">-</button>
          <input type="number" name="quantity" value="1" min="1" max="<?php echo (int)$product['stock']; ?>">
          <button type="button" class="qty-plus">+</button>
        </div>
        <div style="display:flex; gap:12px;">
          <button type="submit" class="btn btn-primary" <?php echo $product['stock'] <= 0 ? 'disabled' : ''; ?>>Add to Cart</button>
          <?php if (isLoggedIn()): ?>
            <button type="submit" formaction="wishlist.php" name="action" value="<?php echo $inWishlist ? 'remove' : 'add'; ?>" class="btn btn-outline">
              <?php echo $inWishlist ? '❤️ In Wishlist' : '🤍 Add to Wishlist'; ?>
            </button>
          <?php endif; ?>
        </div>
      </form>
    </div>
  </div>

  <!-- ============ REVIEWS ============ -->
  <div class="section-title"><h2>Customer Reviews</h2></div>
  <div class="table-wrap" style="padding:20px; margin-bottom:30px;">
    <?php if (empty($reviews)): ?>
      <p style="color:#6b7280;">No reviews yet for this product.</p>
    <?php else: ?>
      <?php foreach ($reviews as $r): ?>
        <div style="border-bottom:1px solid #e5e7eb; padding:14px 0;">
          <strong><?php echo e($r['reviewer_name']); ?></strong>
          <span class="stars"> — <?php echo str_repeat('⭐', $r['rating']); ?></span>
          <p style="margin-top:6px; color:#374151;"><?php echo nl2br(e($r['comment'])); ?></p>
          <small style="color:#9ca3af;"><?php echo date('M d, Y', strtotime($r['created_at'])); ?></small>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>

    <?php if (isLoggedIn()): ?>
      <form method="POST" style="margin-top:20px;">
        <h3 style="margin-bottom:12px;">Write a Review</h3>
        <div class="form-group">
          <label>Rating</label>
          <select name="rating" required style="width:200px; padding:10px; border-radius:6px; border:1px solid #e5e7eb;">
            <option value="5">⭐⭐⭐⭐⭐ Excellent</option>
            <option value="4">⭐⭐⭐⭐ Good</option>
            <option value="3">⭐⭐⭐ Average</option>
            <option value="2">⭐⭐ Poor</option>
            <option value="1">⭐ Terrible</option>
          </select>
        </div>
        <div class="form-group">
          <label>Comment</label>
          <textarea name="comment" rows="3" placeholder="Share your experience with this product..."></textarea>
        </div>
        <button type="submit" name="submit_review" class="btn btn-primary">Post Review</button>
      </form>
    <?php else: ?>
      <p style="margin-top:16px;"><a href="login.php" style="color:var(--primary); font-weight:600;">Login</a> to write a review.</p>
    <?php endif; ?>
  </div>

  <!-- ============ RELATED PRODUCTS ============ -->
  <?php if (!empty($related)): ?>
    <div class="section-title"><h2>Related Products</h2></div>
    <div class="product-grid">
      <?php foreach ($related as $product): ?>
        <?php include 'includes/product-card.php'; ?>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>
