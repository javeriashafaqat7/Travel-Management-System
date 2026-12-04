
<?php
require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../includes/functions.php";
require_admin();

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $type = trim($_POST["type"] ?? "");
    $provider = trim($_POST["provider"] ?? "");
    $description = trim($_POST["description"] ?? "");
    $price = (float)($_POST["price"] ?? 0);

    if ($type !== "" && $price > 0) {
        $s = run_query(
            $conn,
            "INSERT INTO Transport
             (TransportType, ProviderName, Description, Price)
             VALUES (?, ?, ?, ?)",
            [$type, $provider, $description, $price]
        );

        flash(
            $s ? "Transport option added." : "Could not add option.",
            $s ? "success" : "danger"
        );
    } else {
        flash("Please enter a transport type and a valid price.", "danger");
    }

    redirect("admin/transport.php");
}

$rows = query_all(
    $conn,
    "SELECT * FROM Transport ORDER BY TransportID DESC"
);

$pageTitle = "Manage transport";
require __DIR__ . "/../includes/header.php";
?>

<section class="section-space">
    <div class="container">

        <h1 class="section-title">Transportation management</h1>

        <div class="form-card mb-4">
            <form method="post" class="row g-2">

                <div class="col-md-3">
                    <input class="form-control" name="type"
                           placeholder="Type (Bus, Car...)" required>
                </div>

                <div class="col-md-3">
                    <input class="form-control" name="provider"
                           placeholder="Provider">
                </div>

                <div class="col-md-3">
                    <input class="form-control" name="description"
                           placeholder="Description">
                </div>

                <div class="col-md-2">
                    <input class="form-control" name="price"
                           type="number" min="0.01" step="0.01"
                           placeholder="Price" required>
                </div>

                <div class="col-md-1">
                    <button class="btn btn-gold">Add</button>
                </div>

            </form>
        </div>

        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Type</th>
                        <th>Provider</th>
                        <th>Description</th>
                        <th>Price</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($rows as $r): ?>
                        <tr>
                            <td><?= e($r["TransportType"]) ?></td>
                            <td><?= e($r["ProviderName"]) ?></td>
                            <td><?= e($r["Description"]) ?></td>
                            <td>
                                PKR <?= number_format((float)$r["Price"], 2) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                    <?php if (empty($rows)): ?>
                        <tr>
                            <td colspan="4">No transport options found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    </div>
</section>

<?php require __DIR__ . "/../includes/footer.php"; ?>
