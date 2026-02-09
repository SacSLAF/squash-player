<?php

//Add Tournament Page

require_once "../config/db.php";
require_once "../config/auth.php";
require_once "../config/functions.php";

checkAccess('admin');

$msg = "";
$type = "success";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    try {
        if (addTournament($conn, $_POST['tname'])) {
            header("Location: add.php?success=1");
            exit;
        }
    } catch (Exception $e) {
        $msg = $e->getMessage();
        $type = "danger";
    }
}

include "../public/header.php";
?>

<div class="container mt-4">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-primary text-white py-3">
                    <h5 class="mb-0 text-center"><i class="bi bi-trophy-fill me-2"></i>Add Tournament</h5>
                </div>
                <div class="card-body p-4">

                    <?php if (isset($_GET['success'])): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="bi bi-check-circle-fill me-2"></i> Tournament added successfully.
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <?php if ($msg): ?>
                        <div class="alert alert-<?php echo $type ?> alert-dismissible fade show" role="alert">
                            <i class="bi bi-exclamation-triangle-fill me-2"></i> <?php echo $msg ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <form method="post">
                        <div class="mb-3">
                            <label class="form-label fw-bold text-secondary small uppercase">Tournament Name</label>
                            <input type="text" class="form-control" name="tname" required 
                                   placeholder="Enter tournament name (e.g. National Open)">
                            <div class="form-text mt-2">
                                The current year (<strong><?php echo date("Y"); ?></strong>) will be added automatically.
                            </div>
                        </div>

                        <div class="d-grid mt-4">
                            <button type="submit" class="btn btn-primary btn-lg shadow-sm">
                                Save Tournament
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include "../public/footer.php"; ?>