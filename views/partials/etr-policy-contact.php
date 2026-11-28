<?php
/**
 * Reusable contact block for policy pages.
 */
$phones = store_phones();
$email = store_email();
$address = store_address();
$whatsapp = store_whatsapp();
$ownerCompany = store_owner_company();
$businessReg = store_business_reg();
?>
<div class="etr-policy-contact-box">
    <ul>
        <?php if ($ownerCompany !== ''): ?><li><strong>Company:</strong> <?php echo htmlspecialchars($ownerCompany); ?></li><?php endif; ?>
        <?php if ($businessReg !== ''): ?><li><strong>Business Registration:</strong> <?php echo htmlspecialchars($businessReg); ?></li><?php endif; ?>
        <?php if ($address !== ''): ?><li><strong>Address:</strong> <?php echo htmlspecialchars($address); ?></li><?php endif; ?>
        <?php if (!empty($phones)): ?>
        <li><strong>Phone:</strong>
            <?php foreach ($phones as $i => $phone): ?>
                <a href="tel:<?php echo preg_replace('/\s+/', '', $phone); ?>"><?php echo htmlspecialchars($phone); ?></a><?php if ($i < count($phones) - 1): ?> / <?php endif; ?>
            <?php endforeach; ?>
        </li>
        <?php endif; ?>
        <?php if ($email !== ''): ?><li><strong>Email:</strong> <a href="mailto:<?php echo htmlspecialchars($email); ?>"><?php echo htmlspecialchars($email); ?></a></li><?php endif; ?>
        <li><strong>Website:</strong> <a href="https://<?php echo STORE_DOMAIN; ?>" target="_blank" rel="noopener"><?php echo STORE_DOMAIN; ?></a></li>
        <?php if ($whatsapp !== ''): ?><li><strong>WhatsApp:</strong> <a href="https://wa.me/<?php echo preg_replace('/\D+/', '', $whatsapp); ?>" target="_blank" rel="noopener"><?php echo htmlspecialchars($whatsapp); ?></a></li><?php endif; ?>
        <li><strong>Contact form:</strong> <a href="<?php echo BASE_URL; ?>contact.php">Contact Us</a></li>
    </ul>
</div>
