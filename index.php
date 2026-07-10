<?php
require_once 'config/db.php';
require_once 'includes/functions.php';

$pageTitle = 'Home';

// Fetch categories for the category grid
$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();

// Fetch featured products (latest 8)
$featured = $pdo->query("SELECT * FROM products ORDER BY created_at DESC LIMIT 8")->fetchAll();

// Icons for categories (simple emoji mapping, falls back to a generic tag icon)
$categoryIcons = [
    'Electronics'   => '💻',
    'Fashion'       => '👗',
    'Home & Living' => '🏠',
    'Beauty'        => '💄',
    'Sports'        => '⚽',
    'Books'         => '📚',
];

include 'includes/header.php';
?>

<!-- ============ HERO BANNER ============ -->
<section class="hero">
  <div class="container hero-inner">
    <div class="hero-text">
      <h1>Big Savings, <span>Every Day.</span></h1>
      <p>Discover thousands of top-quality products across electronics, fashion, home essentials and more — all delivered fast to your door.</p>
      <a href="shop.php" class="btn btn-primary">Shop Now</a>
    </div>
    <div class="hero-img">🛍️</div>
  </div>
</section>

<div class="container">

  <!-- ============ CATEGORIES ============ -->
  <div class="section-title">
    <h2>Shop by Category</h2>
  </div>
  <div class="categories-grid">
    <?php foreach ($categories as $cat): ?>
      <a href="shop.php?category=<?php echo urlencode($cat['name']); ?>" class="category-card">
        <div class="icon"><?php echo $categoryIcons[$cat['name']] ?? '🏷️'; ?></div>
        <?php echo e($cat['name']); ?>
      </a>
    <?php endforeach; ?>
  </div>

  <!-- ============ FEATURED PRODUCTS ============ -->
  <div class="section-title">
    <h2>Featured Products</h2>
    <a href="shop.php">View All &rarr;</a>
  </div>
  <div class="product-grid">
    <?php foreach ($featured as $product): ?>
      <?php include 'includes/product-card.php'; ?>
    <?php endforeach; ?>
  </div>

</div>

<?php include 'includes/footer.php'; ?>
