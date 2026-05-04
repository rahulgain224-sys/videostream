<?php
require_once __DIR__ . '/config.php';

try {
    $stmt = $pdo->query("SELECT * FROM videos ORDER BY created_at DESC");
    $videos = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $videos = [];
}

try {
    $stmt = $pdo->query("SELECT * FROM ads WHERE status = 1 ORDER BY RAND() LIMIT 1");
    $ad = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $ad = null;
}

try {
    $stmt = $pdo->query("SELECT * FROM banner_ads WHERE status = 1 AND position = 'left' ORDER BY RAND()");
    $leftBanners = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $leftBanners = [];
}

try {
    $stmt = $pdo->query("SELECT * FROM banner_ads WHERE status = 1 AND position = 'right' ORDER BY RAND()");
    $rightBanners = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $rightBanners = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Video Streaming</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <!-- Left Banner -->
    <div class="banner-left">
        <?php foreach ($leftBanners as $banner): ?>
            <div class="banner-content">
                <?php echo $banner['embed_code']; ?>
            </div>
        <?php endforeach; ?>
    </div>
    
    <!-- Right Banner -->
    <div class="banner-right">
        <?php foreach ($rightBanners as $banner): ?>
            <div class="banner-content">
                <?php echo $banner['embed_code']; ?>
            </div>
        <?php endforeach; ?>
    </div>
    
    <!-- Main Content -->
    <div class="main-content">
        <header class="header">
            <div class="container">
                <h1 class="logo">VideoStream</h1>
                <nav class="nav">
                    <a href="index.php" class="nav-link active">Home</a>
                </nav>
            </div>
        </header>
        
        <main class="main">
            <div class="container">
                <?php if (empty($videos)): ?>
                    <div class="empty-state">
                        <h2>No videos uploaded yet</h2>
                        <p>Check back later for new content!</p>
                    </div>
                <?php else: ?>
                    <div class="video-grid">
                        <?php foreach ($videos as $video): ?>
                            <div class="video-card" data-embed-url="<?php echo htmlspecialchars($video['embed_url']); ?>">
                                <div class="video-thumbnail">
                                    <?php if (!empty($video['thumbnail_url'])): ?>
                                        <img src="<?php echo htmlspecialchars($video['thumbnail_url']); ?>" alt="<?php echo htmlspecialchars($video['title']); ?>" class="thumbnail-image">
                                    <?php else: ?>
                                        <?php
                                        // Extract file ID from embed_url to get Google Drive thumbnail
                                        $file_id = '';
                                        if (preg_match('/\/d\/([a-zA-Z0-9_-]+)/', $video['embed_url'], $matches)) {
                                            $file_id = $matches[1];
                                        }
                                        $drive_thumbnail = 'https://drive.google.com/thumbnail?id=' . $file_id . '&sz=w640-h360';
                                        ?>
                                        <img src="<?php echo htmlspecialchars($drive_thumbnail); ?>" alt="<?php echo htmlspecialchars($video['title']); ?>" class="thumbnail-image">
                                    <?php endif; ?>
                                    <div class="play-button-overlay">▶</div>
                                </div>
                                <div class="video-info">
                                    <h3 class="video-title"><?php echo htmlspecialchars($video['title']); ?></h3>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </main>
        
        <footer class="footer">
            <div class="container">
                <p>&copy; <?php echo date('Y'); ?> VideoStream. All rights reserved.</p>
            </div>
        </footer>
    </div>
    
    <!-- Video Modal -->
    <div id="videoModal" class="video-modal">
        <div class="modal-overlay"></div>
        <div class="modal-content">
            <button class="modal-close">&times;</button>
            <div class="modal-video-container">
                <div id="adContainer" class="ad-container" style="display: none;">
                    <div id="adContent"></div>
                    <div class="ad-overlay">
                        <div class="ad-countdown">
                            <span id="countdownTimer">5</span>s
                        </div>
                        <button id="skipAdBtn" class="skip-ad-btn" style="display: none;">Skip Ad</button>
                    </div>
                </div>
                <iframe id="modalIframe" class="modal-iframe" src="" allowfullscreen frameborder="0"></iframe>
            </div>
        </div>
    </div>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const modal = document.getElementById('videoModal');
            const modalIframe = document.getElementById('modalIframe');
            const adContainer = document.getElementById('adContainer');
            const adContent = document.getElementById('adContent');
            const skipAdBtn = document.getElementById('skipAdBtn');
            const countdownTimer = document.getElementById('countdownTimer');
            const modalOverlay = document.querySelector('.modal-overlay');
            const modalClose = document.querySelector('.modal-close');
            const videoCards = document.querySelectorAll('.video-card');
            
            let countdownInterval;
            let currentVideoUrl = '';
            const SKIP_DELAY = 5; // 5 seconds before skip button appears
            
            <?php if ($ad): ?>
            const adEmbedCode = <?php echo json_encode($ad['embed_code']); ?>;
            <?php else: ?>
            const adEmbedCode = null;
            <?php endif; ?>
            
            // Open modal when card is clicked
            videoCards.forEach(function(card) {
                card.addEventListener('click', function() {
                    currentVideoUrl = this.getAttribute('data-embed-url');
                    
                    if (adEmbedCode) {
                        // Show ad first
                        modalIframe.style.display = 'none';
                        adContainer.style.display = 'block';
                        adContent.innerHTML = adEmbedCode;
                        modal.classList.add('active');
                        document.body.style.overflow = 'hidden';
                        
                        // Start countdown for skip button
                        let seconds = SKIP_DELAY;
                        countdownTimer.textContent = seconds;
                        skipAdBtn.style.display = 'none';
                        
                        countdownInterval = setInterval(function() {
                            seconds--;
                            countdownTimer.textContent = seconds;
                            
                            if (seconds <= 0) {
                                clearInterval(countdownInterval);
                                skipAdBtn.style.display = 'block';
                            }
                        }, 1000);
                    } else {
                        // No ad, show video directly
                        showVideo();
                    }
                });
            });
            
            function showVideo() {
                clearInterval(countdownInterval);
                adContainer.style.display = 'none';
                adContent.innerHTML = '';
                modalIframe.style.display = 'block';
                modalIframe.src = currentVideoUrl;
            }
            
            // Skip ad button
            skipAdBtn.addEventListener('click', function() {
                showVideo();
            });
            
            // Close modal functions
            function closeModal() {
                clearInterval(countdownInterval);
                modal.classList.remove('active');
                modalIframe.src = '';
                adContent.innerHTML = '';
                modalIframe.style.display = 'block';
                adContainer.style.display = 'none';
                document.body.style.overflow = '';
            }
            
            // Close on X button click
            modalClose.addEventListener('click', closeModal);
            
            // Close on overlay click
            modalOverlay.addEventListener('click', closeModal);
            
            // Close on ESC key
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape' && modal.classList.contains('active')) {
                    closeModal();
                }
            });
        });
    </script>
</body>
</html>
