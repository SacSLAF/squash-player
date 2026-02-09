<?php
require_once "config/db.php";
require_once "config/auth.php";
checkAccess();
include "public/home_header.php"; 

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $new_pass = $_POST['new_password'];
    $confirm_pass = $_POST['confirm_password'];
    $user_id = $_SESSION['user_id'];

    if ($new_pass !== $confirm_pass) {
        $message = "<div class='alert alert-danger'>Passwords do not match!</div>";
    } else {
        $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
        $stmt->bind_param("si", $new_pass, $user_id);
        if ($stmt->execute()) {
            $message = "<div class='alert alert-success'>Password updated successfully!</div>";
        }
    }
}
?>

<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-5">
            <div class="card shadow border-0">
                <div class="card-body p-4">
                    <h4 class="fw-bold mb-4 text-center">Manage Password</h4>
                    <?php echo $message; ?>
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label small fw-bold">New Password</label>
                            <input type="password" name="new_password" class="form-control" required>
                        </div>
                        <div class="mb-4">
                            <label class="form-label small fw-bold">Confirm New Password</label>
                            <input type="password" name="confirm_password" class="form-control" required>
                        </div>
                        <button type="submit" class="btn btn-primary w-100 fw-bold">Update Password</button>
                        <a href="home.php" class="btn btn-link w-100 mt-2 text-decoration-none text-muted">Back to Dashboard</a>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include "public/home_footer.php"; ?>