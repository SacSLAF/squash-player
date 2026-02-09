<?php

//Player Allocation Page

require_once "../config/db.php";
require_once "../config/functions.php";
require_once "../config/auth.php";

checkAccess('admin');

$msg = "";
$type = "success";

if (isset($_POST['assign'])) {
    try {
        $label = assignPlayerToTournament($conn, $_POST['player'], $_POST['tournament']);
        $msg = "<strong>Success!</strong> Player assigned as $label.";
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
                    <h5 class="mb-0 text-center"><i class="bi bi-person-plus-fill me-2"></i>Player Allocation</h5>
                </div>
                <div class="card-body p-4">

                    <?php if($msg): ?>
                        <div class="alert alert-<?php echo $type; ?> alert-dismissible fade show" role="alert">
                            <?php echo $msg; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <form method="post">
                        <div class="mb-3">
                            <label class="form-label fw-bold text-secondary small uppercase">Select Player</label>
                            <select name="player" class="form-select shadow-sm" required>
                                <option value="">-- Choose Player --</option>
                                <?php
                                $p_query = mysqli_query($conn, "SELECT id, full_name FROM players ORDER BY full_name");
                                while($row = mysqli_fetch_assoc($p_query)){
                                    echo "<option value='{$row['id']}'>" . htmlspecialchars($row['full_name']) . "</option>";
                                }
                                ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold text-secondary small uppercase">Select Tournament</label>
                            <select name="tournament" class="form-select shadow-sm" required>
                                <option value="">-- Choose Tournament --</option>
                                <?php
                                $t_query = mysqli_query($conn, "SELECT id, tournament_name FROM tournaments ORDER BY id DESC");
                                while($row = mysqli_fetch_assoc($t_query)){
                                    echo "<option value='{$row['id']}'>" . htmlspecialchars($row['tournament_name']) . "</option>";
                                }
                                ?>
                            </select>
                        </div>

                        <div class="d-grid mt-4">
                            <button type="submit" name="assign" class="btn btn-primary btn-lg shadow-sm">
                                <i class="bi bi-check2-circle me-2"></i>Save Allocation
                            </button>
                        </div>
                    </form>
                </div>
                <div class="card-footer bg-light text-center py-3">
                    <small class="text-muted">Note: Category is calculated automatically based on Date of Birth.</small>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include "../public/footer.php"; ?>