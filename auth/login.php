
<?php

require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../includes/functions.php";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    $user = query_one(
        $conn,
        "SELECT UserID, Name, Email, PasswordHash, Role
         FROM Users
         WHERE Email = ? AND IsActive = 1",
        [$email]
    );

    if ($user && password_verify($password, $user["PasswordHash"])) {

        session_regenerate_id(true);

        $_SESSION["user_id"] = $user["UserID"];
        $_SESSION["user_name"] = $user["Name"];
        $_SESSION["user_email"] = $user["Email"];
        $_SESSION["role"] = $user["Role"];

        redirect(
            $user["Role"] === "Admin"
                ? "admin/dashboard.php"
                : "customer/dashboard.php"
        );

    } else {
        flash("Invalid email or password.", "danger");
    }
}

$pageTitle = "Sign in";

require __DIR__ . "/../includes/header.php";

?>

<section class="section-space">
    <div class="container" style="max-width:560px">

        <div class="form-card">

            <div class="section-kicker">Welcome back</div>

            <h1 class="section-title">
                Sign in to Wayfarer
            </h1>

            <form method="post">

                <div class="mb-3">
                    <label class="form-label">Email address</label>
                    <input
                        class="form-control"
                        type="email"
                        name="email"
                        required
                    >
                </div>

                <div class="mb-3">
                    <label class="form-label">Password</label>
                    <input
                        class="form-control"
                        type="password"
                        name="password"
                        required
                    >
                </div>

                <button class="btn btn-gold w-100">
                    Sign in
                </button>

            </form>

            <p class="muted mt-3 mb-0">
                New here?
                <a href="register.php">Create an account</a>
            </p>

        </div>

    </div>
</section>

<?php require __DIR__ . "/../includes/footer.php"; ?>
