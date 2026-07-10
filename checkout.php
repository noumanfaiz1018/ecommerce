<?php
require_once 'config/db.php';
require_once 'includes/functions.php';
requireLogin();

$pageTitle = 'Checkout';
$userId = currentUserId();

// ---------- Load cart ----------
$stmt = $pdo->prepare("SELECT cart.quantity, products.id AS product_id, products.name, products.price, products.stock, products.image
                        FROM cart JOIN products ON cart.product_id = products.id
                        WHERE cart.user_id = ?");
$stmt->execute([$userId]);
$cartItems = $stmt->fetchAll();

if (empty($cartItems)) {
    setFlash('info', 'Your cart is empty. Add some products before checking out.');
    header('Location: shop.php');
    exit;
}

$subtotal = array_sum(array_map(fn($i) => $i['price'] * $i['quantity'], $cartItems));
$shipping = $subtotal >= 5000 ? 0 : 200;
$total = $subtotal + $shipping;

$errors = [];

// ---------- Handle order submission ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = clean($_POST['full_name'] ?? '');
    $address  = clean($_POST['address'] ?? '');
    $phone    = clean($_POST['phone'] ?? '');
    $payment  = clean($_POST['payment_method'] ?? 'cod');

    // ---------- Server-side validation ----------
    if ($fullName === '') $errors[] = 'Full name is required.';
    if ($address === '')  $errors[] = 'Delivery address is required.';
    if (!preg_match('/^[0-9+\-\s]{7,20}$/', $phone)) $errors[] = 'Please enter a valid phone number.';
    if (!in_array($payment, ['cod', 'card', 'easypaisa', 'jazzcash'])) $errors[] = 'Invalid payment method selected.';

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            // 1. Create the order
            $orderStmt = $pdo->prepare("INSERT INTO orders (user_id, total_price, status, full_name, address, phone, payment_method)
                                         VALUES (?, ?, 'pending', ?, ?, ?, ?)");
            $orderStmt->execute([$userId, $total, $fullName, $address, $phone, $payment]);
            $orderId = $pdo->lastInsertId();

            // 2. Insert order items + reduce stock
            $itemStmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
            $stockStmt = $pdo->prepare("UPDATE products SET stock = GREATEST(stock - ?, 0) WHERE id = ?");

            foreach ($cartItems as $item) {
                $itemStmt->execute([$orderId, $item['product_id'], $item['quantity'], $item['price']]);
                $stockStmt->execute([$item['quantity'], $item['product_id']]);
            }

            // 3. Clear the user's cart
            $clearStmt = $pdo->prepare("DELETE FROM cart WHERE user_id = ?");
            $clearStmt->execute([$userId]);

            $pdo->commit();

            setFlash('success', 'Your order has been placed successfully! Order #' . $orderId);
            header('Location: orders.php');
            exit;

        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = 'Something went wrong while placing your order. Please try again.';
        }
    }
}

include 'includes/header.php';
?>

<div class="container">
  <div class="section-title"><h2>Checkout</h2></div>

  <?php if (!empty($errors)): ?>
    <div class="alert alert-error">
      <?php foreach ($errors as $err) echo e($err) . '<br>'; ?>
    </div>
  <?php endif; ?>

  <div class="checkout-layout">
    <!-- ============ SHIPPING + PAYMENT FORM ============ -->
    <form method="POST" class="form-box wide" style="margin:0;" data-validate="true">
      <h2>Shipping Details</h2>
      <p class="subtitle">Enter your delivery information below.</p>

      <div class="form-group">
        <label>Full Name</label>
        <input type="text" name="full_name" required value="<?php echo e($_POST['full_name'] ?? $_SESSION['user_name'] ?? ''); ?>">
      </div>

      <div class="form-group">
        <label>Delivery Address</label>
        <textarea name="address" rows="3" required><?php echo e($_POST['address'] ?? ''); ?></textarea>
      </div>

      <div class="form-group">
        <label>Phone Number</label>
        <input type="text" name="phone" required placeholder="e.g. 03001234567" value="<?php echo e($_POST['phone'] ?? ''); ?>">
      </div>

      <div class="form-group">
        <label>Payment Method</label>
        <div class="payment-options">
          <label><input type="radio" name="payment_method" value="cod" checked> Cash on Delivery</label>
          <label><input type="radio" name="payment_method" value="card"> Credit / Debit Card (dummy sandbox)</label>
          <label><input type="radio" name="payment_method" value="easypaisa"> EasyPaisa</label>
          <label><input type="radio" name="payment_method" value="jazzcash"> JazzCash</label>
        </div>
      </div>

      <button type="submit" class="btn btn-primary btn-block">Place Order</button>
    </form>

    <!-- ============ ORDER SUMMARY ============ -->
    <div class="order-summary-box">
      <h3 style="margin-bottom:16px;">Order Summary</h3>
      <?php foreach ($cartItems as $item): ?>
        <div class="order-summary-item">
          <span><?php echo e($item['name']); ?> &times; <?php echo $item['quantity']; ?></span>
          <span><?php echo formatPrice($item['price'] * $item['quantity']); ?></span>
        </div>
      <?php endforeach; ?>
      <hr style="margin:14px 0; border:none; border-top:1px solid #e5e7eb;">
      <div class="order-summary-item"><span>Subtotal</span><span><?php echo formatPrice($subtotal); ?></span></div>
      <div class="order-summary-item"><span>Shipping</span><span><?php echo $shipping ? formatPrice($shipping) : 'FREE'; ?></span></div>
      <div class="order-summary-item" style="font-weight:700; font-size:16px; margin-top:8px;">
        <span>Total</span><span><?php echo formatPrice($total); ?></span>
      </div>
    </div>
  </div>
</div>

<?php include 'includes/footer.php'; ?>
