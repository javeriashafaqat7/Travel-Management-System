
<?php
require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../includes/functions.php";
require_admin();

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name = trim($_POST["name"] ?? "");
    $country = trim($_POST["country"] ?? "");
    $desc = trim($_POST["description"] ?? "");
    $img = trim($_POST["image"] ?? "");

    if ($name !== "" && $country !== "") {
        $s = run_query(
            $conn,
            "INSERT INTO Destinations (Name, Country, Description, ImageURL)
             VALUES (?, ?, ?, ?)",
            [$name, $country, $desc, $img]
        );

        flash(
            $s ? "Destination added." : "Could not add destination.",
            $s ? "success" : "danger"
        );
    } else {
        flash("Destination name and country are required.", "danger");
    }

    redirect("admin/destinations.php");
}

if (isset($_GET["delete"])) {
    $destinationID = (int) $_GET["delete"];

    if ($destinationID > 0) {
        $s = run_query(
            $conn,
            "UPDATE Destinations SET IsActive = 0 WHERE DestinationID = ?",
            [$destinationID]
        );

        flash(
            $s ? "Destination archived." : "Could not archive destination.",
            $s ? "success" : "danger"
        );
    }

    redirect("admin/destinations.php");
}

$rows = query_all(
    $conn,
    "SELECT * FROM Destinations ORDER BY DestinationID DESC"
);

$pageTitle = "Manage destinations";
require __DIR__ . "/../includes/header.php";
?>

<section class="section-space">
    <div class="container">

        <div class="d-flex justify-content-between">
            <div>
                <div class="section-kicker">Administration</div>
                <h1 class="section-title">Destinations</h1>
            </div>
            <a href="dashboard.php">Dashboard</a>
        </div>

        <div class="form-card mb-4">
            <h3 class="h5">Add destination</h3>

            <form method="post" class="row g-2">
                <div class="col-md-3">
                    <input class="form-control" name="name"
                           placeholder="Destination name" required>
                </div>

                <div class="col-md-2">
                    <input class="form-control" name="country"
                           placeholder="Country" required>
                </div>

                <div class="col-md-3">
                    <input class="form-control" name="description"
                           placeholder="Short description">
                </div>

                <div class="col-md-2">
                    <input class="form-control" name="image"
                           placeholder="Image URL">
                </div>

                <div class="col-md-2">
                    <button class="btn btn-gold w-100">Add</button>
                </div>
            </form>
        </div>

        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Country</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($rows as $r): ?>
                        <tr>
                            <td><?= e($r["Name"]) ?></td>
                            <td><?= e($r["Country"]) ?></td>
                            <td>
                                <?= $r["IsActive"] ? "Active" : "Archived" ?>
                            </td>
                            <td>
                                <?php if ($r["IsActive"]): ?>
                                    <a data-confirm="Archive this destination?"
                                       href="?delete=<?= (int)$r["DestinationID"] ?>">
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
                            <td colspan="4">No destinations found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    </div>
</section>

<?php require __DIR__ . "/../includes/footer.php"; ?>
