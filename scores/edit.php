<?php

//Edit Score Page

require_once "../config/db.php";
require_once "../config/auth.php";
require_once "../config/functions.php";

checkAccess('admin');

$msg = "";
$type = "success";

// 1. Sanitize and Validate ID from URL
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    header("Location: list.php");
    exit;
}

// 2. Fetch current data context using the new function
$s = getScoreById($conn, $id);

if (!$s) {
    include "../public/header.php";
    die("<div class='container mt-5'><div class='alert alert-danger shadow-sm'>
            <i class='bi bi-exclamation-triangle-fill me-2'></i> 
            <strong>Error:</strong> Score record not found. 
            <a href='list.php' class='alert-link'>Return to list</a>.
         </div></div>");
}

// 3. Process Update Logic
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['update'])) {
    $new_val = (int)$_POST['score'];
    $update_id = (int)$_POST['id'];

    try {
        if (updateScore($conn, $update_id, $new_val)) {
            $msg = "Score updated successfully!";
            $s['score'] = $new_val; // Update local variable for display in the form
        }
    } catch (Exception $e) {
        $msg = "Error: " . $e->getMessage();
        $type = "danger";
        error_log("Edit Score Error: " . $e->getMessage());
    }
}

include "../public/header.php";
?>

<div class="container mt-4">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-primary text-white py-3">
                    <h5 class="mb-0"><i class="bi bi-pencil-square me-2"></i>Edit Player Score</h5>
                </div>
                <div class="card-body p-4">

                    <?php if ($msg): ?>
                        <div class="alert alert-<?php echo $type; ?> alert-dismissible fade show" role="alert">
                            <i class="bi <?php echo $type == 'success' ? 'bi-check-circle' : 'bi-exclamation-triangle'; ?>-fill me-2"></i>
                            <?php echo $msg; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <form method="post">
                        <input type="hidden" name="id" value="<?php echo (int)$s['id']; ?>">

                        <div class="mb-3">
                            <label class="form-label text-muted small fw-bold">Player Name</label>
                            <input type="text" class="form-control bg-light border-0" 
                                   value="<?php echo htmlspecialchars($s['full_name']); ?>" readonly tabindex="-1">
                        </div>

                        <div class="mb-3">
                            <label class="form-label text-muted small fw-bold">Tournament Name</label>
                            <input type="text" class="form-control bg-light border-0" 
                                   value="<?php echo htmlspecialchars($s['tournament_name']); ?>" readonly tabindex="-1">
                        </div>

                        <hr class="my-4 text-muted opacity-25">

                        <div class="mb-4">
                            <label class="form-label fw-bold">Update Score</label>
                            <div class="input-group input-group-lg">
                                <span class="input-group-text bg-white border-primary-subtle text-primary">
                                    <i class="bi bi-speedometer2"></i>
                                </span>
                                <input type="number" name="score" class="form-control border-primary-subtle" 
                                       value="<?php echo (int)$s['score']; ?>" required autofocus min="0">
                            </div>
                        </div>

                        <div class="d-grid gap-2">
                            <button name="update" class="btn btn-primary btn-lg shadow-sm">
                                <i class="bi bi-save me-2"></i> Save Changes
                            </button>
                            <a href="list.php" class="btn btn-outline-secondary">
                                Cancel
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include "../public/footer.php"; ?>