<?php

//Score Entry Page

require_once "../config/db.php";
require_once "../config/auth.php";
require_once "../config/functions.php";

checkAccess('admin');

$msg = "";
$selected_player = isset($_POST['player']) ? (int)$_POST['player'] : 0;

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['save'])) {
    $p = (int)$_POST['player'];
    $t = (int)$_POST['tournament'];
    $s = (int)$_POST['score'];

    try {
        if (saveScore($conn, $p, $t, $s)) {
            $current_file = $_SERVER['PHP_SELF'];
            header("Location: $current_file?success=1"); 
            exit;
        }
    } catch (Exception $e) {
        $msg = $e->getMessage();
    }
}

include "../public/header.php";
?>

<div class="container mt-4">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-primary text-white py-3 text-center">
                    <h5 class="mb-0">Add Score</h5>
                </div>
                <div class="card-body p-4">

                    <?php if (isset($_GET['success'])): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="bi bi-check-circle-fill me-2"></i>
                            <strong>Success!</strong> Score saved successfully.
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <?php if ($msg): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="bi bi-exclamation-triangle-fill me-2"></i>
                            <?php echo $msg; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <form method="post" id="scoreForm">
                        <div class="mb-3">
                            <label class="form-label fw-bold text-secondary small uppercase">Select Player</label>
                            <select name="player" class="form-select" required onchange="this.form.submit()">
                                <option value="">Select Player</option>
                                <?php
                                $r = mysqli_query($conn, "SELECT id, full_name FROM players ORDER BY full_name ASC");
                                while ($x = mysqli_fetch_assoc($r)) {
                                    $sel = ($selected_player == $x['id']) ? "selected" : "";
                                    echo "<option value='{$x['id']}' $sel>" . htmlspecialchars($x['full_name']) . "</option>";
                                }
                                ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold text-secondary small uppercase">Select Tournament</label>
                            <select name="tournament" class="form-select" required <?php echo empty($selected_player) ? 'disabled' : ''; ?>>
                                <option value="">Select Tournament</option>
                                <?php
                                if ($selected_player) {
                                    // This query identifies tournaments the player is assigned to but has NO score yet
                                    $stmt_t = $conn->prepare("
                                        SELECT t.id, t.tournament_name 
                                        FROM tournaments t
                                        JOIN player_tournaments pt ON t.id = pt.tournament_id
                                        LEFT JOIN scores s ON (t.id = s.tournament_id AND s.player_id = ?)
                                        WHERE pt.player_id = ? AND s.id IS NULL
                                    ");
                                    $stmt_t->bind_param("ii", $selected_player, $selected_player);
                                    $stmt_t->execute();
                                    $t_res = $stmt_t->get_result();
                                    
                                    if ($t_res->num_rows === 0) {
                                        echo "<option disabled>No pending tournaments</option>";
                                    }

                                    while ($t = $t_res->fetch_assoc()) {
                                        echo "<option value='{$t['id']}'>" . htmlspecialchars($t['tournament_name']) . "</option>";
                                    }
                                }
                                ?>
                            </select>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-bold text-secondary small uppercase">Score</label>
                            <input type="number" min="0" class="form-control" name="score" placeholder="Enter points" required>
                        </div>

                        <div class="d-grid">
                            <button type="submit" name="save" class="btn btn-primary btn-lg shadow-sm">Save Score</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include "../public/footer.php"; ?>