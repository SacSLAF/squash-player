<?php
/**
 * Global Utility Functions
 * Organized by: System, Players, Tournaments, and Scores.
 */

/* ==========================================================================
   SECTION 1: SYSTEM & SESSION HELPERS
   ========================================================================== */

/**
 * Ensures a session is started if one doesn't exist already.
 */
function safeSessionStart() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

/**
 * Checks if a specific navigation link should be marked as "active".
 * @param string $path    The target link path (e.g., 'players/add.php')
 * @param string $current The current full script path from $_SERVER
 * @return string         Returns 'active' if match found
 */
function isActive($path, $current) {
    return (strpos($current, $path) !== false) ? 'active' : '';
}

/**
 * Manages session inactivity and auto-logs out idle users.
 */
function checkSessionTimeout($timeout_duration = 1800) { 
    if (session_status() === PHP_SESSION_ACTIVE && isset($_SESSION['user_id'])) {
        if (isset($_SESSION['LAST_ACTIVITY'])) {
            $elapsed = time() - $_SESSION['LAST_ACTIVITY'];
            if ($elapsed > $timeout_duration) {
                session_unset();
                session_destroy();
                
                $script = $_SERVER['SCRIPT_NAME'];
                $path = (strpos($script, 'players/') !== false || strpos($script, 'tournaments/') !== false || strpos($script, 'scores/') !== false) ? "../index.php" : "index.php";
                
                header("Location: " . $path . "?timeout=1");
                exit;
            }
        }
        $_SESSION['LAST_ACTIVITY'] = time(); 
    }
}

/* ==========================================================================
   SECTION 2: PLAYER MANAGEMENT
   ========================================================================== */

/**
 * Registers a new player and automatically creates a linked user account.
 * Supports optional NIC and auto-generates username for children.
 */
function registerPlayer($conn, $data) {
    $name   = trim($data['name']);
    $nic    = !empty($data['nic']) ? trim($data['nic']) : null; 
    $dob    = $data['dob'];
    $gender = $data['gender'];

    $conn->begin_transaction();
    try {
        // 1. Check if NIC exists (only if provided)
        if ($nic !== null) {
            $check = $conn->prepare("SELECT id FROM players WHERE nic = ?");
            $check->bind_param("s", $nic);
            $check->execute();
            if ($check->get_result()->num_rows > 0) {
                throw new Exception("A player with this NIC already exists.");
            }
        }

        // 2. Insert Player
        $stmt = $conn->prepare("INSERT INTO players (full_name, nic, dob, gender) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $name, $nic, $dob, $gender);
        if (!$stmt->execute()) throw new Exception("Failed to save player details.");

        $new_player_id = $conn->insert_id;
        
        // 3. Username Generation Logic
        if ($nic) {
            $username = $nic;
        } else {
            // Fallback: lowercase name without spaces (e.g., "John Doe" -> "johndoe")
            $base_username = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $name));
            
            // Check if username exists (rare, but possible with common names)
            $u_check = $conn->prepare("SELECT id FROM users WHERE username = ?");
            $u_check->bind_param("s", $base_username);
            $u_check->execute();
            if ($u_check->get_result()->num_rows > 0) {
                $username = $base_username . $new_player_id; // e.g., johndoe12
            } else {
                $username = $base_username;
            }
        }

        $default_password = "password"; 
        $role = "player";

        // 4. Insert User Account
        $user_stmt = $conn->prepare("INSERT INTO users (username, password, role, player_id) VALUES (?, ?, ?, ?)");
        $user_stmt->bind_param("sssi", $username, $default_password, $role, $new_player_id);

        if (!$user_stmt->execute()) throw new Exception("Failed to create user login account.");

        $conn->commit();
        return $username; // Return the generated username to show in success message

    } catch (Exception $e) {
        $conn->rollback();
        throw $e;
    }
}

/**
 * Gets a player's gender and their registered categories.
 */
function getPlayerContext($conn, $playerId) {
    $data = ['gender' => '', 'categories' => []];
    
    $stmt = $conn->prepare("SELECT gender FROM players WHERE id = ?");
    $stmt->bind_param("i", $playerId);
    $stmt->execute();
    $res = $stmt->get_result();
    if($p = $res->fetch_assoc()) $data['gender'] = $p['gender'];

    $stmt = $conn->prepare("SELECT DISTINCT category FROM player_tournaments WHERE player_id = ?");
    $stmt->bind_param("i", $playerId);
    $stmt->execute();
    $res = $stmt->get_result();
    while($c = $res->fetch_assoc()) $data['categories'][] = $c['category'];
    
    return $data;
}

/* ==========================================================================
   SECTION 3: TOURNAMENT MANAGEMENT
   ========================================================================== */

/**
 * Adds a new tournament and appends current year.
 */
function addTournament($conn, $name) {
    $name = trim($name);
    if (empty($name)) throw new Exception("Tournament name is required.");

    $year = date("Y");
    $finalName = $name . " " . $year;

    try {
        $stmt = $conn->prepare("INSERT INTO tournaments (tournament_name, year) VALUES (?, ?)");
        $stmt->bind_param("si", $finalName, $year);
        $success = $stmt->execute();
        $stmt->close();
        return $success;
    } catch (mysqli_sql_exception $e) {
        if ($conn->errno == 1062) throw new Exception("Tournament ('$finalName') already exists.");
        throw new Exception("Database error occurred.");
    }
}

/**
 * Assigns a player to a tournament and calculates their category.
 */
function assignPlayerToTournament($conn, $playerId, $tournamentId) {
    $check_stmt = $conn->prepare("SELECT id FROM player_tournaments WHERE player_id = ? AND tournament_id = ?");
    $check_stmt->bind_param("ii", $playerId, $tournamentId);
    $check_stmt->execute();
    if ($check_stmt->get_result()->num_rows > 0) {
        throw new Exception("This player is already registered for this tournament.");
    }

    $p_stmt = $conn->prepare("SELECT dob, gender FROM players WHERE id = ?");
    $p_stmt->bind_param("i", $playerId);
    $p_stmt->execute();
    $p = $p_stmt->get_result()->fetch_assoc();
    
    if (!$p) throw new Exception("Player data not found.");

    $category = getCategory($p['dob'], $p['gender']);
    
    $ins_stmt = $conn->prepare("INSERT INTO player_tournaments (player_id, tournament_id, category) VALUES (?, ?, ?)");
    $ins_stmt->bind_param("iis", $playerId, $tournamentId, $category);
    
    if ($ins_stmt->execute()) {
        return ($p['gender'] == "Boy" ? "Boys " : "Girls ") . $category;
    }
    throw new Exception("Failed to save allocation.");
}

/**
 * Calculates the tournament category based on age.
 */
function getCategory($dob, $gender) {
    if (empty($dob)) return "N/A";
    $birthDate = date_create($dob);
    if (!$birthDate) return "Invalid Date";

    $age = date_diff($birthDate, date_create('today'))->y;

    if ($age <= 9)  return "Under 9";
    if ($age <= 11) return "Under 11";
    if ($age <= 13) return "Under 13";
    if ($age <= 15) return "Under 15";
    if ($age <= 17) return "Under 17";
    return "Under 19";
}

/* ==========================================================================
   SECTION 4: SCORE & RANKING LOGIC
   ========================================================================== */

/**
 * Saves a player's score for a specific tournament.
 */
function saveScore($conn, $player_id, $tournament_id, $score) {
    if ($score < 0) throw new Exception("Score cannot be negative.");

    try {
        $stmt = $conn->prepare("INSERT INTO scores (player_id, tournament_id, score) VALUES (?, ?, ?)");
        $stmt->bind_param("iii", $player_id, $tournament_id, $score);
        return $stmt->execute();
    } catch (mysqli_sql_exception $e) {
        if ($conn->errno == 1062) throw new Exception("Score already recorded for this player in this tournament.");
        throw new Exception("Database error occurred while saving.");
    }
}

/**
 * Retrieves scores with full context and role-based filtering.
 */
function getScoresList($conn, $playerId = null, $searchTerm = '') {
    $sql = "SELECT s.id, p.full_name, p.gender, t.tournament_name, pt.category, 
                   RIGHT(t.tournament_name, 4) AS year, s.score
            FROM scores s
            JOIN players p ON s.player_id = p.id
            JOIN tournaments t ON s.tournament_id = t.id
            JOIN player_tournaments pt ON (s.player_id = pt.player_id AND s.tournament_id = pt.tournament_id)
            WHERE 1=1";

    if ($playerId) {
        $sql .= " AND p.id = ?";
    } elseif ($searchTerm) {
        $sql .= " AND p.full_name LIKE ?";
    }

    $sql .= " ORDER BY year DESC, pt.category ASC, s.score DESC";
    $stmt = $conn->prepare($sql);
    
    if ($playerId) {
        $stmt->bind_param("i", $playerId);
    } elseif ($searchTerm) {
        $likeTerm = "%$searchTerm%";
        $stmt->bind_param("s", $likeTerm);
    }

    $stmt->execute();
    return $stmt->get_result();
}

/**
 * Generates aggregated rankings for reports.
 */
function getRankings($conn, $year, $tourId, $cat, $gender, $isPlayer = false, $playerCtx = []) {
    $sql = "SELECT p.id as p_id, p.full_name, p.gender, pt.category, SUM(s.score) AS total 
            FROM scores s 
            JOIN players p ON s.player_id = p.id 
            JOIN player_tournaments pt ON (pt.player_id = p.id AND pt.tournament_id = s.tournament_id)
            JOIN tournaments t ON s.tournament_id = t.id 
            WHERE 1=1";

    $params = []; $types = "";

    if($year != 'all'){ $sql .= " AND RIGHT(t.tournament_name,4) = ?"; $params[] = $year; $types .= "s"; }
    if($tourId != ""){ $sql .= " AND t.id = ?"; $params[] = (int)$tourId; $types .= "i"; }
    
    if($isPlayer){
        $catList = "'" . implode("','", array_map([$conn, 'real_escape_string'], $playerCtx['categories'])) . "'";
        $sql .= " AND pt.category IN ($catList) AND p.gender = ?";
        $params[] = $playerCtx['gender']; $types .= "s";
    } else {
        if ($cat != "") { $sql .= " AND pt.category = ?"; $params[] = $cat; $types .= "s"; }
        if ($gender != "") { $sql .= " AND p.gender = ?"; $params[] = $gender; $types .= "s"; }
    }

    $sql .= " GROUP BY p.id, p.gender, pt.category ORDER BY pt.category ASC, total DESC";
    $stmt = $conn->prepare($sql);
    if ($types) { $stmt->bind_param($types, ...$params); }
    $stmt->execute();
    return $stmt->get_result();
}

/**
 * Score Update/Delete Utilities
 */
function getScoreById($conn, $id) {
    $stmt = $conn->prepare("SELECT s.*, p.full_name, t.tournament_name FROM scores s JOIN players p ON s.player_id = p.id JOIN tournaments t ON s.tournament_id = t.id WHERE s.id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

function updateScore($conn, $id, $new_score) {
    if ($new_score < 0) throw new Exception("Score cannot be negative.");
    $stmt = $conn->prepare("UPDATE scores SET score = ? WHERE id = ?");
    $stmt->bind_param("ii", $new_score, $id);
    return $stmt->execute();
}

function deleteScore($conn, $id) {
    $stmt = $conn->prepare("DELETE FROM scores WHERE id = ?");
    $stmt->bind_param("i", $id);
    return $stmt->execute();
}