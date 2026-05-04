<?php
require_once __DIR__ . '/config.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

// Handle logout
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: login.php");
    exit();
}

$message = '';
$messageType = '';

if (isset($_GET['success']) && $_GET['success'] == '1') {
    $message = 'Video added successfully!';
    $messageType = 'success';
}

if (isset($_GET['ad_success']) && $_GET['ad_success'] == '1') {
    $message = 'Ad added successfully!';
    $messageType = 'success';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Handle video addition
    if (isset($_POST['title']) && isset($_POST['drive_url']) && !isset($_POST['ad_title'])) {
        $title = trim($_POST['title']);
        $drive_url = trim($_POST['drive_url']);
        $thumbnail_url = isset($_POST['thumbnail_url']) ? trim($_POST['thumbnail_url']) : '';
        
        if (!empty($title) && !empty($drive_url)) {
            // Extract Google Drive file ID from URL
            $file_id = '';
            
            // Pattern 1: /d/FILE_ID/view or /d/FILE_ID/preview
            if (preg_match('/\/d\/([a-zA-Z0-9_-]+)/', $drive_url, $matches)) {
                $file_id = $matches[1];
            }
            // Pattern 2: id=FILE_ID
            elseif (preg_match('/id=([a-zA-Z0-9_-]+)/', $drive_url, $matches)) {
                $file_id = $matches[1];
            }
            
            if (!empty($file_id)) {
                $embed_url = 'https://drive.google.com/file/d/' . $file_id . '/preview';
                
                try {
                    $stmt = $pdo->prepare("INSERT INTO videos (title, drive_url, embed_url, thumbnail_url) VALUES (:title, :drive_url, :embed_url, :thumbnail_url)");
                    $stmt->bindParam(':title', $title);
                    $stmt->bindParam(':drive_url', $drive_url);
                    $stmt->bindParam(':embed_url', $embed_url);
                    $stmt->bindParam(':thumbnail_url', $thumbnail_url);
                    $stmt->execute();
                    
                    header("Location: admin.php?success=1");
                    exit();
                } catch (PDOException $e) {
                    $message = 'Error adding video: ' . $e->getMessage();
                    $messageType = 'danger';
                }
            } else {
                $message = 'Invalid Google Drive URL format. Please provide a valid URL.';
                $messageType = 'danger';
            }
        } else {
            $message = 'Please fill in all required fields.';
            $messageType = 'danger';
        }
    }
    
    // Handle ad addition
    if (isset($_POST['ad_title']) && isset($_POST['embed_code'])) {
        $ad_title = trim($_POST['ad_title']);
        $embed_code = trim($_POST['embed_code']);
        $status = isset($_POST['status']) ? 1 : 0;
        
        if (!empty($ad_title) && !empty($embed_code)) {
            try {
                $stmt = $pdo->prepare("INSERT INTO ads (title, embed_code, status) VALUES (:title, :embed_code, :status)");
                $stmt->bindParam(':title', $ad_title);
                $stmt->bindParam(':embed_code', $embed_code);
                $stmt->bindParam(':status', $status);
                $stmt->execute();
                
                header("Location: admin.php?ad_success=1");
                exit();
            } catch (PDOException $e) {
                $message = 'Error adding ad: ' . $e->getMessage();
                $messageType = 'danger';
            }
        } else {
            $message = 'Please fill in all required fields for ad.';
            $messageType = 'danger';
        }
    }
}

// Handle delete request
if (isset($_GET['delete'])) {
    $delete_id = intval($_GET['delete']);
    
    try {
        $stmt = $pdo->prepare("DELETE FROM videos WHERE id = :id");
        $stmt->bindParam(':id', $delete_id);
        $stmt->execute();
        
        $message = 'Video deleted successfully!';
        $messageType = 'success';
    } catch (PDOException $e) {
        $message = 'Error deleting video: ' . $e->getMessage();
        $messageType = 'danger';
    }
}

// Handle ad delete request
if (isset($_GET['delete_ad'])) {
    $delete_id = intval($_GET['delete_ad']);
    
    try {
        $stmt = $pdo->prepare("DELETE FROM ads WHERE id = :id");
        $stmt->bindParam(':id', $delete_id);
        $stmt->execute();
        
        $message = 'Ad deleted successfully!';
        $messageType = 'success';
    } catch (PDOException $e) {
        $message = 'Error deleting ad: ' . $e->getMessage();
        $messageType = 'danger';
    }
}

// Fetch all videos
try {
    $stmt = $pdo->query("SELECT * FROM videos ORDER BY created_at DESC");
    $videos = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $videos = [];
    $message = 'Error fetching videos: ' . $e->getMessage();
    $messageType = 'danger';
}

// Fetch all ads
try {
    $stmt = $pdo->query("SELECT * FROM ads ORDER BY created_at DESC");
    $ads = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $ads = [];
    $message = 'Error fetching ads: ' . $e->getMessage();
    $messageType = 'danger';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - Video Streaming</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body class="admin-body">
    <div class="container">
        <div class="admin-header">
            <h1 class="admin-title">Admin Panel</h1>
            <div class="admin-nav">
                <a href="admin.php" class="admin-nav-link active">Videos</a>
                <a href="manage_ads.php" class="admin-nav-link">Ads</a>
                <a href="logout.php" class="btn-logout">Logout</a>
            </div>
        </div>
        
        <?php if (!empty($message)): ?>
            <div class="alert alert-<?php echo htmlspecialchars($messageType); ?> alert-dismissible fade show" role="alert">
                <?php echo htmlspecialchars($message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        
        <div class="admin-form-container">
            <h2 class="form-title">Add New Video</h2>
            <form method="POST" action="">
                <div class="mb-3">
                    <label for="title" class="form-label">Video Title</label>
                    <input type="text" class="form-control" id="title" name="title" required>
                </div>
                <div class="mb-3">
                    <label for="drive_url" class="form-label">Google Drive URL</label>
                    <input type="text" class="form-control" id="drive_url" name="drive_url" required placeholder="https://drive.google.com/file/d/FILE_ID/view">
                </div>
                <div class="mb-3">
                    <label for="thumbnail_url" class="form-label">Thumbnail Image URL (Optional)</label>
                    <input type="text" class="form-control" id="thumbnail_url" name="thumbnail_url" placeholder="https://example.com/thumbnail.jpg">
                </div>
                <button type="submit" class="btn btn-primary btn-submit">Add Video</button>
            </form>
        </div>
        
        <div class="admin-form-container">
            <h2 class="form-title">Add New Ad</h2>
            <form method="POST" action="">
                <div class="mb-3">
                    <label for="ad_title" class="form-label">Ad Title</label>
                    <input type="text" class="form-control" id="ad_title" name="ad_title" required>
                </div>
                <div class="mb-3">
                    <label for="embed_code" class="form-label">Ad Embed Code (HTML/JS from Adsterra or other platform)</label>
                    <textarea class="form-control" id="embed_code" name="embed_code" rows="5" required placeholder="<script src='...'></script> or <iframe src='...'></iframe>"></textarea>
                    <small class="text-muted">Paste the embed code provided by your ad platform (Adsterra, PropellerAds, etc.)</small>
                </div>
                <div class="mb-3">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="status" name="status" checked>
                        <label class="form-check-label" for="status">Active</label>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary btn-submit">Add Ad</button>
            </form>
        </div>
        
        <div class="admin-table-container">
            <h2 class="table-title">Existing Videos</h2>
            <div class="table-responsive">
                <table class="table table-dark table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Title</th>
                            <th>Thumbnail</th>
                            <th>Drive URL</th>
                            <th>Embed URL</th>
                            <th>Created At</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($videos)): ?>
                            <tr>
                                <td colspan="7" class="text-center">No videos uploaded yet</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($videos as $video): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($video['id']); ?></td>
                                    <td><?php echo htmlspecialchars($video['title']); ?></td>
                                    <td>
                                        <?php if (!empty($video['thumbnail_url'])): ?>
                                            <img src="<?php echo htmlspecialchars($video['thumbnail_url']); ?>" alt="Thumbnail" style="width: 80px; height: 45px; object-fit: cover; border-radius: 4px;">
                                        <?php else: ?>
                                            <span style="color: #666;">No thumbnail</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><a href="<?php echo htmlspecialchars($video['drive_url']); ?>" target="_blank" class="url-link"><?php echo htmlspecialchars(substr($video['drive_url'], 0, 50)) . '...'; ?></a></td>
                                    <td><a href="<?php echo htmlspecialchars($video['embed_url']); ?>" target="_blank" class="url-link"><?php echo htmlspecialchars(substr($video['embed_url'], 0, 50)) . '...'; ?></a></td>
                                    <td><?php echo htmlspecialchars($video['created_at']); ?></td>
                                    <td>
                                        <a href="admin.php?delete=<?php echo htmlspecialchars($video['id']); ?>" class="btn btn-danger btn-sm btn-delete" onclick="return confirm('Are you sure you want to delete this video?');">Delete</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <div class="admin-table-container">
            <h2 class="table-title">Existing Ads</h2>
            <div class="table-responsive">
                <table class="table table-dark table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Title</th>
                            <th>Status</th>
                            <th>Created At</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($ads)): ?>
                            <tr>
                                <td colspan="5" class="text-center">No ads added yet</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($ads as $ad): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($ad['id']); ?></td>
                                    <td><?php echo htmlspecialchars($ad['title']); ?></td>
                                    <td>
                                        <?php if ($ad['status'] == 1): ?>
                                            <span style="color: #4caf50;">Active</span>
                                        <?php else: ?>
                                            <span style="color: #666;">Inactive</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($ad['created_at']); ?></td>
                                    <td>
                                        <a href="admin.php?delete_ad=<?php echo htmlspecialchars($ad['id']); ?>" class="btn btn-danger btn-sm btn-delete" onclick="return confirm('Are you sure you want to delete this ad?');">Delete</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
