<?php

//Rankings View Page

require_once "../config/db.php";
require_once "../config/auth.php";
require_once "../config/functions.php";
checkAccess();

$isPlayer = ($_SESSION['role'] === 'player');
$playerId = $_SESSION['player_id'] ?? 0;

$selectedYear   = $_GET['year'] ?? "";
$selectedTour   = $_GET['t_id'] ?? "";
$selectedCat    = $_GET['category'] ?? "";
$selectedGender = $_GET['gender'] ?? "";

// Fetch player context if needed
$playerCtx = $isPlayer ? getPlayerContext($conn, $playerId) : null;

include "../public/header.php";
?>

<div class="container mt-4">
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-primary text-white py-3">
            <h4 class="mb-0"><i class="bi bi-trophy me-2"></i>Tournament Rankings</h4>
        </div>
        <div class="card-body p-4">
            <form method="get">
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label fw-bold text-secondary small uppercase">Year</label>
                        <select name="year" class="form-select" required onchange="this.form.submit()">
                            <option value="">-- Select Year --</option>
                            <option value="all" <?php if($selectedYear == 'all') echo 'selected'; ?>>All Time</option>
                            <?php
                            $yQuery = $isPlayer 
                                ? "SELECT DISTINCT RIGHT(t.tournament_name,4) AS yr FROM tournaments t JOIN player_tournaments pt ON t.id = pt.tournament_id WHERE pt.player_id = $playerId"
                                : "SELECT DISTINCT RIGHT(tournament_name,4) AS yr FROM tournaments";
                            $years = mysqli_query($conn, $yQuery . " ORDER BY yr DESC");
                            while($y = mysqli_fetch_assoc($years)) {
                                $sel = ($selectedYear == $y['yr']) ? "selected" : "";
                                echo "<option value='{$y['yr']}' $sel>{$y['yr']}</option>";
                            }
                            ?>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-bold text-secondary small uppercase">Tournament</label>
                        <select name="t_id" class="form-select" <?php echo empty($selectedYear) ? 'disabled' : ''; ?>>
                            <option value="">All Tournaments</option>
                            <?php
                            if (!empty($selectedYear)) {
                                $tSql = "SELECT t.id, t.tournament_name FROM tournaments t ";
                                if($isPlayer) $tSql .= "JOIN player_tournaments pt ON t.id = pt.tournament_id ";
                                $tSql .= ($selectedYear != 'all') ? " WHERE RIGHT(t.tournament_name, 4) = '$selectedYear'" : "";
                                if($isPlayer) $tSql .= ($selectedYear != 'all' ? " AND " : " WHERE ") . "pt.player_id = $playerId";
                                
                                $tours = mysqli_query($conn, $tSql . " ORDER BY t.tournament_name ASC");
                                while($t = mysqli_fetch_assoc($tours)){
                                    $sel = ($selectedTour == $t['id']) ? "selected" : "";
                                    echo "<option value='{$t['id']}' $sel>" . htmlspecialchars($t['tournament_name']) . "</option>";
                                }
                            }
                            ?>
                        </select>
                    </div>

                    <?php if (!$isPlayer): ?>
                        <div class="col-md-2">
                            <label class="form-label fw-bold text-secondary small uppercase">Category</label>
                            <select name="category" class="form-select">
                                <option value="">All Categories</option>
                                <?php
                                $cats = mysqli_query($conn, "SELECT DISTINCT category FROM player_tournaments ORDER BY category ASC");
                                while($c = mysqli_fetch_assoc($cats)){
                                    $sel = ($selectedCat == $c['category']) ? "selected" : "";
                                    echo "<option value='{$c['category']}' $sel>{$c['category']}</option>";
                                }
                                ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label fw-bold text-secondary small uppercase">Gender</label>
                            <select name="gender" class="form-select">
                                <option value="">Both</option>
                                <option value="Boy" <?php if($selectedGender == 'Boy') echo 'selected'; ?>>Boy</option>
                                <option value="Girl" <?php if($selectedGender == 'Girl') echo 'selected'; ?>>Girl</option>
                            </select>
                        </div>
                    <?php endif; ?>

                    <div class="col d-flex align-items-end">
                        <button type="submit" name="filter_btn" class="btn btn-primary w-100 shadow-sm py-2">
                            <i class="bi bi-funnel-fill me-2"></i>Generate
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <?php
    if(isset($_GET['filter_btn']) && !empty($selectedYear)){
        $res = getRankings($conn, $selectedYear, $selectedTour, $selectedCat, $selectedGender, $isPlayer, $playerCtx);
        $playerFound = false;
        $rows = [];
        while($r = $res->fetch_assoc()){
            $rows[] = $r;
            if($isPlayer && $r['p_id'] == $playerId) $playerFound = true;
        }
    ?>

        <?php if($isPlayer && !$playerFound): ?>
            <div class="alert alert-info border-0 shadow-sm d-flex align-items-center mb-4">
                <i class="bi bi-info-circle-fill fs-4 me-3"></i>
                <div>Your score hasn't been added yet for this filter. Showing standings for <strong><?php echo $playerCtx['gender']; ?></strong>.</div>
            </div>
        <?php endif; ?>

        <div class="card shadow-sm border-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr class="text-secondary small uppercase">
                            <th class="ps-4">Rank</th>
                            <th>Category</th>
                            <th>Gender</th>
                            <th>Player Name</th>
                            <th class="text-end pe-4">Total Points</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        if(count($rows) > 0): 
                            $rank = 1; $lastCategory = "";
                            foreach($rows as $row): 
                                if ($lastCategory != $row['category']) { $rank = 1; $lastCategory = $row['category']; }
                                $isMe = ($isPlayer && $row['p_id'] == $playerId);
                        ?>
                            <tr class="<?php echo $isMe ? 'table-info' : ''; ?>">
                                <td class="ps-4">
                                    <?php if($rank <= 3): ?>
                                        <span class="badge bg-warning text-dark"><i class="bi bi-award"></i> <?php echo $rank; ?></span>
                                    <?php else: ?>
                                        <span class="text-muted ms-2"><?php echo $rank; ?></span>
                                    <?php endif; ?>
                                </td>
                                <td><span class="badge bg-info text-dark bg-opacity-10 border border-info-subtle"><?php echo htmlspecialchars($row['category']); ?></span></td>
                                <td><span class="badge <?php echo $row['gender'] == 'Boy' ? 'bg-primary' : 'bg-danger'; ?> bg-opacity-10 <?php echo $row['gender'] == 'Boy' ? 'text-primary' : 'text-danger'; ?>"><?php echo $row['gender']; ?></span></td>
                                <td class="fw-bold"><?php echo htmlspecialchars($row['full_name']); ?><?php if($isMe) echo ' <span class="badge bg-primary ms-1">Me</span>'; ?></td>
                                <td class="text-end pe-4"><span class="fs-5 fw-bold"><?php echo number_format($row['total']); ?></span></td>
                            </tr>
                        <?php $rank++; endforeach; else: ?>
                            <tr><td colspan="5" class="text-center py-5 text-muted">No ranking data found.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php } ?>
</div>

<?php include "../public/footer.php"; ?>