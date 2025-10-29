<?php
session_start();

include "config.php";


$db_error = false;

if ($conn->connect_error) {
    $db_error = true;
}

function slugify($text) {
    $text = preg_replace('~[^\pL\d\s]+~u', '-', $text);
    $text = iconv('utf-8', 'us-ascii//TRANSLIT', $text);
    $text = preg_replace('~[-\s]+~', '-', $text);
    $text = preg_replace('~[^-\w]+~', '', $text);
    $text = trim($text, '-');
    $text = strtolower($text);
    
    return $text ?: 'tournament-event'; 
}

function handle_banner_upload($file_data, $tournament_slug) {
    if (!isset($file_data) || $file_data['error'] !== UPLOAD_ERR_OK) {
        return ''; 
    }

    $target_dir = "uploads/tournament_banners/"; 
    
    if (!is_dir($target_dir)) {
        if (!mkdir($target_dir, 0777, true)) {
            return '';
        }
    }

    $file_type = pathinfo($file_data['name'], PATHINFO_EXTENSION);
    $allowed_types = ['jpg', 'jpeg', 'png', 'gif'];
    
    if (!in_array(strtolower($file_type), $allowed_types) || $file_data['size'] > 2000000) { 
        return '';
    }

    $new_file_name = $tournament_slug . '-' . time() . '.' . $file_type;
    $target_file = $target_dir . $new_file_name;

    if (move_uploaded_file($file_data['tmp_name'], $target_file)) {
        return $target_file; 
    } else {
        return '';
    }
}

function insert_basic_tournament($conn, $data) {
    if ($conn->connect_error) {
        return false;
    }

    $sql = "INSERT INTO tournaments (organizer_user_id, tournament_name, description, max_teams, entry_fee, prize_pool, start_date, registration_deadline, status, created_at, tournament_banner_url, slug) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    
    $stmt = $conn->prepare($sql);

    if ($stmt === false) {
        return false;
    }

    $organizer_id = $data['organizer_id'];
    $tournament_name = $data['tournament_name'];
    $description = $data['description'];
    $max_teams = $data['max_teams'];
    $entry_fee = $data['entry_fee'];
    $prize_pool = $data['prize_pool'];
    $start_date = $data['start_date'];
    $reg_deadline = $data['registration_deadline'];
    $status = $data['status'];
    $created_at = $data['created_at'];
    $tournament_banner_url = $data['tournament_banner_url']; 
    $slug = $data['slug'];                                   

    $stmt->bind_param("issiddssssss", 
        $organizer_id,
        $tournament_name, 
        $description, 
        $max_teams, 
        $entry_fee, 
        $prize_pool, 
        $start_date, 
        $reg_deadline, 
        $status, 
        $created_at,
        $tournament_banner_url, 
        $slug                  
    );

    if ($stmt->execute()) {
        $new_id = $stmt->insert_id;
        $stmt->close();
        return $new_id;
    } else {
        $stmt->close();
        return false;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if ($db_error) {
        header('Location: create_tournament.php?message=Server error: Database connection is unavailable. Contact support.&status=error');
        exit;
    }

    $tournament_name = trim($_POST['tournament_name'] ?? '');
    $game_ids = $_POST['game_ids'] ?? [];
    $formats = $_POST['formats'] ?? [];

    if (empty($tournament_name) || empty($game_ids) || empty($formats)) {
        header('Location: create_tournament.php?message=Tournament Name, Game, and Format are required fields.&status=error');
        exit;
    }

    $tournament_slug = slugify($tournament_name);

    $banner_url = handle_banner_upload($_FILES['tournament_banner'] ?? [], $tournament_slug);

    $tournament_record = [
        'organizer_id' => (int)($_POST['organizer_id'] ?? 1),
        'tournament_name' => $tournament_name,
        'description' => trim($_POST['description'] ?? ''),
        'max_teams' => (int)($_POST['max_teams'] ?? 32),
        'entry_fee' => (float)($_POST['entry_fee'] ?? 0),
        'prize_pool' => (float)($_POST['prize_pool'] ?? 0),
        'start_date' => $_POST['start_date'],
        'registration_deadline' => $_POST['reg_deadline'],
        'status' => 'Open',
        'created_at' => date('Y-m-d H:i:s'),
        'tournament_banner_url' => $banner_url, 
        'slug' => $tournament_slug             
    ];

    $new_tournament_id = insert_basic_tournament($conn, $tournament_record);

    if ($new_tournament_id) {
        
        $stmt_game = $conn->prepare("INSERT INTO tournament_games (tournament_id, game_id) VALUES (?, ?)");
        if ($stmt_game) {
            foreach ($game_ids as $game_id) {
                $stmt_game->bind_param("ii", $new_tournament_id, $game_id);
                $stmt_game->execute();
            }
            $stmt_game->close();
        }

        $stmt_format = $conn->prepare("INSERT INTO tournament_formats (tournament_id, format_name) VALUES (?, ?)");
        if ($stmt_format) {
            foreach ($formats as $format_name) {
                $stmt_format->bind_param("is", $new_tournament_id, $format_name);
                $stmt_format->execute();
            }
            $stmt_format->close();
        }
        
        // Construct the full shareable URL
        $tournament_url_path = "details.php?slug=" . urlencode($tournament_slug);
        $invite_url = "http://" . $_SERVER['HTTP_HOST'] . "/tournament/" . $tournament_url_path; 

        // Store the URL in session
        $_SESSION['new_tournament_url'] = $invite_url;

        // Redirect back to the form with a general success message
        header('Location: create_tournament.php?message=Tournament created successfully!&status=success');
        exit;
    } else {
        header('Location: create_tournament.php?message=Tournament creation failed in DB. Contact support.&status=error');
        exit;
    }

} else {
    header('Location: create_tournament.php');
    exit;
}

if (isset($conn) && !$db_error) {
    $conn->close();
}