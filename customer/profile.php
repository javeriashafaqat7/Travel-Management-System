<?php
require_once __DIR__."/../config/database.php";require_once __DIR__."/../includes/functions.php";require_login();
$user=query_one($conn,"SELECT Name,Email,Phone FROM Users WHERE UserID=?",[$_SESSION["user_id"]]);
if($_SERVER["REQUEST_METHOD"]==="POST"){$name=trim($_POST["name"]??"");$phone=trim($_POST["phone"]??"");if($name){$s=run_query($conn,"UPDATE Users SET Name=?,Phone=? WHERE UserID=?",[$name,$phone,$_SESSION["user_id"]]);if($s){$_SESSION["user_name"]=$name;flash("Profile updated.");redirect("customer/profile.php");}}}
$pageTitle="My profile";require __DIR__."/../includes/header.php";
?>
<section class="section-space"><div class="container" style="max-width:650px"><div class="form-card"><div class="section-kicker">Account settings</div><h1 class="section-title">My profile</h1><form method="post"><div class="mb-3"><label class="form-label">Name</label><input class="form-control" name="name" value="<?=e($user["Name"])?>" required></div><div class="mb-3"><label class="form-label">Email</label><input class="form-control" value="<?=e($user["Email"])?>" disabled></div><div class="mb-3"><label class="form-label">Phone</label><input class="form-control" name="phone" value="<?=e($user["Phone"])?>"></div><button class="btn btn-gold">Save changes</button></form></div></div></section>
<?php require __DIR__."/../includes/footer.php";?>
