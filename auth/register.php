
<?php

require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../includes/functions.php";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $name = trim($_POST["name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $phone = trim($_POST["phone"] ?? "");
    $password = $_POST["password"] ?? "";

    if (
        $name &&
        filter_var($email, FILTER_VALIDATE_EMAIL) &&
        strlen($password) >= 8
    ) {

        // Check duplicate email
        $exists = query_one(
            $conn,
            "SELECT UserID FROM Users WHERE Email = ?",
            [$email]
        );

        if ($exists) {

            flash("This email is already registered.", "warning");

        } else {

            // Hash password
            $hash = password_hash($password, PASSWORD_DEFAULT);

            // Insert new customer
            $result = run_query(
                $conn,
                "INSERT INTO Users
                (Name, Email, Phone, PasswordHash, Role)
                VALUES (?, ?, ?, ?, 'Customer')",
                [$name, $email, $phone, $hash]
            );

            if ($result) {

                flash("Account created. Please sign in.");

                redirect("auth/login.php");

            } else {

                flash("Could not create account. Please try again.", "danger");
            }
        }

    } else {

        flash(
            "Enter valid details. Password must contain at least 8 characters.",
            "danger"
        );
    }
}

$pageTitle = "Create account";

require __DIR__ . "/../includes/header.php";

?>

<section class="section-space">

    <div class="container" style="max-width:620px">

        <div class="form-card">

            <div class="section-kicker">
                Start exploring
            </div>

            <h1 class="section-title">
                Create your account
            </h1>

            <form method="post" data-validate class="needs-validation" novalidate>

                <div class="mb-3">
                    <label class="form-label">Full name</label>
                    <input class="form-control" name="name" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Email address</label>
                    <input class="form-control" type="email" name="email" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Phone</label>
                    <input class="form-control" name="phone">
                </div>

                <div class="mb-3">
                    <label class="form-label">Password</label>
                    <input
                        class="form-control"
                        type="password"
                        name="password"
                        minlength="8"
                        required
                    >
                </div>

                <button class="btn btn-gold w-100">
                    Create account
                </button>

            </form>

            <p class="muted mt-3 mb-0">
                Already registered?
                <a href="login.php">Sign in</a>
            </p>

        </div>

    </div>

</section>

<?php require __DIR__ . "/../includes/footer.php"; ?>
