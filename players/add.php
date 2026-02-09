<?php
require_once "../config/db.php";
require_once "../config/auth.php";
require_once "../config/functions.php";

adminOnly();

$message = "";
$toastType = "success";
$generatedUser = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $data = [
        'name'   => trim($_POST['name']),
        'nic'    => trim($_POST['nic']),
        'dob'    => $_POST['dob'],
        'gender' => $_POST['gender']
    ];

    if (strtotime($data['dob']) > time()) {
        $message = "Date of birth cannot be in the future.";
        $toastType = "danger";
    } else {
        try {
            // Function now returns the username on success
            $generatedUser = registerPlayer($conn, $data);
            if ($generatedUser) {
                header("Location: add.php?success=1&user=" . urlencode($generatedUser));
                exit;
            }
        } catch (Exception $e) {
            $message = $e->getMessage();
            $toastType = "danger";
        }
    }
}

include "../public/header.php"; 
?>

<div class="container mt-4">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-primary text-white py-3 text-center">
                    <h5 class="mb-0">Register Player</h5>
                    <p class="small mb-0 opacity-75">Creates a login account automatically</p>
                </div>
                <div class="card-body p-4">

                    <?php if(isset($_GET['success'])): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="bi bi-check-circle-fill me-2"></i>
                            <strong>Success!</strong> Player registered.<br>
                            Username: <strong><?php echo htmlspecialchars($_GET['user']); ?></strong><br>
                            Password: <strong>password</strong>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <?php if($message): ?>
                        <div class="alert alert-<?php echo $toastType; ?> alert-dismissible fade show" role="alert">
                            <i class="bi bi-exclamation-triangle-fill me-2"></i>
                            <?php echo $message; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <form method="post">
                        <div class="mb-3">
                            <label class="form-label fw-bold text-secondary">Full Name</label>
                            <input type="text" class="form-control" name="name" required placeholder="Enter player's full name">
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold text-secondary">NIC Number (Optional)</label>
                            <input type="text" class="form-control" name="nic" placeholder="Leave blank for children">
                            <div class="form-text">
                                If no NIC is provided, a username will be generated from the name.
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold text-secondary">Date of Birth</label>
                                <input type="date" class="form-control" name="dob" required>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold text-secondary">Gender</label>
                                <select class="form-select" name="gender" required>
                                    <option value="">Select</option>
                                    <option value="Boy">Boy</option>
                                    <option value="Girl">Girl</option>
                                </select>
                            </div>
                        </div>

                        <div class="d-grid mt-4">
                            <button type="submit" class="btn btn-primary btn-lg shadow-sm">
                                <i class="bi bi-person-plus-fill me-2"></i>Save Player
                            </button>
                            <a href="../home.php" class="btn btn-link text-muted mt-2">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include "../public/footer.php"; ?>