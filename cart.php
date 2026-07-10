<?php
require_once 'config/db.php';
require_once 'includes/functions.php';

$pageTitle = 'Shopping Cart';

// ---------- Handle cart actions (add / update / remove) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Adding to cart requires login; redirect back with a message if guest
    if (!isLoggedIn()) {
        setFlash('info', 'Please login to add items to your cart.');
        header('Location: login.php');
        exit;
    }

    $userId = currentUserId();
    $action = $_POST['action'] ?? '';
    $productId = (int) ($_POST['product_id'] ?? 0);

    if ($action === 'add' && $productId > 0) {
        $qty = max(1, (int) ($_POST['quantity'] ?? 1));

        // Check product stock exists
        $check = $pdo->prepare("SELECT stock FROM products WHERE id = ?");
        $check->execute([$productId]);
        $prod = $check->fetch();

        if ($prod) {
            // If already in cart, increase quantity; else insert new row
            $existing = $pdo->prepare("SELECT id, quantity FROM cart WHERE user_id = ? AND product_id = ?");
            $existing->execute([$userId, $productId]);
            $row = $existing->fetch();

            if ($row) {
                $newQty = min($row['quantity'] + $qty, $prod['stock']);
                $upd = $pdo->prepare("UPDATE cart SET quantity = ? WHERE id = ?");
                $upd->execute([$newQty, $row['id']]);
            } else {
                $qty = min($qty, $prod['stock']);
                $ins = $pdo->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)");
                $ins->execute([$userId, $productId, $qty]);
            }
            setFlash('success', 'Product added to cart.');
        }
    } elseif ($action === 'update' && $productId > 0) {
        $qty = max(1, (int) ($_POST['quantity'] ?? 1));
        $upd = $pdo->prepare("UPDATE cart SET quantity = ? WHERE user_id = ? AND product_id = ?");
        $upd->execute([$qty, $userId, $productId]);
        setFlash('success', 'Cart updated.');
    } elseif ($action === 'remove' && $productId > 0) {
        $del = $pdo->prepare("DELETE FROM cart WHERE user_id = ? AND product_id = ?");
        $del->execute([$userId, $productId]);
        setFlash('success', 'Item removed from cart.');
    }

    header('Location: cart.php');
    exit;
}

// ---------- Fetch cart items ----------
$cartItems = [];
$total = 0;
if (isLoggedIn()) {
    $stmt = $pdo->prepare("SELECT cart.id AS cart_id, cart.quantity, products.*
                            FROM cart JOIN products ON cart.product_id = products.id
                            WHERE cart.user_id = ?
                            ORDER BY cart.added_at DESC");
    $stmt->execute([currentUserId()]);
    $cartItems = $stmt->fetchAll();
    foreach ($cartItems as $item) {
        $total += $item['price'] * $item['quantity'];
    }
}

include 'includes/header.php';
?>

<div class="container">
  <div class="section-title"><h2>Shopping Cart</h2></div>

  <?php if (!isLoggedIn()): ?>
    <div class="empty-state">
      <div class="icon">🔒</div>
      <h3>Please login to view your cart</h3>
      <a href="login.php" class="btn btn-primary">Login</a>
    </div>
  <?php elseif (empty($cartItems)): ?>
    <div class="empty-state">
      <div class="icon">🛒</div>
      <h3>Your cart is empty</h3>
      <p>Looks like you haven't added anything yet.</p>
      <a href="shop.php" class="btn btn-primary">Start Shopping</a>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table>
        <thead>
          <tr><th>Product</th><th>Price</th><th>Quantity</th><th>Subtotal</th><th></th></tr>
        </thead>
        <tbody>
          <?php foreach ($cartItems as $item): ?>
            <tr>
              <td>
                <div class="cart-product">
                  <img src="<?php echo productImage($item['image']); ?>" alt="<?php echo e($item['name']); ?>">
                  <a href="product.php?id=<?php echo $item['id']; ?>"><?php echo e($item['name']); ?></a>
                </div>
              </td>
              <td><?php echo formatPrice($item['price']); ?></td>
              <td>
                <form method="POST">
                  <input type="hidden" name="product_id" value="<?php echo $item['id']; ?>">
                  <input type="hidden" name="action" value="update">
                  <input type="number" name="quantity" value="<?php echo $item['quantity']; ?>" min="1" max="<?php echo $item['stock']; ?>" class="qty-input">
                </form>
              </td>
              <td><?php echo formatPrice($item['price'] * $item['quantity']); ?></td>
              <td>
                <form method="POST">
                  <input type="hidden" name="product_id" value="<?php echo $item['id']; ?>">
                  <input type="hidden" name="action" value="remove">
                  <button type="submit" class="remove-link confirm-delete" style="background:none;border:none;cursor:pointer;">Remove</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <div class="cart-summary">
      <div class="row"><span>Subtotal</span><span><?php echo formatPrice($total); ?></span></div>
      <div class="row"><span>Shipping</span><span><?php echo $total >= 5000 ? 'FREE' : formatPrice(200); ?></span></div>
      <div class="row total"><span>Total</span><span><?php echo formatPrice($total >= 5000 ? $total : $total + 200); ?></span></div>
      <a href="checkout.php" class="btn btn-primary btn-block" style="margin-top:16px;">Proceed to Checkout</a>
    </div>
  <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>
