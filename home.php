<?php 
require_once "config/auth.php"; 
checkAccess(); // Ensure user is logged in
include "public/home_header.php"; 

$role = $_SESSION['role'];
?>

<div class="text-center mb-5">
    <h2 class="fw-bold">Sri Lanka Air Force Squash</h2>
    <p class="text-muted">Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?> (<?php echo ucfirst($role); ?>)</p>
</div>

<div class="row g-4">

    <?php if ($role === 'admin'): ?>
    <div class="col-md-4">
        <a href="players/add.php" class="text-decoration-none">
            <div class="card shadow-sm h-100 dashboard-card border-0">
                <div class="card-body text-center">
                    <i class="bi bi-person-plus fs-1 text-primary mb-3 d-block"></i>
                    <h5>Register Player</h5>
                    <p class="text-muted small">Add new players to the system</p>
                </div>
            </div>
        </a>
    </div>

    <div class="col-md-4">
        <a href="tournaments/add.php" class="text-decoration-none">
            <div class="card shadow-sm h-100 dashboard-card border-0">
                <div class="card-body text-center">
                    <i class="bi bi-trophy fs-1 text-primary mb-3 d-block"></i>
                    <h5>Add Tournament</h5>
                    <p class="text-muted small">Create yearly tournaments</p>
                </div>
            </div>
        </a>
    </div>

    <div class="col-md-4">
        <a href="tournaments/assign.php" class="text-decoration-none">
            <div class="card shadow-sm h-100 dashboard-card border-0">
                <div class="card-body text-center">
                    <i class="bi bi-people fs-1 text-primary mb-3 d-block"></i>
                    <h5>Assign Players</h5>
                    <p class="text-muted small">Attach players to categories</p>
                </div>
            </div>
        </a>
    </div>

    <div class="col-md-4">
        <a href="scores/add.php" class="text-decoration-none">
            <div class="card shadow-sm h-100 dashboard-card border-0">
                <div class="card-body text-center">
                    <i class="bi bi-plus-circle fs-1 text-primary mb-3 d-block"></i>
                    <h5>Enter Scores</h5>
                    <p class="text-muted small">Record match scores</p>
                </div>
            </div>
        </a>
    </div>
    <?php endif; ?>

    <div class="col-md-4">
        <a href="scores/list.php" class="text-decoration-none">
            <div class="card shadow-sm h-100 dashboard-card border-0">
                <div class="card-body text-center">
                    <i class="bi bi-list-check fs-1 text-primary mb-3 d-block"></i>
                    <h5><?php echo ($role === 'admin') ? 'View Scores' : 'My Scores'; ?></h5>
                    <p class="text-muted small">Check tournament history</p>
                </div>
            </div>
        </a>
    </div>

    <div class="col-md-4">
        <a href="scores/view.php" class="text-decoration-none">
            <div class="card shadow-sm h-100 dashboard-card border-0">
                <div class="card-body text-center">
                    <i class="bi bi-star-fill fs-1 text-primary mb-3 d-block"></i>
                    <h5>Rankings</h5>
                    <p class="text-muted small">Live category rankings</p>
                </div>
            </div>
        </a>
    </div>

</div>

<style>
.dashboard-card { transition: .2s; cursor: pointer; }
.dashboard-card:hover { transform: translateY(-6px); box-shadow: 0 10px 20px rgba(0,0,0,.15) !important; }
</style>

<?php include "public/home_footer.php"; ?>