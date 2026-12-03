<?php
/**
 * Supplier Portal - Business Profile & Verified Bank Details
 */
$pageTitle = 'Business Profile & Bank Details';
$currentPage = 'profile';
require_once __DIR__ . '/partials/supplier-header.php';
require_once __DIR__ . '/../dal/SupplierDAL.php';
require_once __DIR__ . '/../helpers/sri_lanka_locations.php';

$supplierId = (int)$_SESSION['supplier_id'];
$supplierDAL = new SupplierDAL();
$supplier = $supplierDAL->getById($supplierId);
$slDistrictsByProvince = ezymart_sl_districts_by_province();
$curDistrict = trim((string)($supplier['district'] ?? ''));
$curProvince = trim((string)($supplier['province'] ?? ''));
if ($curProvince === '' && $curDistrict !== '') {
    $curProvince = ezymart_sl_find_province_for_district($curDistrict) ?? '';
}
?>

<div style="max-width:900px; margin:0 auto;">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:24px;">
        <div>
            <h3 style="font-size:18px; font-weight:700; color:#1E1510; margin:0;">Supplier Business & Export Account</h3>
            <p style="font-size:13px; color:#64748b; margin-top:2px;">Verified Sri Lankan company credentials, compliance documents and bank payout settings</p>
        </div>
        <span class="supplier-badge <?php echo $statusInfo['class']; ?>" style="font-size:13px; padding:6px 14px;">
            <i class="fas <?php echo $statusInfo['icon']; ?>"></i> <?php echo $statusInfo['label']; ?>
        </span>
    </div>

    <!-- PROFILE FORM -->
    <form method="POST" action="<?php echo BASE_URL; ?>controllers/SupplierAuthController.php?action=update_profile" enctype="multipart/form-data" style="background:#fff; border-radius:12px; padding:32px; box-shadow:0 1px 3px rgba(0,0,0,0.06);">
        
        <!-- PROFILE PICTURE / STORE LOGO SECTION -->
        <div class="supplier-avatar-upload-card" style="display:flex; align-items:center; gap:24px; padding:20px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:12px; margin-bottom:28px; flex-wrap:wrap;">
            <div style="position:relative; width:96px; height:96px; flex-shrink:0;">
                <div id="avatarPreviewContainer" style="width:96px; height:96px; border-radius:50%; overflow:hidden; border:3px solid var(--cl-gold, #B37812); box-shadow:0 4px 12px rgba(179,120,18,0.25); background:#1E1510; display:flex; align-items:center; justify-content:center;">
                    <?php 
                    $hasLogo = (!empty($supplier['logo']) && file_exists(__DIR__ . '/../' . $supplier['logo']));
                    ?>
                    <img id="avatarPreviewImg" src="<?php echo $hasLogo ? BASE_URL . $supplier['logo'] : ''; ?>" alt="Profile Picture" style="width:100%; height:100%; object-fit:cover; <?php echo !$hasLogo ? 'display:none;' : ''; ?>">
                    <div id="avatarPlaceholder" style="font-size:36px; font-weight:700; color:#fff; <?php echo $hasLogo ? 'display:none;' : 'display:flex;'; ?> align-items:center; justify-content:center; width:100%; height:100%;">
                        <?php echo strtoupper(substr($supplier['business_name'] ?? $supplier['full_name'] ?? 'S', 0, 1)); ?>
                    </div>
                </div>
                <label for="logoInput" style="position:absolute; bottom:0; right:0; width:32px; height:32px; border-radius:50%; background:var(--cl-gold, #B37812); color:#fff; display:flex; align-items:center; justify-content:center; cursor:pointer; box-shadow:0 2px 6px rgba(0,0,0,0.25); border:2px solid #fff;" title="Upload new photo">
                    <i class="fas fa-camera" style="font-size:13px;"></i>
                </label>
            </div>

            <div style="flex:1; min-width:240px;">
                <h4 style="margin:0 0 4px; font-size:16px; font-weight:700; color:#1E1510;">Store Logo & Profile Picture</h4>
                <p style="margin:0 0 12px; font-size:12.5px; color:#64748b;">Upload your official business logo or producer photo. This will appear on your storefront profile, shipping labels, and dashboard topbar.</p>
                <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
                    <input type="file" id="logoInput" name="logo" accept="image/png, image/jpeg, image/webp" style="display:none;" onchange="previewSupplierAvatar(this)">
                    <button type="button" class="btn-gold" onclick="document.getElementById('logoInput').click();" style="padding:7px 15px; font-size:12.5px;">
                        <i class="fas fa-upload"></i> <?php echo $hasLogo ? 'Change Photo' : 'Upload Store Logo'; ?>
                    </button>
                    <?php if ($hasLogo): ?>
                        <button type="button" id="removeLogoBtn" onclick="removeSupplierLogo()" style="background:#fee2e2; border:1px solid #fecaca; color:#b91c1c; padding:7px 14px; border-radius:6px; font-size:12.5px; font-weight:600; cursor:pointer;">
                            <i class="fas fa-trash-alt"></i> Remove
                        </button>
                    <?php endif; ?>
                    <input type="hidden" name="remove_logo" id="removeLogoInput" value="0">
                    <span style="font-size:11.5px; color:#94a3b8;">PNG, JPG, or WebP (Max 5MB)</span>
                </div>
            </div>
        </div>
        
        <!-- SECTION 1: BUSINESS & REGISTRATION -->
        <h4 style="font-size:15px; font-weight:600; color:#1E1510; margin-bottom:16px; border-bottom:1px solid #f1f5f9; padding-bottom:8px;">
            <i class="fas fa-building" style="color:var(--cl-gold); margin-right:8px;"></i> 1. Business & Contact Profile
        </h4>

        <div style="display:grid; grid-template-columns: 1fr 1fr; gap:18px; margin-bottom:18px;">
            <div>
                <label style="display:block; font-size:13px; font-weight:500; color:#334155; margin-bottom:6px;">Store / Brand Name</label>
                <input type="text" name="business_name" value="<?php echo htmlspecialchars($supplier['business_name'] ?? ''); ?>" required style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box;">
            </div>
            <div>
                <label style="display:block; font-size:13px; font-weight:500; color:#334155; margin-bottom:6px;">Supplier Code</label>
                <input type="text" value="<?php echo htmlspecialchars($supplier['supplier_code'] ?? ''); ?>" readonly style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box; background:#f8fafc; font-family:monospace; color:#64748b;">
            </div>
        </div>

        <div style="display:grid; grid-template-columns: 1fr 1fr; gap:18px; margin-bottom:18px;">
            <div>
                <label style="display:block; font-size:13px; font-weight:500; color:#334155; margin-bottom:6px;">Contact Person Full Name</label>
                <input type="text" name="full_name" value="<?php echo htmlspecialchars($supplier['full_name'] ?? ''); ?>" required style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box;">
            </div>
            <div>
                <label style="display:block; font-size:13px; font-weight:500; color:#334155; margin-bottom:6px;">Login Email Address</label>
                <input type="email" value="<?php echo htmlspecialchars($supplier['email'] ?? ''); ?>" readonly style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box; background:#f8fafc; color:#64748b;">
            </div>
        </div>

        <div style="display:grid; grid-template-columns: 1fr 1fr; gap:18px; margin-bottom:18px;">
            <div>
                <label style="display:block; font-size:13px; font-weight:500; color:#334155; margin-bottom:6px;">Calling Phone Number</label>
                <input type="text" name="phone" value="<?php echo htmlspecialchars($supplier['phone'] ?? ''); ?>" placeholder="e.g. 077 123 4567" required style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box;">
            </div>
            <div>
                <label style="display:block; font-size:13px; font-weight:500; color:#334155; margin-bottom:6px;">WhatsApp Number</label>
                <input type="text" name="whatsapp_number" value="<?php echo htmlspecialchars($supplier['whatsapp_number'] ?? $supplier['phone'] ?? ''); ?>" placeholder="e.g. 077 123 4567" style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box;">
            </div>
        </div>

        <div style="display:grid; grid-template-columns: 1fr 1fr; gap:18px; margin-bottom:18px;">
            <div>
                <label style="display:block; font-size:13px; font-weight:500; color:#334155; margin-bottom:6px;">Province</label>
                <select name="province" id="profileProvince" style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box; background:#fff;">
                    <option value="">Select Province</option>
                    <?php foreach ($slDistrictsByProvince as $provName => $distList): ?>
                        <option value="<?php echo htmlspecialchars($provName); ?>" <?php echo strcasecmp($curProvince, $provName) === 0 ? 'selected' : ''; ?>><?php echo htmlspecialchars($provName); ?> Province</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label style="display:block; font-size:13px; font-weight:500; color:#334155; margin-bottom:6px;">District</label>
                <select name="district" id="profileDistrict" style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box; background:#fff;">
                    <option value="">Select District</option>
                    <?php
                    $profDistricts = ($curProvince !== '' && isset($slDistrictsByProvince[$curProvince]))
                        ? $slDistrictsByProvince[$curProvince]
                        : array_merge(...array_values($slDistrictsByProvince));
                    foreach ($profDistricts as $dOpt):
                    ?>
                        <option value="<?php echo htmlspecialchars($dOpt); ?>" <?php echo strcasecmp($curDistrict, $dOpt) === 0 ? 'selected' : ''; ?>><?php echo htmlspecialchars($dOpt); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div style="margin-bottom:18px;">
            <label style="display:block; font-size:13px; font-weight:500; color:#334155; margin-bottom:6px;">Brief Business Description / Introduction</label>
            <textarea name="business_description" rows="3" maxlength="1000" placeholder="Briefly describe your business, farm/factory heritage, and product specialties..." style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box;"><?php echo htmlspecialchars($supplier['business_description'] ?? ''); ?></textarea>
        </div>

        <div style="margin-bottom:24px;">
            <label style="display:block; font-size:13px; font-weight:500; color:#334155; margin-bottom:6px;">Business / Estate Physical Address</label>
            <textarea name="address" rows="2" style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box;"><?php echo htmlspecialchars($supplier['address'] ?? ''); ?></textarea>
        </div>

        <!-- SECTION 2: VERIFIED BANK ACCOUNT -->
        <h4 style="font-size:15px; font-weight:600; color:#1E1510; margin-bottom:16px; border-bottom:1px solid #f1f5f9; padding-bottom:8px;">
            <i class="fas fa-university" style="color:var(--cl-gold); margin-right:8px;"></i> 2. Sri Lankan Bank Account for Settlements
        </h4>

        <div style="display:grid; grid-template-columns: 1fr 1fr; gap:18px; margin-bottom:18px;">
            <div>
                <label style="display:block; font-size:13px; font-weight:500; color:#334155; margin-bottom:6px;">Bank Name</label>
                <input type="text" name="bank_name" value="<?php echo htmlspecialchars($supplier['bank_name'] ?? ''); ?>" required style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box;">
            </div>
            <div>
                <label style="display:block; font-size:13px; font-weight:500; color:#334155; margin-bottom:6px;">Branch Name</label>
                <input type="text" name="bank_branch" value="<?php echo htmlspecialchars($supplier['bank_branch'] ?? ''); ?>" required style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box;">
            </div>
        </div>

        <div style="display:grid; grid-template-columns: 1fr 1fr; gap:18px; margin-bottom:24px;">
            <div>
                <label style="display:block; font-size:13px; font-weight:500; color:#334155; margin-bottom:6px;">Account Holder Name</label>
                <input type="text" name="bank_account_holder" value="<?php echo htmlspecialchars($supplier['bank_account_holder'] ?? ''); ?>" required style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box;">
            </div>
            <div>
                <label style="display:block; font-size:13px; font-weight:500; color:#334155; margin-bottom:6px;">Account Number</label>
                <input type="text" name="bank_account_number" value="<?php echo htmlspecialchars($supplier['bank_account_number'] ?? ''); ?>" required style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box;">
            </div>
        </div>

        <!-- SECTION 3: COMPLIANCE DOCUMENTS ON FILE -->
        <h4 style="font-size:15px; font-weight:600; color:#1E1510; margin-bottom:16px; border-bottom:1px solid #f1f5f9; padding-bottom:8px;">
            <i class="fas fa-file-shield" style="color:var(--cl-gold); margin-right:8px;"></i> 3. Verification Documents on File
        </h4>

        <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap:16px; margin-bottom:24px;">
            <!-- DOC 1: NIC / PASSPORT -->
            <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:16px;">
                <span style="font-size:12px; font-weight:700; color:#475569; display:block; margin-bottom:6px;">
                    <i class="fas fa-id-card" style="color:var(--cl-gold);"></i> NIC / Passport Document:
                </span>
                <div style="margin-bottom:8px;">
                    <?php if (!empty($supplier['nic_doc_front'])): ?>
                        <a href="<?php echo BASE_URL . $supplier['nic_doc_front']; ?>" onclick="showDocumentOverlay('NIC / Passport Document', '<?php echo BASE_URL . $supplier['nic_doc_front']; ?>', 'file'); return false;" style="color:var(--cl-gold); font-size:13px; font-weight:600; text-decoration:none; display:inline-flex; align-items:center; gap:6px;">
                            <i class="fas fa-file-check" style="color:#16a34a;"></i> View Uploaded NIC Document
                        </a>
                    <?php else: ?>
                        <span style="font-size:12px; color:#dc2626; font-weight:600;"><i class="fas fa-exclamation-triangle"></i> Not on file (Action Required)</span>
                    <?php endif; ?>
                </div>
                <label style="display:block; font-size:11px; color:#64748b; margin-bottom:4px;"><?php echo !empty($supplier['nic_doc_front']) ? 'Replace NIC document:' : 'Upload NIC document (PDF/JPG/PNG):'; ?></label>
                <input type="file" name="nic_document" accept=".pdf,.jpg,.jpeg,.png" style="font-size:12px; width:100%;">
            </div>

            <!-- DOC 2: BR CERTIFICATE -->
            <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:16px;">
                <span style="font-size:12px; font-weight:700; color:#475569; display:block; margin-bottom:6px;">
                    <i class="fas fa-file-contract" style="color:var(--cl-gold);"></i> Business Registration (BR):
                </span>
                <div style="margin-bottom:8px;">
                    <?php 
                    $brFile = !empty($supplier['br_certificate']) ? $supplier['br_certificate'] : (!empty($supplier['br_certificate_path']) ? $supplier['br_certificate_path'] : '');
                    if (!empty($brFile)): ?>
                        <a href="<?php echo BASE_URL . $brFile; ?>" onclick="showDocumentOverlay('Business Registration (BR) Certificate', '<?php echo BASE_URL . $brFile; ?>', 'file'); return false;" style="color:var(--cl-gold); font-size:13px; font-weight:600; text-decoration:none; display:inline-flex; align-items:center; gap:6px;">
                            <i class="fas fa-file-pdf" style="color:#16a34a;"></i> View Uploaded BR Certificate
                        </a>
                    <?php else: ?>
                        <span style="font-size:12px; color:#64748b;"><i class="fas fa-info-circle"></i> Not on file (Optional for individual artisans)</span>
                    <?php endif; ?>
                </div>
                <label style="display:block; font-size:11px; color:#64748b; margin-bottom:4px;"><?php echo !empty($brFile) ? 'Replace BR certificate:' : 'Upload BR certificate (PDF/JPG/PNG):'; ?></label>
                <input type="file" name="br_document" accept=".pdf,.jpg,.jpeg,.png" style="font-size:12px; width:100%;">
            </div>

            <!-- DOC 3: BANK ACCOUNT DOCUMENT -->
            <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:16px;">
                <span style="font-size:12px; font-weight:700; color:#475569; display:block; margin-bottom:6px;">
                    <i class="fas fa-university" style="color:var(--cl-gold);"></i> Bank Account Document (Passbook / Statement):
                </span>
                <div style="margin-bottom:8px;">
                    <?php if (!empty($supplier['bank_document_path'])): ?>
                        <a href="<?php echo BASE_URL . $supplier['bank_document_path']; ?>" onclick="showDocumentOverlay('Bank Account Document', '<?php echo BASE_URL . $supplier['bank_document_path']; ?>', 'file'); return false;" style="color:var(--cl-gold); font-size:13px; font-weight:600; text-decoration:none; display:inline-flex; align-items:center; gap:6px;">
                            <i class="fas fa-file-check" style="color:#16a34a;"></i> View Uploaded Bank Document
                        </a>
                    <?php else: ?>
                        <span style="font-size:12px; color:#dc2626; font-weight:600;"><i class="fas fa-exclamation-triangle"></i> Not on file (Action Required)</span>
                    <?php endif; ?>
                </div>
                <label style="display:block; font-size:11px; color:#64748b; margin-bottom:4px;"><?php echo !empty($supplier['bank_document_path']) ? 'Replace Bank document:' : 'Upload Passbook / Statement (PDF/JPG/PNG):'; ?></label>
                <input type="file" name="bank_document" accept=".pdf,.jpg,.jpeg,.png" style="font-size:12px; width:100%;">
            </div>
        </div>

        <button type="submit" class="btn-gold" style="width:100%; justify-content:center; padding:13px; font-size:15px;">
            <i class="fas fa-save"></i> Save Profile & Bank Updates
        </button>
    </form>
</div>

<script>
function previewSupplierAvatar(input) {
    if (input.files && input.files[0]) {
        var file = input.files[0];
        // Validate file type
        var validTypes = ['image/jpeg', 'image/png', 'image/webp'];
        if (!validTypes.includes(file.type)) {
            if (window.SupplierPopup) {
                window.SupplierPopup.error('Please select a PNG, JPG, or WebP image.', 'Invalid File');
            } else {
                alert('Please select a PNG, JPG, or WebP image.');
            }
            input.value = '';
            return;
        }

        // Validate file size (max 5MB)
        if (file.size > 5 * 1024 * 1024) {
            if (window.SupplierPopup) {
                window.SupplierPopup.error('Image size must be less than 5MB.', 'File Too Large');
            } else {
                alert('Image size must be less than 5MB.');
            }
            input.value = '';
            return;
        }

        var reader = new FileReader();
        reader.onload = function(e) {
            var img = document.getElementById('avatarPreviewImg');
            var placeholder = document.getElementById('avatarPlaceholder');
            if (img) {
                img.src = e.target.result;
                img.style.display = 'block';
            }
            if (placeholder) {
                placeholder.style.display = 'none';
            }
            var removeInput = document.getElementById('removeLogoInput');
            if (removeInput) removeInput.value = '0';

            if (window.SupplierPopup) {
                window.SupplierPopup.success('New photo selected! Click "Save Profile & Bank Updates" below to apply changes.', 'Photo Selected');
            }
        };
        reader.readAsDataURL(file);
    }
}

function removeSupplierLogo() {
    var img = document.getElementById('avatarPreviewImg');
    var placeholder = document.getElementById('avatarPlaceholder');
    var input = document.getElementById('logoInput');
    var removeInput = document.getElementById('removeLogoInput');
    var removeBtn = document.getElementById('removeLogoBtn');

    if (input) input.value = '';
    if (img) {
        img.src = '';
        img.style.display = 'none';
    }
    if (placeholder) {
        placeholder.style.display = 'flex';
    }
    if (removeInput) {
        removeInput.value = '1';
    }
    if (removeBtn) {
        removeBtn.style.display = 'none';
    }

    if (window.SupplierPopup) {
        window.SupplierPopup.info('Photo marked for removal. Click "Save Profile & Bank Updates" below to confirm.', 'Photo Removed');
    }
}

document.addEventListener('DOMContentLoaded', function() {
    var slMap = <?php echo json_encode($slDistrictsByProvince, JSON_UNESCAPED_UNICODE); ?>;
    var pSel = document.getElementById('profileProvince');
    var dSel = document.getElementById('profileDistrict');
    if (pSel && dSel) {
        pSel.addEventListener('change', function() {
            var prov = this.value;
            var curD = dSel.value;
            var list = (prov && slMap[prov]) ? slMap[prov] : [].concat.apply([], Object.keys(slMap).map(function(k) { return slMap[k]; }));
            dSel.innerHTML = '<option value="">Select District</option>';
            list.forEach(function(d) {
                var opt = document.createElement('option');
                opt.value = d;
                opt.textContent = d;
                if (curD && d.toLowerCase() === curD.toLowerCase()) opt.selected = true;
                dSel.appendChild(opt);
            });
        });
    }
});
</script>

<?php require_once __DIR__ . '/partials/supplier-footer.php'; ?>
