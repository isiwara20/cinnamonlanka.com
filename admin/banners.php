<?php
$currentPage = 'banners';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../dal/BannerDAL.php';

if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    header('Location: ' . BASE_URL . 'login.php');
    exit;
}

$bannerDAL = new BannerDAL();
$adminName = $_SESSION['user_name'] ?? 'Admin';
$flash = admin_flash_consume();
$message = $flash['message'];

/**
 * Handle banner image upload (shared by create & edit actions).
 *
 * @return array{path:?string,error:?string}
 */
function admin_handle_banner_image_upload(string $field = 'banner_image'): array
{
    if (empty($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
        return ['path' => null, 'error' => null];
    }
    $file = $_FILES[$field];
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['path' => null, 'error' => 'Image upload failed (code ' . (int)$file['error'] . ').'];
    }
    $allowed = ['image/jpeg', 'image/png', 'image/webp'];
    if (!in_array($file['type'], $allowed, true) || $file['size'] >= 8 * 1024 * 1024) {
        return ['path' => null, 'error' => 'Please select a valid image (JPG, PNG, or WEBP under 8MB).'];
    }
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $filename = 'banner_' . time() . '_' . uniqid() . '.' . $ext;
    $dest = __DIR__ . '/../assets/uploads/banners/' . $filename;
    if (!is_dir(dirname($dest))) {
        mkdir(dirname($dest), 0755, true);
    }
    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        return ['path' => null, 'error' => 'Could not move uploaded banner image.'];
    }
    require_once __DIR__ . '/../services/ImageOptimizer.php';
    $optimizedPath = ImageOptimizer::optimizeBanner($dest);
    return ['path' => 'assets/uploads/banners/' . basename($optimizedPath), 'error' => null];
}

/**
 * Handle banner video upload (shared by create & edit actions).
 *
 * @return array{path:?string,error:?string}
 */
function admin_handle_banner_video_upload(string $field = 'banner_video'): array
{
    if (empty($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
        return ['path' => null, 'error' => null];
    }
    $vFile = $_FILES[$field];
    if ($vFile['error'] !== UPLOAD_ERR_OK) {
        return ['path' => null, 'error' => 'Video upload failed (code ' . (int)$vFile['error'] . ').'];
    }
    $vAllowed = ['video/mp4', 'video/webm', 'video/ogg', 'video/quicktime'];
    $vExt = strtolower(pathinfo($vFile['name'], PATHINFO_EXTENSION));
    $validExts = ['mp4', 'webm', 'ogg', 'mov'];
    if ((!in_array($vFile['type'], $vAllowed, true) && !in_array($vExt, $validExts, true)) || $vFile['size'] >= 60 * 1024 * 1024) {
        return ['path' => null, 'error' => 'Video file too large or unsupported format. Max 60MB MP4/WEBM/MOV.'];
    }
    $vFilename = 'video_' . time() . '_' . uniqid() . '.' . $vExt;
    $vDest = __DIR__ . '/../assets/uploads/videos/' . $vFilename;
    if (!is_dir(dirname($vDest))) {
        mkdir(dirname($vDest), 0755, true);
    }
    if (!move_uploaded_file($vFile['tmp_name'], $vDest)) {
        return ['path' => null, 'error' => 'Could not save uploaded video file.'];
    }
    return ['path' => 'assets/uploads/videos/' . $vFilename, 'error' => null];
}

// Handle upload (Create)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'upload') {
    $uploadMessage = 'An error occurred while saving the banner.';
    $uploadType = 'error';

    $mediaType = ($_POST['media_type'] ?? 'image') === 'video' ? 'video' : 'image';
    $title = trim($_POST['title'] ?? '');
    $subtitle = trim($_POST['subtitle'] ?? '');
    $buttonText = trim($_POST['button_text'] ?? 'Explore Now');
    $link = trim($_POST['link'] ?? '');
    $sortOrder = (int)($_POST['sort_order'] ?? 0);
    $videoUrl = trim($_POST['video_url'] ?? '');

    $imgResult = admin_handle_banner_image_upload('banner_image');
    $bannerImagePath = $imgResult['path'] ?? '';

    if ($mediaType === 'video') {
        $vidResult = admin_handle_banner_video_upload('banner_video');
        if ($vidResult['error'] !== null) {
            $uploadMessage = $vidResult['error'];
            $finalVideoPath = '';
        } else {
            $finalVideoPath = $vidResult['path'] ?: $videoUrl;
        }

        if ($finalVideoPath !== '') {
            $bannerDAL->create($title, $bannerImagePath, $link, $sortOrder, $finalVideoPath, 'video', $subtitle, $buttonText);
            $uploadMessage = 'Video banner saved successfully!';
            $uploadType = 'success';
        } elseif ($vidResult['error'] === null) {
            $uploadMessage = 'Please upload a video file or provide a valid video URL.';
        }
    } else {
        if ($bannerImagePath !== '') {
            $bannerDAL->create($title, $bannerImagePath, $link, $sortOrder, null, 'image', $subtitle, $buttonText);
            $uploadMessage = 'Banner image uploaded successfully!';
            $uploadType = 'success';
        } else {
            $uploadMessage = $imgResult['error'] ?? 'Please select a valid image (JPG, PNG, or WEBP under 8MB).';
        }
    }

    admin_redirect_after_post('admin/banners.php', $uploadType, $uploadMessage);
}

// Handle edit (Update existing banner)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'edit') {
    $editId = (int)($_POST['id'] ?? 0);
    $existing = $editId > 0 ? $bannerDAL->getById($editId) : null;
    if (!$existing) {
        admin_redirect_after_post('admin/banners.php', 'error', 'Banner not found.');
    }

    $mediaType = ($_POST['media_type'] ?? ($existing['media_type'] ?? 'image')) === 'video' ? 'video' : 'image';
    $title = trim($_POST['title'] ?? '');
    $subtitle = trim($_POST['subtitle'] ?? '');
    $buttonText = trim($_POST['button_text'] ?? 'Explore Now');
    $link = trim($_POST['link'] ?? '');
    $sortOrder = (int)($_POST['sort_order'] ?? 0);
    $status = ($_POST['status'] ?? ($existing['status'] ?? 'active')) === 'inactive' ? 'inactive' : 'active';
    $videoUrlInput = trim($_POST['video_url'] ?? '');

    $imgResult = admin_handle_banner_image_upload('banner_image');
    if ($imgResult['error'] !== null) {
        admin_redirect_after_post('admin/banners.php', 'error', $imgResult['error']);
    }

    $oldImage = (string)($existing['image'] ?? '');
    $finalImage = $imgResult['path'] ?: $oldImage;

    $finalVideo = null;
    if ($mediaType === 'video') {
        $vidResult = admin_handle_banner_video_upload('banner_video');
        if ($vidResult['error'] !== null) {
            admin_redirect_after_post('admin/banners.php', 'error', $vidResult['error']);
        }
        $finalVideo = $vidResult['path'] ?: ($videoUrlInput !== '' ? $videoUrlInput : ($existing['video_url'] ?? ''));
        if (trim((string)$finalVideo) === '') {
            admin_redirect_after_post('admin/banners.php', 'error', 'Please upload a video file or provide a video URL.');
        }
    } elseif ($finalImage === '') {
        admin_redirect_after_post('admin/banners.php', 'error', 'Image banners require an image. Please upload a valid banner image.');
    }

    $updated = $bannerDAL->updateMedia($editId, $title, $finalImage, $finalVideo, $mediaType, $link, $sortOrder, $subtitle, $buttonText);
    if ($updated) {
        $bannerDAL->updateStatus($editId, $status);
        // Clean up replaced local image file if a new one was uploaded
        if ($imgResult['path'] && $oldImage !== '' && $oldImage !== $finalImage) {
            $oldFullPath = __DIR__ . '/../' . ltrim($oldImage, '/');
            if (is_file($oldFullPath)) {
                @unlink($oldFullPath);
            }
        }
        admin_redirect_after_post('admin/banners.php', 'success', 'Banner updated successfully!');
    }

    admin_redirect_after_post('admin/banners.php', 'error', 'Failed to update banner.');
}

// Handle delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    $bannerDAL->delete((int)$_POST['id']);
    admin_redirect_after_post('admin/banners.php', 'success', 'Banner deleted.');
}

// Handle status toggle
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'toggle') {
    $newStatus = $_POST['status'] === 'active' ? 'inactive' : 'active';
    $bannerDAL->updateStatus((int)$_POST['id'], $newStatus);
    admin_redirect_after_post('admin/banners.php', 'success', 'Banner status updated.');
}

$banners = $bannerDAL->getAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <!-- Favicon -->
    <link rel="icon" type="image/png" sizes="64x64" href="<?php echo BASE_URL; ?>assets/images/favicon.png">
    <link rel="shortcut icon" href="<?php echo BASE_URL; ?>assets/images/favicon.png" type="image/png">
    <link rel="apple-touch-icon" href="<?php echo BASE_URL; ?>assets/images/favicon.png">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Banners - Admin</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        .banner-video-grid { display:grid; grid-template-columns:1fr 1fr; gap:14px; }
        .banner-inputs-grid { display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:14px; align-items:end; }
        .banners-list-grid { display:grid; grid-template-columns:repeat(auto-fill, minmax(320px, 1fr)); gap:18px; }
        @media (max-width: 768px) {
            .banner-video-grid, .banner-inputs-grid { grid-template-columns:1fr !important; }
            .banners-list-grid { grid-template-columns:1fr !important; }
        }
    </style>
</head>
<body>
    <div class="admin-layout">
        <?php include __DIR__ . '/partials/sidebar.php'; ?>

        <main class="main-content">
            <?php include __DIR__ . '/partials/topbar.php'; ?>

            <div class="dashboard-content">
                <div class="page-header">
                    <div>
                        <h1 class="page-title">Banner Management</h1>
                        <p class="page-subtitle">Manage homepage slider banners</p>
                    </div>
                </div>

                <?php if ($message): ?>
                <div style="padding:14px 20px; border-radius:10px; margin-bottom:20px; font-size:13px; background:#ecfdf5; color:#065f46; border:1px solid #a7f3d0;">
                    <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($message); ?>
                </div>
                <?php endif; ?>

                <!-- Upload Form -->
                <div style="background:#fff; border:1px solid #FFE7D9; border-radius:14px; padding:28px; margin-bottom:24px; box-shadow:0 4px 16px rgba(179,120,18,0.06);">
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
                        <h3 style="font-size:16px; font-weight:700; color:#1E1510; margin:0;">
                            <i class="fas fa-plus-circle" style="color:#B37812; margin-right:6px;"></i> Add New Homepage Banner / Video
                        </h3>
                        <span style="font-size:11.5px; color:#888;">Supports Images &amp; Autoplay Videos</span>
                    </div>

                    <form method="POST" enctype="multipart/form-data" id="bannerForm">
                        <input type="hidden" name="action" value="upload">
                        
                        <!-- Media Type Selection -->
                        <div style="display:flex; gap:18px; margin-bottom:18px; padding-bottom:14px; border-bottom:1px solid #FAF0E4;">
                            <label style="display:flex; align-items:center; gap:8px; cursor:pointer; font-size:13px; font-weight:600; color:#1E1510;">
                                <input type="radio" name="media_type" value="image" checked onchange="toggleMediaType('image')" style="accent-color:#B37812;">
                                <i class="fas fa-image" style="color:#B37812;"></i> Image Banner
                            </label>
                            <label style="display:flex; align-items:center; gap:8px; cursor:pointer; font-size:13px; font-weight:600; color:#1E1510;">
                                <input type="radio" name="media_type" value="video" onchange="toggleMediaType('video')" style="accent-color:#B37812;">
                                <i class="fas fa-video" style="color:#B37812;"></i> Autoplay Video Banner
                            </label>
                        </div>

                        <!-- Image Banner Input Block -->
                        <div id="imageBlock" style="margin-bottom:16px;">
                            <label style="display:block; font-size:12px; font-weight:600; color:#333; margin-bottom:6px;">
                                Banner Image (Recommended: 1920x650 or 1200x500, Max 8MB)
                            </label>
                            <input type="file" name="banner_image" id="bannerImageInput" accept="image/*" style="width:100%; padding:10px; border:1.5px solid #e4e8f0; border-radius:10px; font-size:12px; background:#fafafa;">
                        </div>

                        <!-- Video Banner Input Block -->
                        <div id="videoBlock" style="display:none; margin-bottom:16px; background:#FFFBF5; padding:16px; border-radius:12px; border:1px solid #FFE7D9;">
                            <div class="banner-video-grid">
                                <div>
                                    <label style="display:block; font-size:12px; font-weight:600; color:#1E1510; margin-bottom:6px;">
                                        <i class="fas fa-file-video" style="color:#B37812;"></i> Upload Video File (MP4/WEBM/MOV, Max 60MB)
                                    </label>
                                    <input type="file" name="banner_video" accept="video/mp4,video/webm,video/ogg,video/quicktime" style="width:100%; padding:9px; border:1.5px solid #e4e8f0; border-radius:10px; font-size:12px; background:#fff;">
                                    <small style="color:#888; font-size:11px; display:block; margin-top:4px;">Direct uploaded video will be hosted locally and looped automatically.</small>
                                </div>
                                <div>
                                    <label style="display:block; font-size:12px; font-weight:600; color:#1E1510; margin-bottom:6px;">
                                        <i class="fas fa-link" style="color:#B37812;"></i> OR Video URL (Direct MP4 / YouTube / Vimeo)
                                    </label>
                                    <input type="text" name="video_url" placeholder="https://example.com/cinnamon-harvest.mp4 or YouTube link" style="width:100%; padding:10px 14px; border:1.5px solid #e4e8f0; border-radius:10px; font-family:'Poppins',sans-serif; font-size:12.5px; background:#fff;">
                                    <small style="color:#888; font-size:11px; display:block; margin-top:4px;">Paste a video link or direct CDN/MP4 URL.</small>
                                </div>
                            </div>
                            <div style="margin-top:12px;">
                                <label style="display:block; font-size:12px; font-weight:600; color:#333; margin-bottom:4px;">
                                    Video Fallback Poster / Cover Image (Optional)
                                </label>
                                <small style="color:#888; font-size:11px; display:block; margin-bottom:6px;">Displays on slow connections or before autoplay triggers.</small>
                            </div>
                        </div>

                        <!-- Common Metadata Inputs -->
                        <div class="banner-inputs-grid" style="margin-bottom:12px;">
                            <div>
                                <label style="display:block; font-size:12px; font-weight:600; color:#333; margin-bottom:6px;">Banner Title / Heading (optional)</label>
                                <input type="text" name="title" placeholder="e.g. Pure Ceylon Cinnamon Harvest 2026" style="width:100%; padding:10px 14px; border:1.5px solid #e4e8f0; border-radius:10px; font-family:'Poppins',sans-serif; font-size:13px;">
                            </div>
                            <div>
                                <label style="display:block; font-size:12px; font-weight:600; color:#333; margin-bottom:6px;">Subtitle / Description (optional)</label>
                                <input type="text" name="subtitle" placeholder="e.g. Sourced directly from certified Sri Lankan artisans" style="width:100%; padding:10px 14px; border:1.5px solid #e4e8f0; border-radius:10px; font-family:'Poppins',sans-serif; font-size:13px;">
                            </div>
                        </div>
                        <div class="banner-inputs-grid">
                            <div>
                                <label style="display:block; font-size:12px; font-weight:600; color:#333; margin-bottom:6px;">CTA Button Text</label>
                                <input type="text" name="button_text" value="Explore Now" placeholder="e.g. Explore Now, Shop Collection" style="width:100%; padding:10px 14px; border:1.5px solid #e4e8f0; border-radius:10px; font-family:'Poppins',sans-serif; font-size:13px;">
                            </div>
                            <div>
                                <label style="display:block; font-size:12px; font-weight:600; color:#333; margin-bottom:6px;">Link URL (optional)</label>
                                <input type="text" name="link" placeholder="e.g. shop.php?category=ceylon-cinnamon-quills" style="width:100%; padding:10px 14px; border:1.5px solid #e4e8f0; border-radius:10px; font-family:'Poppins',sans-serif; font-size:13px;">
                            </div>
                            <div>
                                <label style="display:block; font-size:12px; font-weight:600; color:#333; margin-bottom:6px;">Sort Order</label>
                                <input type="number" name="sort_order" value="0" min="0" style="width:100%; padding:10px 10px; border:1.5px solid #e4e8f0; border-radius:10px; font-family:'Poppins',sans-serif; font-size:13px;">
                            </div>
                            <button type="submit" style="padding:11px 18px; background:linear-gradient(135deg,#B37812,#8C5B09); color:#fff; border:none; border-radius:10px; font-family:'Poppins',sans-serif; font-size:13px; font-weight:700; cursor:pointer; height:42px; display:inline-flex; align-items:center; justify-content:center; gap:6px; box-shadow:0 4px 12px rgba(179,120,18,0.25);">
                                <i class="fas fa-save"></i> Save Banner
                            </button>
                        </div>
                    </form>
                </div>

                <script>
                function toggleMediaType(type) {
                    var imgBlock = document.getElementById('imageBlock');
                    var vidBlock = document.getElementById('videoBlock');
                    var imgInput = document.getElementById('bannerImageInput');
                    if (type === 'video') {
                        imgBlock.style.display = 'none';
                        vidBlock.style.display = 'block';
                        if (imgInput) imgInput.removeAttribute('required');
                    } else {
                        imgBlock.style.display = 'block';
                        vidBlock.style.display = 'none';
                        if (imgInput) imgInput.setAttribute('required', 'required');
                    }
                }
                </script>

                <!-- Banners Grid -->
                <div class="banners-list-grid">
                    <?php foreach ($banners as $b): 
                        $isVid = ($b['media_type'] ?? '') === 'video' || !empty($b['video_url']);
                    ?>
                    <div style="background:#fff; border:1.5px solid #F1E2CE; border-radius:14px; overflow:hidden; box-shadow:0 6px 18px rgba(179,120,18,0.06); display:flex; flex-direction:column;">
                        <div style="position:relative; width:100%; height:160px; background:#1E1510; overflow:hidden;">
                            <?php if ($isVid): ?>
                                <div style="position:absolute; top:10px; left:10px; z-index:3; background:rgba(179,120,18,0.92); color:#fff; font-size:10px; font-weight:700; padding:4px 8px; border-radius:6px; display:inline-flex; align-items:center; gap:5px; text-transform:uppercase; letter-spacing:0.04em;">
                                    <i class="fas fa-video"></i> Video Banner
                                </div>
                                <?php if (!empty($b['video_url']) && (strpos($b['video_url'], '.mp4') !== false || strpos($b['video_url'], '.webm') !== false || strpos($b['video_url'], 'assets/uploads/videos') !== false)): ?>
                                    <video src="<?php echo htmlspecialchars((strpos($b['video_url'], 'http') === 0) ? $b['video_url'] : BASE_URL . ltrim($b['video_url'], '/')); ?>" muted loop playsinline autoplay style="width:100%; height:100%; object-fit:cover; pointer-events:none;"></video>
                                <?php else: ?>
                                    <img src="<?php echo htmlspecialchars(media_image_url($b['image'])); ?>" alt="" style="width:100%; height:100%; object-fit:cover; opacity:0.8;">
                                    <div style="position:absolute; inset:0; display:flex; align-items:center; justify-content:center; color:#fff; font-size:32px; background:rgba(0,0,0,0.3);">
                                        <i class="fas fa-play-circle"></i>
                                    </div>
                                <?php endif; ?>
                            <?php else: ?>
                                <img src="<?php echo htmlspecialchars(media_image_url($b['image'])); ?>" alt="" style="width:100%; height:100%; object-fit:cover;">
                                <div style="position:absolute; top:10px; left:10px; z-index:3; background:rgba(30,21,16,0.85); color:#F2E7D5; font-size:10px; font-weight:700; padding:4px 8px; border-radius:6px; display:inline-flex; align-items:center; gap:5px; text-transform:uppercase;">
                                    <i class="fas fa-image"></i> Image
                                </div>
                            <?php endif; ?>
                        </div>
                        <div style="padding:14px 16px; flex-grow:1; display:flex; flex-direction:column; justify-content:space-between;">
                            <div>
                                <strong style="font-size:13.5px; color:#1E1510; display:block; margin-bottom:4px;"><?php echo htmlspecialchars($b['title'] ?: 'Banner #' . $b['id']); ?></strong>
                                <?php if (!empty($b['subtitle'])): ?>
                                <p style="font-size:11.5px; color:#555; margin:0 0 6px; line-height:1.4; display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical; overflow:hidden;">
                                    <?php echo htmlspecialchars($b['subtitle']); ?>
                                </p>
                                <?php endif; ?>
                                <?php if (!empty($b['video_url'])): ?>
                                <span style="font-size:11px; color:#777; display:block; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; margin-bottom:4px;">
                                    <i class="fas fa-video" style="color:#B37812;"></i> <?php echo htmlspecialchars($b['video_url']); ?>
                                </span>
                                <?php endif; ?>
                                <?php if (!empty($b['link'])): ?>
                                <span style="font-size:11px; color:#777; display:block; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; margin-bottom:6px;">
                                    <i class="fas fa-link" style="color:#B37812;"></i> <?php echo htmlspecialchars($b['link']); ?> 
                                    <span style="color:#B37812; font-weight:600;">(<?php echo htmlspecialchars($b['button_text'] ?: 'Explore Now'); ?>)</span>
                                </span>
                                <?php endif; ?>
                                <div style="display:flex; align-items:center; gap:10px; margin-top:6px;">
                                    <span style="font-size:11px; color:<?php echo $b['status'] === 'active' ? '#16a34a' : '#ef4444'; ?>; font-weight:700; background:<?php echo $b['status'] === 'active' ? '#ecfdf5' : '#fef2f2'; ?>; padding:3px 8px; border-radius:6px;">
                                        <i class="fas fa-circle" style="font-size:7px; vertical-align:middle; margin-right:3px;"></i> <?php echo ucfirst($b['status']); ?>
                                    </span>
                                    <span style="font-size:11px; color:#888;">Order: <?php echo (int)($b['sort_order'] ?? 0); ?></span>
                                </div>
                            </div>
                            <div style="display:flex; justify-content:flex-end; gap:8px; margin-top:14px; padding-top:10px; border-top:1px solid #FAF0E4; flex-wrap:wrap;">
                                <button type="button" onclick="openEditBannerModal(<?php echo htmlspecialchars(json_encode($b), ENT_QUOTES, 'UTF-8'); ?>)" style="padding:6px 12px; background:#fff; border:1px solid #B37812; color:#B37812; border-radius:6px; cursor:pointer; font-size:11.5px; font-weight:600;" title="Edit Banner">
                                    <i class="fas fa-edit"></i> Edit
                                </button>
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="action" value="toggle">
                                    <input type="hidden" name="id" value="<?php echo $b['id']; ?>">
                                    <input type="hidden" name="status" value="<?php echo $b['status']; ?>">
                                    <button type="submit" style="padding:6px 12px; background:#FAF6EE; border:1px solid #EFE0CA; color:#8C5B09; border-radius:6px; cursor:pointer; font-size:11.5px; font-weight:600;" title="Toggle visibility">
                                        <i class="fas fa-<?php echo $b['status'] === 'active' ? 'eye-slash' : 'eye'; ?>"></i> <?php echo $b['status'] === 'active' ? 'Deactivate' : 'Activate'; ?>
                                    </button>
                                </form>
                                <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this banner?')">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?php echo $b['id']; ?>">
                                    <button type="submit" style="padding:6px 10px; background:#fef2f2; color:#ef4444; border:1px solid #fecaca; border-radius:6px; cursor:pointer; font-size:11.5px;" title="Delete">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    <?php if (empty($banners)): ?>
                    <div style="padding:40px; text-align:center; color:#999; font-size:13px; grid-column:1/-1; background:#fff; border-radius:12px; border:1.5px dashed #FFE7D9;">
                        <i class="fas fa-images" style="font-size:36px; display:block; margin-bottom:10px; color:#B37812; opacity:0.5;"></i>
                        No banners or videos added yet. Upload your first image or video banner above!
                    </div>
                    <?php endif; ?>
                </div>

                <?php include __DIR__ . '/partials/admin-footer.php'; ?>
            </div>
        </main>
    </div>

    <!-- Edit Banner Modal -->
    <div id="editBannerModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.55); z-index:9999; align-items:center; justify-content:center; padding:20px; box-sizing:border-box;">
        <div style="background:#fff; border-radius:16px; max-width:680px; width:100%; padding:26px; max-height:92vh; overflow-y:auto; box-shadow:0 20px 45px rgba(0,0,0,0.22);">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:18px; padding-bottom:12px; border-bottom:1px solid #FAF0E4;">
                <h3 style="font-size:17px; font-weight:700; color:#1E1510; margin:0;">
                    <i class="fas fa-edit" style="color:#B37812; margin-right:6px;"></i> Edit Banner
                </h3>
                <button type="button" onclick="closeEditBannerModal()" style="background:none; border:none; font-size:22px; cursor:pointer; color:#64748b;">&times;</button>
            </div>

            <form method="POST" enctype="multipart/form-data" id="editBannerForm">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="editBannerId">

                <div style="display:flex; gap:18px; margin-bottom:16px; padding-bottom:12px; border-bottom:1px solid #FAF0E4;">
                    <label style="display:flex; align-items:center; gap:8px; cursor:pointer; font-size:13px; font-weight:600; color:#1E1510;">
                        <input type="radio" name="media_type" id="editTypeImage" value="image" onchange="toggleEditMediaType('image')" style="accent-color:#B37812;">
                        <i class="fas fa-image" style="color:#B37812;"></i> Image Banner
                    </label>
                    <label style="display:flex; align-items:center; gap:8px; cursor:pointer; font-size:13px; font-weight:600; color:#1E1510;">
                        <input type="radio" name="media_type" id="editTypeVideo" value="video" onchange="toggleEditMediaType('video')" style="accent-color:#B37812;">
                        <i class="fas fa-video" style="color:#B37812;"></i> Autoplay Video Banner
                    </label>
                </div>

                <div id="editImagePreviewWrap" style="margin-bottom:14px; display:none;">
                    <label style="display:block; font-size:11.5px; font-weight:600; color:#64748b; margin-bottom:6px;">Current Image / Poster</label>
                    <img id="editBannerPreviewImg" src="" alt="Current banner" style="width:100%; max-height:150px; object-fit:cover; border-radius:10px; border:1px solid #e4e8f0;">
                </div>

                <div style="margin-bottom:14px;">
                    <label id="editImageLabel" style="display:block; font-size:12px; font-weight:600; color:#333; margin-bottom:6px;">
                        Replace Banner Image (Optional — leave empty to keep existing)
                    </label>
                    <input type="file" name="banner_image" accept="image/*" style="width:100%; padding:9px; border:1.5px solid #e4e8f0; border-radius:10px; font-size:12px; background:#fafafa;">
                </div>

                <div id="editVideoBlock" style="display:none; margin-bottom:14px; background:#FFFBF5; padding:14px; border-radius:12px; border:1px solid #FFE7D9;">
                    <div class="banner-video-grid">
                        <div>
                            <label style="display:block; font-size:12px; font-weight:600; color:#1E1510; margin-bottom:6px;">
                                <i class="fas fa-file-video" style="color:#B37812;"></i> Replace Video File (Optional)
                            </label>
                            <input type="file" name="banner_video" accept="video/mp4,video/webm,video/ogg,video/quicktime" style="width:100%; padding:8px; border:1.5px solid #e4e8f0; border-radius:10px; font-size:12px; background:#fff;">
                        </div>
                        <div>
                            <label style="display:block; font-size:12px; font-weight:600; color:#1E1510; margin-bottom:6px;">
                                <i class="fas fa-link" style="color:#B37812;"></i> Video URL (or kept path)
                            </label>
                            <input type="text" name="video_url" id="editBannerVideoUrl" placeholder="https://example.com/video.mp4" style="width:100%; padding:9px 12px; border:1.5px solid #e4e8f0; border-radius:10px; font-family:'Poppins',sans-serif; font-size:12.5px; background:#fff;">
                        </div>
                    </div>
                </div>

                <div class="banner-inputs-grid" style="margin-bottom:12px;">
                    <div>
                        <label style="display:block; font-size:12px; font-weight:600; color:#333; margin-bottom:6px;">Banner Title / Heading</label>
                        <input type="text" name="title" id="editBannerTitle" style="width:100%; padding:10px 12px; border:1.5px solid #e4e8f0; border-radius:10px; font-family:'Poppins',sans-serif; font-size:13px;">
                    </div>
                    <div>
                        <label style="display:block; font-size:12px; font-weight:600; color:#333; margin-bottom:6px;">Subtitle / Description</label>
                        <input type="text" name="subtitle" id="editBannerSubtitle" style="width:100%; padding:10px 12px; border:1.5px solid #e4e8f0; border-radius:10px; font-family:'Poppins',sans-serif; font-size:13px;">
                    </div>
                </div>

                <div class="banner-inputs-grid" style="margin-bottom:18px;">
                    <div>
                        <label style="display:block; font-size:12px; font-weight:600; color:#333; margin-bottom:6px;">CTA Button Text</label>
                        <input type="text" name="button_text" id="editBannerButtonText" style="width:100%; padding:10px 12px; border:1.5px solid #e4e8f0; border-radius:10px; font-family:'Poppins',sans-serif; font-size:13px;">
                    </div>
                    <div>
                        <label style="display:block; font-size:12px; font-weight:600; color:#333; margin-bottom:6px;">Link URL</label>
                        <input type="text" name="link" id="editBannerLink" style="width:100%; padding:10px 12px; border:1.5px solid #e4e8f0; border-radius:10px; font-family:'Poppins',sans-serif; font-size:13px;">
                    </div>
                    <div>
                        <label style="display:block; font-size:12px; font-weight:600; color:#333; margin-bottom:6px;">Sort Order</label>
                        <input type="number" name="sort_order" id="editBannerSortOrder" min="0" style="width:100%; padding:10px 12px; border:1.5px solid #e4e8f0; border-radius:10px; font-family:'Poppins',sans-serif; font-size:13px;">
                    </div>
                    <div>
                        <label style="display:block; font-size:12px; font-weight:600; color:#333; margin-bottom:6px;">Status</label>
                        <select name="status" id="editBannerStatus" style="width:100%; padding:10px 12px; border:1.5px solid #e4e8f0; border-radius:10px; font-family:'Poppins',sans-serif; font-size:13px; background:#fff;">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                </div>

                <div style="display:flex; justify-content:flex-end; gap:10px; padding-top:12px; border-top:1px solid #FAF0E4;">
                    <button type="button" onclick="closeEditBannerModal()" style="padding:10px 18px; background:#fff; border:1px solid #cbd5e1; color:#475569; border-radius:10px; font-size:13px; font-weight:600; cursor:pointer;">Cancel</button>
                    <button type="submit" style="padding:10px 22px; background:linear-gradient(135deg,#B37812,#8C5B09); color:#fff; border:none; border-radius:10px; font-size:13px; font-weight:700; cursor:pointer;">
                        <i class="fas fa-save"></i> Update Banner
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
    function toggleEditMediaType(type) {
        var vidBlock = document.getElementById('editVideoBlock');
        var imgLabel = document.getElementById('editImageLabel');
        if (type === 'video') {
            if (vidBlock) vidBlock.style.display = 'block';
            if (imgLabel) imgLabel.textContent = 'Replace Poster Image (Optional — leave empty to keep existing)';
        } else {
            if (vidBlock) vidBlock.style.display = 'none';
            if (imgLabel) imgLabel.textContent = 'Replace Banner Image (Optional — leave empty to keep existing)';
        }
    }

    function openEditBannerModal(b) {
        document.getElementById('editBannerId').value = b.id || '';
        document.getElementById('editBannerTitle').value = b.title || '';
        document.getElementById('editBannerSubtitle').value = b.subtitle || '';
        document.getElementById('editBannerButtonText').value = b.button_text || 'Explore Now';
        document.getElementById('editBannerLink').value = b.link || '';
        document.getElementById('editBannerSortOrder').value = b.sort_order || 0;
        document.getElementById('editBannerStatus').value = (b.status === 'inactive') ? 'inactive' : 'active';
        document.getElementById('editBannerVideoUrl').value = b.video_url || '';

        var mediaType = (b.media_type === 'video' || (b.video_url && b.video_url.length > 0)) ? 'video' : 'image';
        document.getElementById('editTypeImage').checked = (mediaType === 'image');
        document.getElementById('editTypeVideo').checked = (mediaType === 'video');
        toggleEditMediaType(mediaType);

        var previewWrap = document.getElementById('editImagePreviewWrap');
        var previewImg = document.getElementById('editBannerPreviewImg');
        if (b.image && b.image.length > 0) {
            var baseUrl = <?php echo json_encode(BASE_URL); ?>;
            previewImg.src = (b.image.indexOf('http') === 0) ? b.image : (baseUrl + b.image.replace(/^\/+/, ''));
            previewWrap.style.display = 'block';
        } else {
            previewWrap.style.display = 'none';
        }

        document.getElementById('editBannerModal').style.display = 'flex';
    }

    function closeEditBannerModal() {
        document.getElementById('editBannerModal').style.display = 'none';
    }
    </script>
</body>
</html>
