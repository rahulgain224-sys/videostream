<?php
require_once __DIR__ . '/config.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

$message = '';
$messageType = '';

// Handle add ad
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_ad'])) {
    $title = trim($_POST['title']);
    $embed_code = trim($_POST['embed_code']);
    $status = isset($_POST['status']) ? 1 : 0;
    
    if (!empty($title) && !empty($embed_code)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO ads (title, embed_code, status) VALUES (:title, :embed_code, :status)");
            $stmt->bindParam(':title', $title);
            $stmt->bindParam(':embed_code', $embed_code);
            $stmt->bindParam(':status', $status);
            $stmt->execute();
            
            $message = 'Ad added successfully!';
            $messageType = 'success';
        } catch (PDOException $e) {
            $message = 'Error adding ad: ' . $e->getMessage();
            $messageType = 'danger';
        }
    } else {
        $message = 'Please fill in all required fields.';
        $messageType = 'danger';
    }
}

// Handle delete ad
if (isset($_GET['delete'])) {
    $delete_id = intval($_GET['delete']);
    
    try {
        $stmt = $pdo->prepare("DELETE FROM ads WHERE id = :id");
        $stmt->bindParam(':id', $delete_id);
        $stmt->execute();
        
        header("Location: manage_ads.php?deleted=1");
        exit();
    } catch (PDOException $e) {
        $message = 'Error deleting ad: ' . $e->getMessage();
        $messageType = 'danger';
    }
}

if (isset($_GET['deleted']) && $_GET['deleted'] == '1') {
    $message = 'Ad deleted successfully!';
    $messageType = 'success';
}

// Handle toggle status
if (isset($_GET['toggle'])) {
    $toggle_id = intval($_GET['toggle']);
    
    try {
        $stmt = $pdo->prepare("UPDATE ads SET status = NOT status WHERE id = :id");
        $stmt->bindParam(':id', $toggle_id);
        $stmt->execute();
        
        $message = 'Ad status updated!';
        $messageType = 'success';
    } catch (PDOException $e) {
        $message = 'Error updating ad: ' . $e->getMessage();
        $messageType = 'danger';
    }
}

// Handle banner ad addition
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_banner'])) {
    $title = trim($_POST['banner_title']);
    $position = trim($_POST['position']);
    $embed_code = trim($_POST['banner_embed_code']);
    $status = isset($_POST['banner_status']) ? 1 : 0;
    
    if (!empty($title) && !empty($position) && !empty($embed_code)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO banner_ads (title, position, embed_code, status) VALUES (:title, :position, :embed_code, :status)");
            $stmt->bindParam(':title', $title);
            $stmt->bindParam(':position', $position);
            $stmt->bindParam(':embed_code', $embed_code);
            $stmt->bindParam(':status', $status);
            $stmt->execute();
            
            $message = 'Banner ad added successfully!';
            $messageType = 'success';
        } catch (PDOException $e) {
            $message = 'Error adding banner ad: ' . $e->getMessage();
            $messageType = 'danger';
        }
    } else {
        $message = 'Please fill in all required fields for banner ad.';
        $messageType = 'danger';
    }
}

// Handle delete banner ad
if (isset($_GET['delete_banner'])) {
    $delete_id = intval($_GET['delete_banner']);
    
    try {
        $stmt = $pdo->prepare("DELETE FROM banner_ads WHERE id = :id");
        $stmt->bindParam(':id', $delete_id);
        $stmt->execute();
        
        header("Location: manage_ads.php?banner_deleted=1");
        exit();
    } catch (PDOException $e) {
        $message = 'Error deleting banner ad: ' . $e->getMessage();
        $messageType = 'danger';
    }
}

if (isset($_GET['banner_deleted']) && $_GET['banner_deleted'] == '1') {
    $message = 'Banner ad deleted successfully!';
    $messageType = 'success';
}

// Handle toggle banner status
if (isset($_GET['toggle_banner'])) {
    $toggle_id = intval($_GET['toggle_banner']);
    
    try {
        $stmt = $pdo->prepare("UPDATE banner_ads SET status = NOT status WHERE id = :id");
        $stmt->bindParam(':id', $toggle_id);
        $stmt->execute();
        
        $message = 'Banner ad status updated!';
        $messageType = 'success';
    } catch (PDOException $e) {
        $message = 'Error updating banner ad: ' . $e->getMessage();
        $messageType = 'danger';
    }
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

// Fetch all banner ads
try {
    $stmt = $pdo->query("SELECT * FROM banner_ads ORDER BY created_at DESC");
    $bannerAds = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $bannerAds = [];
    $message = 'Error fetching banner ads: ' . $e->getMessage();
    $messageType = 'danger';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Ads - Video Streaming</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body class="admin-body">
    <div class="container">
        <div class="admin-header">
            <h1 class="admin-title">Manage Ads</h1>
            <div class="admin-nav">
                <a href="admin.php" class="admin-nav-link">Videos</a>
                <a href="manage_ads.php" class="admin-nav-link active">Ads</a>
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
            <h2 class="form-title">Add New Ad</h2>
            <form method="POST" action="">
                <input type="hidden" name="add_ad" value="1">
                <div class="mb-3">
                    <label for="title" class="form-label">Ad Title</label>
                    <input type="text" class="form-control" id="title" name="title" required>
                </div>
                <div class="mb-3">
                    <label for="embed_code" class="form-label">Adsterra Embed Code (HTML/JS)</label>
                    <textarea class="form-control" id="embed_code" name="embed_code" rows="5" required placeholder="<script type='text/javascript' src='//pl...'></script>"></textarea>
                    <small class="text-muted">Paste the embed code from Adsterra or other ad platforms</small>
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
                                        <a href="manage_ads.php?toggle=<?php echo htmlspecialchars($ad['id']); ?>" class="btn btn-warning btn-sm" style="margin-right: 5px;">
                                            <?php echo $ad['status'] == 1 ? 'Disable' : 'Enable'; ?>
                                        </a>
                                        <a href="manage_ads.php?delete=<?php echo htmlspecialchars($ad['id']); ?>" class="btn btn-danger btn-sm btn-delete" onclick="return confirm('Are you sure you want to delete this ad?');">Delete</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <div class="admin-form-container">
            <h2 class="form-title">Add Banner Ad</h2>
            <form method="POST" action="">
                <input type="hidden" name="add_banner" value="1">
                <div class="mb-3">
                    <label for="banner_title" class="form-label">Banner Title</label>
                    <input type="text" class="form-control" id="banner_title" name="banner_title" required>
                </div>
                <div class="mb-3">
                    <label for="position" class="form-label">Position</label>
                    <select class="form-control" id="position" name="position" required>
                        <option value="left">Left Side</option>
                        <option value="right">Right Side</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label for="banner_embed_code" class="form-label">Banner Embed Code (HTML/JS)</label>
                    <textarea class="form-control" id="banner_embed_code" name="banner_embed_code" rows="5" required placeholder="<img src='...' /> or <script src='...'></script>"></textarea>
                    <small class="text-muted">Paste the banner ad code (image, iframe, or script)</small>
                </div>
                <div class="mb-3">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="banner_status" name="banner_status" checked>
                        <label class="form-check-label" for="banner_status">Active</label>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary btn-submit">Add Banner Ad</button>
            </form>
        </div>
        
        <div class="admin-table-container">
            <h2 class="table-title">Existing Banner Ads</h2>
            <div class="table-responsive">
                <table class="table table-dark table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Title</th>
                            <th>Position</th>
                            <th>Status</th>
                            <th>Created At</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($bannerAds)): ?>
                            <tr>
                                <td colspan="6" class="text-center">No banner ads added yet</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($bannerAds as $banner): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($banner['id']); ?></td>
                                    <td><?php echo htmlspecialchars($banner['title']); ?></td>
                                    <td><?php echo htmlspecialchars($banner['position']); ?></td>
                                    <td>
                                        <?php if ($banner['status'] == 1): ?>
                                            <span style="color: #4caf50;">Active</span>
                                        <?php else: ?>
                                            <span style="color: #666;">Inactive</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($banner['created_at']); ?></td>
                                    <td>
                                        <a href="manage_ads.php?toggle_banner=<?php echo htmlspecialchars($banner['id']); ?>" class="btn btn-warning btn-sm" style="margin-right: 5px;">
                                            <?php echo $banner['status'] == 1 ? 'Disable' : 'Enable'; ?>
                                        </a>
                                        <a href="manage_ads.php?delete_banner=<?php echo htmlspecialchars($banner['id']); ?>" class="btn btn-danger btn-sm btn-delete" onclick="return confirm('Are you sure you want to delete this banner ad?');">Delete</a>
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
