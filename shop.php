<?php
require_once 'config/db.php';
require_once 'includes/functions.php';

$pageTitle = 'Shop';

// ---------- Build filter conditions safely (prepared statements) ----------
$conditions = [];
$params = [];

// Search query
$search = isset($_GET['q']) ? clean($_GET['q']) : '';
if ($search !== '') {
    $conditions[] = "(name LIKE ? OR description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

// Category filter (supports multiple checkboxes via category[] or single ?category=)
$selectedCategories = [];
if (!empty($_GET['category'])) {
    $selectedCategories = is_array($_GET['category']) ? $_GET['category'] : [$_GET['category']];
    $selectedCategories = array_map('clean', $selectedCategories);
    $placeholders = implode(',', array_fill(0, count($selectedCategories), '?'));
    $conditions[] = "category IN ($placeholders)";
    $params = array_merge($params, $selectedCategories);
}

// Price range filter
$minPrice = isset($_GET['min_price']) && $_GET['min_price'] !== '' ? (float) $_GET['min_price'] : null;
$maxPrice = isset($_GET['max_price']) && $_GET['max_price'] !== '' ? (float) $_GET['max_price'] : null;
if ($minPrice !== null) {
    $conditions[] = "price >= ?";
    $params[] = $minPrice;
}
if ($maxPrice !== null) {
    $conditions[] = "price <= ?";
    $params[] = $maxPrice;
}

// Sorting
$sort = $_GET['sort'] ?? 'newest';
$orderBy = match ($sort) {
    'price_low'  => 'price ASC',
    'price_high' => 'price DESC',
    'name'       => 'name ASC',
    default      => 'created_at DESC',
};

$where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';
$sql = "SELECT * FROM products $where ORDER BY $orderBy";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

// All categories (for the filter sidebar)
$allCategories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();

include 'includes/header.php';
?>

<div class="container">
  <div class="section-title">
    <h2><?php echo $search ? 'Search results for "' . e($search) . '"' : 'All Products'; ?></h2>
    <span style="color:#6b7280; font-size:14px;"><?php echo count($products); ?> products found</span>
  </div>

  <div class="shop-layout">
    <!-- ============ FILTER SIDEBAR ============ -->
    <aside class="filters-box">
      <form method="GET" action="shop.php">
        <?php if ($search): ?><input type="hidden" name="q" value="<?php echo e($search); ?>"><?php endif; ?>

        <h3>Category</h3>
        <div class="filter-group">
          <?php foreach ($allCategories as $cat): ?>
            <label>
              <input type="checkbox" name="category[]" value="<?php echo e($cat['name']); ?>"
                <?php echo in_array($cat['name'], $selectedCategories) ? 'checked' : ''; ?>>
              <?php echo e($cat['name']); ?>
            </label>
          <?php endforeach; ?>
        </div>

        <h3>Price Range (Rs.)</h3>
        <div class="filter-group">
          <input type="number" name="min_price" placeholder="Min price" value="<?php echo e($minPrice); ?>">
          <input type="number" name="max_price" placeholder="Max price" value="<?php echo e($maxPrice); ?>">
        </div>

        <h3>Sort By</h3>
        <div class="filter-group">
          <select name="sort" onchange="this.form.submit()" style="width:100%; padding:8px; border-radius:6px; border:1px solid #e5e7eb;">
            <option value="newest" <?php echo $sort === 'newest' ? 'selected' : ''; ?>>Newest</option>
            <option value="price_low" <?php echo $sort === 'price_low' ? 'selected' : ''; ?>>Price: Low to High</option>
            <option value="price_high" <?php echo $sort === 'price_high' ? 'selected' : ''; ?>>Price: High to Low</option>
            <option value="name" <?php echo $sort === 'name' ? 'selected' : ''; ?>>Name: A-Z</option>
          </select>
        </div>

        <button type="submit" class="btn btn-primary btn-block">Apply Filters</button>
        <a href="shop.php" class="btn btn-outline btn-block" style="margin-top:8px;">Clear All</a>
      </form>
    </aside>

    <!-- ============ PRODUCT GRID ============ -->
    <div>
      <?php if (empty($products)): ?>
        <div class="empty-state">
          <div class="icon">🔍</div>
          <h3>No products found</h3>
          <p>Try adjusting your filters or search term.</p>
          <a href="shop.php" class="btn btn-primary">Browse All Products</a>
        </div>
      <?php else: ?>
        <div class="product-grid">
          <?php foreach ($products as $product): ?>
            <?php include 'includes/product-card.php'; ?>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php include 'includes/footer.php'; ?>
