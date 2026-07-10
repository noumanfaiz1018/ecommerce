<?php
require_once 'config/db.php';
require_once 'includes/functions.php';
$pageTitle = 'About Us';
include 'includes/header.php';
?>

<div class="container">
  <div class="section-title"><h2>About ShopEase</h2></div>

  <div class="table-wrap" style="padding:30px; margin-bottom:40px;">
    <p style="margin-bottom:16px;">ShopEase was founded with a simple mission: to make online shopping fast, affordable, and enjoyable for everyone. From the latest electronics to everyday fashion and home essentials, we bring together thousands of quality products under one roof.</p>
    <p style="margin-bottom:16px;">We work directly with trusted brands and sellers to ensure every product listed on our platform meets our quality standards. Our dedicated support team is available to help with anything from order tracking to returns.</p>
    <p>Whether you're shopping for a gift, restocking your home, or treating yourself, ShopEase is built to make the experience simple and secure — every step of the way.</p>
  </div>

  <div class="categories-grid" style="margin-bottom:40px;">
    <div class="category-card"><div class="icon">🚚</div>Fast Delivery</div>
    <div class="category-card"><div class="icon">🔒</div>Secure Payments</div>
    <div class="category-card"><div class="icon">↩️</div>Easy Returns</div>
    <div class="category-card"><div class="icon">🎧</div>24/7 Support</div>
  </div>
</div>

<?php include 'includes/footer.php'; ?>
