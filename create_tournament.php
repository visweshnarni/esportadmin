<?php
session_start();
include "config.php";

$organizer_id = $_SESSION['user_id'] ?? 1;

$club = [];
$games = [];
$formats = [];
$club_stmt = $conn->prepare("SELECT club_name, city, state, club_logo_url FROM organizer_profiles WHERE user_id = ?");
$club_stmt->bind_param("i", $organizer_id);
$club_stmt->execute();
$club_result = $club_stmt->get_result();

if ($club_result->num_rows > 0) {
  $club_data = $club_result->fetch_assoc();
 
  $location_display = trim(($club_data['city'] ?? '') . (!empty($club_data['state']) ? ', ' . $club_data['state'] : ''));

  $club = [
    'club_name' => $club_data['club_name'] ?? 'Organizer Club',
    'location' => $location_display ?: 'N/A',
    'club_logo' => $club_data['club_logo_url'] ?? 'https://placehold.co/100x100?text=C',
  ];
} else {
  $club = [
    'club_name' => 'Default Esports Club',
    'location' => 'Unknown',
    'club_logo' => 'https://placehold.co/100x100?text=C',
  ];
}
$club_stmt->close();

$game_query = "SELECT game_id, game_name FROM games ORDER BY game_name";
$game_result = $conn->query($game_query);

if ($game_result) {
  while($row = $game_result->fetch_assoc()) {
    $games[] = $row;
  }
}

$format_query = "SELECT format_name FROM team_formats ORDER BY format_name";
$format_result = $conn->query($format_query);

if ($format_result) {
  while($row = $format_result->fetch_assoc()) {
    $formats[] = $row['format_name'];
  }
}

$conn->close();

$club_logo_src = $club['club_logo'];

$message = $_GET['message'] ?? null;
$status = $_GET['status'] ?? null;

// --- NEW LOGIC: Retrieve and clear new tournament URL from session ---
$new_url = null;
if (isset($_SESSION['new_tournament_url'])) {
    $new_url = $_SESSION['new_tournament_url'];
    unset($_SESSION['new_tournament_url']); // Clear it after retrieving
}
// ---------------------------------------------------------------------
?>
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo htmlspecialchars($club['club_name'] ?? 'Organizer'); ?> - Create Tournament</title>
 
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"/>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
 
  <style>
    body { font-family: 'Inter', sans-serif; }
    body { font-family: 'Inter', sans-serif; scrollbar-width: thin; scrollbar-color: #4b5563 #1f2937; }
    ::-webkit-scrollbar { width: 8px; }
    ::-webkit-scrollbar-track { background: #111827; }
    ::-webkit-scrollbar-thumb { background: #4b5563; border-radius: 10px; }
    .sidebar { transition: all 0.3s ease-in-out; }
    .main-content { transition: all 0.3s ease-in-out; }
    .sidebar.collapsed { min-width: 80px; }
    .sidebar.collapsed .sidebar-link-text, .sidebar.collapsed #logo-text { opacity: 0; pointer-events: none; }
    /* Style for image preview */
    #banner-preview {
      max-height: 250px; 
      width: 100%;
      object-fit: cover;
      border-radius: 8px;
    }
  </style>
</head>
<body class="bg-gray-900 text-gray-300">

<div class="flex">
 
  <?php include 'sidebar_menu.php'; ?>
  <main id="main-content" class="flex-1 p-6 lg:p-8 bg-gray-900/95">
    <div class="max-w-4xl mx-auto">
      <h1 class="text-3xl font-bold text-white mb-6">Create New Tournament 🏆 (Free)</h1>

      <div class="bg-gray-800 rounded-lg shadow-lg p-6 flex items-center gap-6 mb-8 border-l-4 border-orange-400">
        <img class="w-16 h-16 rounded-full border-2 border-gray-700 object-cover" src="<?php echo $club_logo_src; ?>" alt="Club Logo">
        <div class="flex-1">
          <h2 class="text-xl font-bold text-white"><?php echo htmlspecialchars($club['club_name']); ?></h2>
          <p class="text-gray-400 text-sm"><i class="fas fa-user-shield mr-1"></i>Organizer ID: **<?php echo $organizer_id; ?>**</p>
          <p class="text-gray-500 text-xs"><i class="fas fa-map-marker-alt mr-1"></i><?php echo htmlspecialchars($club['location']); ?></p>
        </div>
      </div>

      <?php if ($message): ?>
        <div class="p-4 mb-6 rounded-lg <?php echo $status == 'success' ? 'bg-green-500/20 text-green-300 border border-green-500' : 'bg-red-500/20 text-red-300 border border-red-500'; ?>" role="alert">
          <i class="fas <?php echo $status == 'success' ? 'fa-check-circle' : 'fa-exclamation-triangle'; ?> mr-2"></i>
          <?php echo htmlspecialchars($message); ?>
        </div>
      <?php endif; ?>

            <?php if ($new_url): ?>
                <div class="bg-gray-700 p-4 mb-6 rounded-lg border border-orange-500 flex flex-col md:flex-row items-center justify-between">
                    <span class="text-orange-300 font-medium mb-2 md:mb-0 md:mr-4">
                        <i class="fas fa-link mr-2"></i> Tournament Share Link:
                    </span>
                    <input type="text" id="share-link" value="<?php echo htmlspecialchars($new_url); ?>" 
                           readonly class="flex-grow p-2 text-sm bg-gray-900 border border-gray-600 rounded-lg text-white w-full md:w-auto mr-2">
                    <button type="button" onclick="copyLink()" class="bg-orange-500 text-white px-4 py-2 rounded-lg hover:bg-orange-600 transition-colors duration-200 mt-2 md:mt-0">
                        <i class="fas fa-copy mr-1"></i> Copy Link
                    </button>
                </div>
            <?php endif; ?>

      <div class="bg-gray-800 rounded-lg shadow-lg p-6">
        <form action="process_tournament.php" method="POST" id="tournament-form" enctype="multipart/form-data">
          <input type="hidden" name="organizer_id" value="<?php echo $organizer_id; ?>">

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">

                        <div class="md:col-span-2 space-y-6">
                            
                            <div>
                                <label for="tournament_name" class="block text-sm font-medium text-gray-400 mb-2">Tournament Name *</label>
                                <input type="text" id="tournament_name" name="tournament_name" required class="w-full p-3 bg-gray-700 border border-gray-600 rounded-lg focus:ring-orange-500 focus:border-orange-500 text-white" placeholder="e.g., Summer Showdown 2025">
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                                <div>
                                    <label class="block text-sm font-medium text-gray-400 mb-2">Games (Select one or more) *</label>
                                    <div class="bg-gray-700 border border-gray-600 rounded-lg p-3 flex flex-col gap-2 text-white h-40 overflow-y-auto">
                                        <?php if (count($games) > 0): ?>
                                            <?php foreach ($games as $game): ?>
                                                <label class="inline-flex items-center">
                                                    <input type="checkbox" name="game_ids[]" value="<?php echo htmlspecialchars($game['game_id']); ?>" class="form-checkbox h-4 w-4 text-orange-500 bg-gray-600 border-gray-500 rounded focus:ring-orange-500">
                                                    <span class="ml-2"><?php echo htmlspecialchars($game['game_name']); ?></span>
                                                </label>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <p class="text-sm text-red-400">No games found.</p>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-gray-400 mb-2">Team Format (Select one or more) *</label>
                                    <div class="bg-gray-700 border border-gray-600 rounded-lg p-3 flex flex-col gap-2 text-white h-40 overflow-y-auto">
                                        <?php if (count($formats) > 0): ?>
                                            <?php foreach ($formats as $format): ?>
                                                <label class="inline-flex items-center">
                                                    <input type="checkbox" name="formats[]" value="<?php echo htmlspecialchars($format); ?>" class="form-checkbox h-4 w-4 text-orange-500 bg-gray-600 border-gray-500 rounded focus:ring-orange-500">
                                                    <span class="ml-2"><?php echo htmlspecialchars($format); ?></span>
                                                </label>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <p class="text-sm text-red-400">No team formats found.</p>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="grid grid-cols-3 gap-6">
                                <div>
                                    <label for="max_teams" class="block text-sm font-medium text-gray-400 mb-2">Max Teams *</label>
                                    <input type="number" id="max_teams" name="max_teams" min="4" max="256" required class="w-full p-3 bg-gray-700 border border-gray-600 rounded-lg focus:ring-orange-500 focus:border-orange-500 text-white" value="32">
                                </div>
                                <div>
                                    <label for="entry_fee" class="block text-sm font-medium text-gray-400 mb-2">Entry Fee (INR) *</label>
                                    <input type="number" id="entry_fee" name="entry_fee" min="0" required class="w-full p-3 bg-gray-700 border border-gray-600 rounded-lg focus:ring-orange-500 focus:border-orange-500 text-white" value="500">
                                </div>
                                <div>
                                    <label for="prize_pool" class="block text-sm font-medium text-gray-400 mb-2">Prize Pool (INR) *</label>
                                    <input type="number" id="prize_pool" name="prize_pool" min="1000" required class="w-full p-3 bg-gray-700 border border-gray-600 rounded-lg focus:ring-orange-500 focus:border-orange-500 text-white" value="50000">
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                                <div>
                                    <label for="start_date" class="block text-sm font-medium text-gray-400 mb-2">Start Date *</label>
                                    <input type="date" id="start_date" name="start_date" required class="w-full p-3 bg-gray-700 border border-gray-600 rounded-lg focus:ring-orange-500 focus:border-orange-500 text-white">
                                </div>
                                <div>
                                    <label for="reg_deadline" class="block text-sm font-medium text-gray-400 mb-2">Registration Deadline *</label>
                                    <input type="date" id="reg_deadline" name="reg_deadline" required class="w-full p-3 bg-gray-700 border border-gray-600 rounded-lg focus:ring-orange-500 focus:border-orange-500 text-white">
                                </div>
                            </div>
                        </div>

                        <div class="md:col-span-1 border-l border-gray-700 md:pl-6 space-y-4">
                            
                            <div>
                                <label for="tournament_banner" class="block text-sm font-medium text-gray-400 mb-2">Tournament Flag / Banner (Opt.)</label>
                                <input type="file" id="tournament_banner" name="tournament_banner" accept="image/*" class="w-full text-sm text-gray-400 file:mr-4 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-orange-500 file:text-white hover:file:bg-orange-600 cursor-pointer transition duration-150">
                            </div>
                            
                            <div class="p-2 border border-gray-700 rounded-lg bg-gray-700/50 hidden" id="banner-preview-container">
                                <p class="text-xs text-gray-400 mb-2">Preview:</p>
                                <img id="banner-preview" src="" alt="Tournament Banner Preview" class="max-w-full">
                            </div>
                        </div>
                    </div>

                              <div class="mt-6">
            <label for="description" class="block text-sm font-medium text-gray-400 mb-2">Tournament Description</label>
            <textarea id="description" name="description" rows="4" class="w-full p-3 bg-gray-700 border border-gray-600 rounded-lg focus:ring-orange-500 focus:border-orange-500 text-white" placeholder="Mention rules, prize distribution, and schedule."></textarea>
          </div>

          <div class="mt-8">
            <button type="submit" class="w-full bg-green-600 text-white font-bold py-3 px-4 rounded-lg hover:bg-green-700 transition-colors duration-200 text-lg flex items-center justify-center">
              <i class="fas fa-plus-circle mr-2"></i> Create Tournament
            </button>
          </div>
        </form>
      </div>
     
    </div>
  </main>
</div>

<script>
  const toggleBtn = document.getElementById('toggleBtn');
  const sidebar = document.getElementById('sidebar');
  const mainContent = document.getElementById('main-content');
 
  mainContent.style.marginLeft = '100px';

  if (toggleBtn && sidebar && mainContent) {
    toggleBtn.addEventListener('click', () => {
      const isCollapsed = sidebar.classList.toggle('collapsed');
     
      if (isCollapsed) {
        sidebar.style.minWidth = '80px';
        mainContent.style.marginLeft = '80px';
      } else {
        sidebar.style.minWidth = '100px';
        mainContent.style.marginLeft = '100px';
      }
    });
  }

  const bannerInput = document.getElementById('tournament_banner');
  const bannerPreview = document.getElementById('banner-preview');
  const previewContainer = document.getElementById('banner-preview-container');

  bannerInput.addEventListener('change', function(event) {
    const file = event.target.files[0];
    if (file) {
      const reader = new FileReader();
      reader.onload = function(e) {
        bannerPreview.src = e.target.result;
        previewContainer.classList.remove('hidden');
      };
      reader.readAsDataURL(file);
    } else {
      bannerPreview.src = '';
      previewContainer.classList.add('hidden');
    }
  });

    function copyLink() {
        const copyText = document.getElementById("share-link");
        copyText.select();
        copyText.setSelectionRange(0, 99999); 
        navigator.clipboard.writeText(copyText.value)
            .then(() => {
                alert("Tournament link copied to clipboard!");
            })
            .catch(err => {
       
                document.execCommand("copy");
                alert("Tournament link copied to clipboard!");
            });
    }
     window.copyLink = copyLink;
</script>

</body>
</html>