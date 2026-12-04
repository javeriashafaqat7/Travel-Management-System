
<?php
require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../includes/functions.php";
require_admin();

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $destinationID = (int)($_POST["destination"] ?? 0);
    $name = trim($_POST["name"] ?? "");
    $description = trim($_POST["description"] ?? "");
    $days = (int)($_POST["days"] ?? 0);
    $price = (float)($_POST["price"] ?? 0);
    $image = trim($_POST["image"] ?? "");

    if ($destinationID > 0 && $name !== "" && $days > 0 && $price > 0) {
        $s = run_query(
            $conn,
            "INSERT INTO TravelPackages
             (DestinationID, Name, Description, DurationDays, Price, ImageURL)
             VALUES (?, ?, ?, ?, ?, ?)",
            [$destinationID, $name, $description, $days, $price, $image]
        );

        flash(
            $s ? "Package added." : "Could not add package.",
            $s ? "success" : "danger"
        );
    } else {
        flash("Please enter valid package details.", "danger");
    }

    redirect("admin/packages.php");
}

if (isset($_GET["delete"])) {
    $packageID = (int)$_GET["delete"];

    if ($packageID > 0) {
        $s = run_query(
            $conn,
            "UPDATE TravelPackages SET IsActive = 0 WHERE PackageID = ?",
            [$packageID]
        );

        flash(
            $s ? "Package archived." : "Could not archive package.",
            $s ? "success" : "danger"
        );
    }

    redirect("admin/packages.php");
}

$d = query_all(
    $conn,
    "SELECT DestinationID, Name
     FROM Destinations
     WHERE IsActive = 1
     ORDER BY Name"
);

$rows = query_all(
    $conn,
    "SELECT p.*, d.Name AS DestinationName
     FROM TravelPackages p
     JOIN Destinations d ON d.DestinationID = p.DestinationID
     ORDER BY p.PackageID DESC"
);

$pageTitle = "Manage packages";
require __DIR__ . "/../includes/header.php";
?>

<section class="section-space">
    <div class="container">

        <h1 class="section-title">Travel packages</h1>

        <div class="form-card mb-4">
            <h3 class="h5">Add package</h3>

            <form method="post" class="row g-2">

                <div class="col-md-3">
                    <input class="form-control" name="name"
                           placeholder="Package name" required>
                </div>

                <div class="col-md-2">
                    <select class="form-select" name="destination" required>
                        <option value="">Destination</option>

                        <?php foreach ($d as $x): ?>
                            <option value="<?= (int)$x["DestinationID"] ?>">
                                <?= e($x["Name"]) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-2">
                    <input class="form-control" type="number"
                           name="days" min="1" placeholder="Days" required>
                </div>

                <div class="col-md-2">
                    <input class="form-control" type="number"
                           name="price" min="0.01" step="0.01"
                           placeholder="Price" required>
                </div>

                <div class="col-md-3">
                    <input class="form-control" name="image"
                           placeholder="Image URL">
                </div>

                <div class="col-12">
                    <input class="form-control" name="description"
                           placeholder="Description">
                </div>

                <div class="col-12">
                    <button class="btn btn-gold">Add package</button>
                </div>

            </form>
        </div>

        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Package</th>
                        <th>Destination</th>
                        <th>Duration</th>
                        <th>Price</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($rows as $r): ?>
                        <tr>
                            <td><?= e($r["Name"]) ?></td>
                            <td><?= e($r["DestinationName"]) ?></td>
                            <td><?= (int)$r["DurationDays"] ?> days</td>
                            <td>
                                PKR <?= number_format((float)$r["Price"], 2) ?>
                            </td>
                            <td>
                                <?php if ($r["IsActive"]): ?>
                                    <a data-confirm="Archive this package?"
                                       href="?delete=<?= (int)$r["PackageID"] ?>">
                                        Archive
                                    </a>
                                <?php else: ?>
                                    Archived
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                    <?php if (empty($rows)): ?>
                        <tr>
                            <td colspan="5">No packages found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    </div>
</section>

<?php require __DIR__ . "/../includes/footer.php"; ?>
