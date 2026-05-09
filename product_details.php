<?php
require_once 'includes/db.php';
require_once 'includes/auth.php';

checkLogin();
$user = getLoggedInUser();

$id = $_GET['id'] ?? null;
if (!$id) {
    header("Location: beneficiary/home.php");
    exit();
}

$stmt = $pdo->prepare("SELECT p.*, u.name as donor_name FROM products p JOIN users u ON p.donor_id = u.id WHERE p.id = ?");
$stmt->execute([$id]);
$product = $stmt->fetch();

// Fetch average rating
$rate_stmt = $pdo->prepare("SELECT AVG(rating) as avg_rate, COUNT(rating) as rate_count FROM requests WHERE product_id = ? AND rating IS NOT NULL");
$rate_stmt->execute([$id]);
$rating_info = $rate_stmt->fetch();
$avg_rating = round($rating_info['avg_rate'] ?: 0, 1);
$rate_count = $rating_info['rate_count'];

if (!$product) {
    echo "المنتج غير موجود";
    exit();
}

// Check if in wishlist
$wish_stmt = $pdo->prepare("SELECT id FROM wishlist WHERE user_id = ? AND product_id = ?");
$wish_stmt->execute([$user['id'], $id]);
$is_wished = $wish_stmt->fetch();

// Check if user has address and phone
$has_address = false;
if ($user) {
    $stmt_addr = $pdo->prepare("SELECT address, phone FROM users WHERE id = ?");
    $stmt_addr->execute([$user['id']]);
    $u_data = $stmt_addr->fetch();
    if (!empty($u_data['address']) && !empty($u_data['phone'])) {
        $has_address = true;
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تفاصيل القطعة - <?php echo htmlspecialchars($product['name']); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<div class="container">
    <?php include 'includes/header.php'; ?>

    <div class="details-container">
        <div class="details-img">
            <img src="<?php echo htmlspecialchars($product['image']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>">
        </div>
        
        <div class="details-info">
            <h1><?php echo htmlspecialchars($product['name']); ?></h1>
            <div style="margin-bottom: 10px; color: #ff9800; font-size: 18px;">
                <?php 
                for($i=1; $i<=5; $i++) {
                    echo $i <= floor($avg_rating) ? '<i class="fa-solid fa-star"></i>' : '<i class="fa-regular fa-star"></i>';
                }
                ?>
                <span style="color: #666; font-size: 14px;">(<?php echo $avg_rating; ?>/5) - <?php echo $rate_count; ?> تقييم</span>
            </div>
            <div style="margin-bottom: 15px;">
            <div style="margin-bottom: 15px;">
                <span class="badge">الفئة: 
                    <?php 
                    $cat_ar = ['women'=>'نسائي','men'=>'رجالي','kids'=>'أطفال','shoes'=>'أحذية','bags'=>'حقائب','belts'=>'أحزمة'];
                    echo $cat_ar[$product['category']] ?? $product['category']; 
                    ?>
                </span>
                <span class="badge">المقاس: <?php echo htmlspecialchars($product['size']); ?></span>
                <span class="badge" style="background: #e8f5e9; color: #2e7d32;">الحالة: 
                    <?php 
                    $cond_ar = ['new'=>'جديد','excellent'=>'ممتاز','very_good'=>'جيد جداً','good'=>'جيد'];
                    echo $cond_ar[$product['product_condition']] ?? 'غير محدد'; 
                    ?>
                </span>
                <?php if ($product['status'] !== 'available'): ?>
                    <span class="badge" style="background: #ffebee; color: #c62828; border-color: #c62828;">غير متوفر</span>
                <?php endif; ?>
            </div>
            </div>
            
            <p style="margin: 20px 0; line-height: 1.6; font-size: 18px; color: #444;">
                <?php echo nl2br(htmlspecialchars($product['description'])); ?>
            </p>

            <div style="margin-bottom: 20px;">
                <strong>المتبرع:</strong> <?php echo htmlspecialchars($product['donor_name']); ?>
            </div>

            <div style="display: flex; gap: 15px;">
                <button onclick="handleWishlist(<?php echo $product['id']; ?>, this)" class="btn-primary <?php echo $is_wished ? 'active' : ''; ?>" style="flex: 1; background: <?php echo $is_wished ? '#cc0000' : 'var(--dark-green)'; ?>; display: flex; align-items: center; justify-content: center; gap: 10px;">
                    <i class="fa-heart <?php echo $is_wished ? 'fa-solid' : 'fa-regular'; ?>"></i>
                    <span class="btn-text"><?php echo $is_wished ? 'حذف من المفضلة' : 'أضف للمفضلة'; ?></span>
                </button>
                <button onclick="handleMessage()" class="btn-primary" style="flex: 1; text-align: center; text-decoration: none;">تواصل مع المتبرع</button>
            </div>

            <?php if ($product['status'] === 'available'): ?>
                <button type="button" onclick="handleRequest()" class="submit-btn" style="background: #2f4f2f; width: 100%; margin-top: 15px;"><?php echo $user ? "طلب القطعة الآن" : "اطلب هذه القطعة"; ?></button>
            <?php else: ?>
                <button type="button" class="submit-btn" style="background: #999; width: 100%; margin-top: 15px; cursor: not-allowed;" disabled>هذه القطعة غير متوفرة حالياً</button>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Login Required Modal -->
<div id="loginModal" class="modal-overlay">
    <div class="modal-content">
        <i class="fa fa-user-circle" style="font-size: 50px; color: var(--dark-green); margin-bottom: 20px;"></i>
        <h3>يجب تسجيل الدخول أولاً</h3>
        <p>للقيام بهذه العملية (المفضلة، المراسلة، أو الطلب)، يرجى تسجيل الدخول إلى حسابك أو إنشاء حساب جديد.</p>
        <div style="display: flex; gap: 10px;">
            <a href="login.php" class="btn-primary" style="flex: 1; text-decoration: none;">تسجيل الدخول</a>
            <a href="register.php" class="btn-primary" style="flex: 1; background: #666; text-decoration: none;">إنشاء حساب</a>
        </div>
        <button onclick="closeLoginModal()" style="margin-top: 15px; background: none; border: none; color: #999; cursor: pointer;">إغلاق</button>
    </div>
</div>

<!-- Address Required Modal -->
<div id="addressModal" class="modal-overlay">
    <div class="modal-content">
        <i class="fa fa-map-marked-alt" style="font-size: 50px; color: var(--dark-green); margin-bottom: 20px;"></i>
        <h3>يجب إكمال بياناتك أولاً</h3>
        <p>عذراً، لا يمكنك طلب القطعة قبل إضافة عنوانك ورقم جوالك في ملفك الشخصي لتسهيل عملية التواصل والتسليم.</p>
        <div style="display: flex; gap: 10px;">
            <a href="profile.php" class="btn-primary" style="flex: 1; text-decoration: none;">الانتقال للملف الشخصي</a>
            <button onclick="closeModal()" class="btn-primary" style="flex: 1; background: #666;">إلغاء</button>
        </div>
    </div>
</div>

<script>
    const isLoggedIn = <?php echo $user ? 'true' : 'false'; ?>;
    const hasAddress = <?php echo $has_address ? 'true' : 'false'; ?>;

    function handleRequest() {
        if (!isLoggedIn) {
            showLoginModal();
            return;
        }

        if (!hasAddress) {
            document.getElementById('addressModal').style.display = 'flex';
        } else {
            // Submit request via form or AJAX
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = 'beneficiary/request.php';
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'product_id';
            input.value = '<?php echo $product['id']; ?>';
            form.appendChild(input);
            document.body.appendChild(form);
            form.submit();
        }
    }

    function handleWishlist(productId, btn) {
        if (!isLoggedIn) {
            showLoginModal();
            return;
        }

        fetch('beneficiary/toggle_wishlist.php?id=' + productId)
            .then(response => response.json())
            .then(data => {
                const icon = btn.querySelector('i');
                const text = btn.querySelector('.btn-text');
                if (data.status === 'added') {
                    icon.classList.replace('fa-regular', 'fa-solid');
                    btn.style.background = '#cc0000';
                    text.innerText = 'حذف من المفضلة';
                } else {
                    icon.classList.replace('fa-solid', 'fa-regular');
                    btn.style.background = 'var(--dark-green)';
                    text.innerText = 'أضف للمفضلة';
                }
            });
    }

    function handleMessage() {
        if (!isLoggedIn) {
            showLoginModal();
            return;
        }
        window.location.href = "chat.php?receiver_id=<?php echo $product['donor_id']; ?>&product_id=<?php echo $product['id']; ?>";
    }

    function showLoginModal() {
        document.getElementById('loginModal').style.display = 'flex';
    }

    function closeLoginModal() {
        document.getElementById('loginModal').style.display = 'none';
    }

    function closeModal() {
        document.getElementById('addressModal').style.display = 'none';
    }
</script>

</body>
</html>
