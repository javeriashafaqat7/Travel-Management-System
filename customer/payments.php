<?php
require_once __DIR__."/../config/database.php";require_once __DIR__."/../includes/functions.php";require_login();
$rows=query_all($conn,"SELECT p.*,b.BookingID FROM Payments p JOIN Bookings b ON b.BookingID=p.BookingID WHERE b.UserID=? ORDER BY p.PaymentDate DESC",[$_SESSION["user_id"]]);$pageTitle="Payments";require __DIR__."/../includes/header.php";
?>
<section class="page-hero"><div class="container"><div class="eyebrow">Payment history</div><h1>My payments</h1></div></section><section class="section-space"><div class="container"><div class="table-responsive"><table class="table"><thead><tr><th>Payment</th><th>Booking</th><th>Amount</th><th>Method</th><th>Status</th><th>Date</th></tr></thead><tbody><?php foreach($rows as $p):?><tr><td>#<?=$p["PaymentID"]?></td><td>#<?=$p["BookingID"]?></td><td>PKR <?=number_format((float)$p["Amount"])?></td><td><?=e($p["PaymentMethod"])?></td><td><?=e($p["PaymentStatus"])?></td><td><?=display_date($p["PaymentDate"])?></td></tr><?php endforeach;?><?php if(!$rows):?><tr><td colspan="6">No payment records yet.</td></tr><?php endif;?></tbody></table></div></div></section>
<?php require __DIR__."/../includes/footer.php";?>
