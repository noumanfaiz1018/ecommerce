<?php
require_once 'config/db.php';
require_once 'includes/functions.php';
requireLogin();

$pageTitle = 'My Orders';
$userId = currentUserId();

// View single order detail
$viewOrderId = isset($_GET['id']) ? (int) $_GET['id'] : null;

if ($viewOrderId) {
    $orderStmt = $pdo->prepare("SELECT * FROM orders WHERE id = ? AND user_id = ?");
    $orderStmt->execute([$viewOrderId, $userId]);
    $order = $orderStmt->fetch();

    if (!$order) {
        setFlash('error', 'Order not found.');
        header('Location: orders.php');
        exit;
    }

    $itemsStmt = $pdo->prepare("SELECT order_items.*, products.name, products.image
                                 FROM order_items JOIN products ON order_items.product_id = products.id
                                 WHERE order_id = ?");
    $itemsStmt->execute([$viewOrderId]);
    $orderItems = $itemsStmt->fetchAll();
}

// List of all orders
$ordersStmt = $pdo->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY date DESC");
$ordersStmt->execute([$userId]);
$orders = $ordersStmt->fetchAll();

include 'includes/header.php';
?>

<div class="container">

<?php if ($viewOrderId && isset($order)): ?>
  <div class="section-title"><h2>Order #<?php echo $order['id']; ?></h2><a href="orders.php">&larr; Back to Orders</a></div>
  <div class="table-wrap" style="padding:20px; margin-bottom:20px;">
    <p><strong>Status:</strong> <span class="badge badge-<?php echo $order['status']; ?>"><?php echo ucfirst($order['status']); ?></span></p>
    <p><strong>Date:</strong> <?php echo date('M d, Y h:i A', strtotime($order['date'])); ?></p>
    <p><strong>Delivery Address:</strong> <?php echo e($order['full_name']); ?>, <?php echo e($order['address']); ?></p>
    <p><strong>Phone:</strong> <?php echo e($order['phone']); ?></p>
    <p><strong>Payment Method:</strong> <?php echo strtoupper(e($order['payment_method'])); ?></p>
  </div>

  <div class="table-wrap">
    <table>
      <thead><tr><th>Product</th><th>Qty</th><th>Price</th><th>Subtotal</th></tr></thead>
      <tbody>
        <?php foreach ($orderItems as $item): ?>
          <tr>
            <td class="cart-product">
              <img src="<?php echo productImage($item['image']); ?>" alt="">
              <?php echo e($item['name']); ?>
            </td>
            <td><?php echo $item['quantity']; ?></td>
            <td><?php echo formatPrice($item['price']); ?></td>
            <td><?php echo formatPrice($item['price'] * $item['quantity']); ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <div class="cart-summary">
    <div class="row total"><span>Total Paid</span><span><?php echo formatPrice($order['total_price']); ?></span></div>
  </div>

<?php else: ?>
  <div class="section-title"><h2>My Orders</h2></div>

  <?php if (empty($orders)): ?>
    <div class="empty-state">
      <div class="icon">📦</div>
      <h3>You haven't placed any orders yet</h3>
      <a href="shop.php" class="btn btn-primary">Start Shopping</a>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Order #</th><th>Date</th><th>Total</th><th>Status</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($orders as $o): ?>
            <tr>
              <td>#<?php echo $o['id']; ?></td>
              <td><?php echo date('M d, Y', strtotime($o['date'])); ?></td>
              <td><?php echo formatPrice($o['total_price']); ?></td>
              <td><span class="badge badge-<?php echo $o['status']; ?>"><?php echo ucfirst($o['status']); ?></span></td>
              <td><a href="orders.php?id=<?php echo $o['id']; ?>" class="btn btn-outline btn-sm">View</a></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
<?php endif; ?>

</div>

<?php include 'includes/footer.php'; ?>
