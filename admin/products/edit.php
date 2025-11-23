<?php
require_once '../../config/config.php';
check_permission('admin');

$product = new Product($db);
$category = new Category($db);

$message = '';
$error = '';

$product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$product_id) redirect('index.php');

$product_data = $product->getById($product_id);
if (!$product_data) redirect('index.php');

$form_data = $product_data;
$categories = $category->getAll(false);

// دسته‌بندی‌های محصول
$product_categories = $product->getProductCategories($product_id);
$selected_category_ids = array_column($product_categories, 'id');

// گالری تصاویر
$gallery_urls = $product->getGalleryUrls($product_id);
$gallery_urls_text = implode("\n", $gallery_urls);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $form_data = sanitize_input($_POST);
    
    $errors = [];
    
    if (empty($form_data['name'])) {
        $errors[] = 'نام محصول الزامی است.';
    }
    
    if (empty($form_data['code'])) {
        $errors[] = 'کد محصول الزامی است.';
    } elseif ($product->codeExists($form_data['code'], $product_id)) {
        $errors[] = 'این کد قبلاً استفاده شده.';
    }
    
    if (empty($form_data['category_ids']) || !is_array($form_data['category_ids'])) {
        $errors[] = 'انتخاب حداقل یک دسته‌بندی الزامی است.';
    }
    
    $price_fields = ['price_representative', 'price_partner', 'price_expert', 'price_consumer'];
    foreach ($price_fields as $field) {
        if (!is_numeric($form_data[$field]) || $form_data[$field] < 0) {
            $form_data[$field] = 0;
        }
    }
    
    if (!empty($form_data['main_image_url'])) {
        if (!filter_var($form_data['main_image_url'], FILTER_VALIDATE_URL)) {
            $errors[] = 'لینک تصویر اصلی معتبر نیست.';
        }
    }
    
    $gallery_urls = [];
    if (!empty($form_data['gallery_urls'])) {
        $urls = explode("\n", $form_data['gallery_urls']);
        foreach ($urls as $url) {
            $url = trim($url);
            if (!empty($url)) {
                if (filter_var($url, FILTER_VALIDATE_URL)) {
                    $gallery_urls[] = $url;
                } else {
                    $errors[] = "لینک گالری معتبر نیست: $url";
                }
            }
        }
    }
    
    if (!empty($form_data['video_url'])) {
        if (!filter_var($form_data['video_url'], FILTER_VALIDATE_URL)) {
            $errors[] = 'آدرس ویدئو معتبر نیست.';
        }
    }
    
    if (empty($errors)) {
        $form_data['category_ids'] = $form_data['category_ids'];
        $form_data['gallery_urls_json'] = json_encode($gallery_urls);
        
        if ($product->update($product_id, $form_data)) {
            $message = 'محصول با موفقیت بروزرسانی شد.';
            $product_data = $product->getById($product_id);
            $form_data = $product_data;
            $selected_category_ids = array_column($product->getProductCategories($product_id), 'id');
            $gallery_urls_text = implode("\n", $product->getGalleryUrls($product_id));
        } else {
            $error = 'خطا در بروزرسانی محصول.';
        }
    } else {
        $error = implode('<br>', $errors);
        $form_data = array_merge($product_data, $form_data);
        $selected_category_ids = $form_data['category_ids'] ?? [];
        $gallery_urls_text = $form_data['gallery_urls'] ?? '';
    }
}

$page_title = 'ویرایش محصول';
include '../../includes/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <?php include '../includes/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">ویرایش محصول</h1>
                <a href="index.php" class="btn btn-outline-secondary">بازگشت</a>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-success"><?php echo $message; ?></div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>

            <form method="POST">
                <div class="row">
                    <div class="col-lg-8">
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5>اطلاعات محصول</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">نام محصول *</label>
                                        <input type="text" class="form-control" name="name" 
                                               value="<?php echo htmlspecialchars($form_data['name'] ?? ''); ?>" required>
                                    </div>

                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">کد محصول *</label>
                                        <input type="text" class="form-control" name="code" 
                                               value="<?php echo htmlspecialchars($form_data['code'] ?? ''); ?>" required>
                                    </div>

                                    <div class="col-md-12 mb-3">
                                        <label class="form-label">دسته‌بندی‌ها *</label>
                                        <div class="border rounded p-3" style="max-height: 200px; overflow-y: auto;">
                                            <?php if (!empty($categories)): ?>
                                                <?php 
                                                $main_categories = [];
                                                $sub_categories = [];
                                                
                                                foreach ($categories as $cat) {
                                                    if (is_null($cat['parent_id'])) {
                                                        $main_categories[] = $cat;
                                                    } else {
                                                        $sub_categories[$cat['parent_id']][] = $cat;
                                                    }
                                                }
                                                ?>
                                                
                                                <?php foreach ($main_categories as $main_cat): ?>
                                                    <div class="form-check mb-2">
                                                        <input class="form-check-input" type="checkbox" 
                                                               name="category_ids[]" value="<?php echo $main_cat['id']; ?>"
                                                               id="cat_<?php echo $main_cat['id']; ?>"
                                                               <?php echo in_array($main_cat['id'], $selected_category_ids) ? 'checked' : ''; ?>>
                                                        <label class="form-check-label fw-bold text-primary" for="cat_<?php echo $main_cat['id']; ?>">
                                                            <i class="fas fa-folder me-1"></i>
                                                            <?php echo htmlspecialchars($main_cat['name']); ?>
                                                        </label>
                                                    </div>
                                                    
                                                    <?php if (isset($sub_categories[$main_cat['id']])): ?>
                                                        <?php foreach ($sub_categories[$main_cat['id']] as $sub_cat): ?>
                                                            <div class="form-check mb-1 ms-4">
                                                                <input class="form-check-input" type="checkbox" 
                                                                       name="category_ids[]" value="<?php echo $sub_cat['id']; ?>"
                                                                       id="cat_<?php echo $sub_cat['id']; ?>"
                                                                       <?php echo in_array($sub_cat['id'], $selected_category_ids) ? 'checked' : ''; ?>>
                                                                <label class="form-check-label text-muted" for="cat_<?php echo $sub_cat['id']; ?>">
                                                                    <i class="fas fa-file-alt me-1"></i>
                                                                    <?php echo htmlspecialchars($sub_cat['name']); ?>
                                                                </label>
                                                            </div>
                                                        <?php endforeach; ?>
                                                    <?php endif; ?>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </div>
                                    </div>

                                    <div class="col-md-12 mb-3">
                                        <label class="form-label">توضیحات</label>
                                        <textarea class="form-control" id="description" name="description" rows="6"><?php 
                                            // نمایش محتوای خام HTML بدون htmlspecialchars برای ادیتور
                                            echo $form_data['description'] ?? ''; 
                                        ?></textarea>
                                        
                                        <!-- پیش‌نمایش توضیحات -->
                                        <?php if (!empty($form_data['description'])): ?>
                                            <div class="mt-3">
                                                <label class="form-label">پیش‌نمایش توضیحات:</label>
                                                <div class="border rounded p-3 bg-light" style="max-height: 300px; overflow-y: auto;">
                                                    <?php 
                                                    // نمایش محتوای HTML به صورت رندر شده
                                                    echo $form_data['description']; 
                                                    ?>
                                                </div>
                                            </div>
                                        <?php endif; ?>
                                    </div>

                                    <div class="col-md-12 mb-3">
                                        <label class="form-label">آدرس ویدئو</label>
                                        <input type="url" class="form-control" name="video_url" 
                                               value="<?php echo htmlspecialchars($form_data['video_url'] ?? ''); ?>">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="card mb-4">
                            <div class="card-header">
                                <h5>قیمت‌گذاری</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">قیمت نماینده (ریال)</label>
                                        <input type="number" class="form-control" name="price_representative" 
                                               value="<?php echo $form_data['price_representative'] ?? 0; ?>" min="0">
                                    </div>
                                    
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">قیمت همکار (ریال)</label>
                                        <input type="number" class="form-control" name="price_partner" 
                                               value="<?php echo $form_data['price_partner'] ?? 0; ?>" min="0">
                                    </div>
                                    
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">قیمت کارشناس (ریال)</label>
                                        <input type="number" class="form-control" name="price_expert" 
                                               value="<?php echo $form_data['price_expert'] ?? 0; ?>" min="0">
                                    </div>
                                    
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">قیمت مصرف کننده (ریال)</label>
                                        <input type="number" class="form-control" name="price_consumer" 
                                               value="<?php echo $form_data['price_consumer'] ?? 0; ?>" min="0">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-4">
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5>تصویر شاخص</h5>
                            </div>
                            <div class="card-body">
                                <?php if (!empty($form_data['main_image_url'])): ?>
                                    <div class="text-center mb-3">
                                        <img src="<?php echo htmlspecialchars($form_data['main_image_url']); ?>" 
                                             class="img-fluid" style="max-height: 200px;">
                                        <div class="small text-muted mt-1">تصویر فعلی</div>
                                    </div>
                                <?php endif; ?>
                                
                                <label class="form-label">لینک تصویر اصلی</label>
                                <input type="url" class="form-control" name="main_image_url" 
                                       value="<?php echo htmlspecialchars($form_data['main_image_url'] ?? ''); ?>">
                                
                                <div class="text-center mt-3">
                                    <img id="main_image_preview" style="display: none; max-width: 100%; height: auto;">
                                </div>
                            </div>
                        </div>

                        <div class="card mb-4">
                            <div class="card-header">
                                <h5>گالری تصاویر</h5>
                            </div>
                            <div class="card-body">
                                <label class="form-label">لینک‌های تصاویر گالری</label>
                                <textarea class="form-control" name="gallery_urls" rows="8"><?php echo htmlspecialchars($gallery_urls_text); ?></textarea>
                                <div class="form-text">هر لینک در خط جداگانه</div>
                                
                                <?php if (!empty($gallery_urls)): ?>
                                    <div class="mt-3">
                                        <small class="text-muted">تصاویر فعلی:</small>
                                        <div class="row">
                                            <?php foreach ($gallery_urls as $url): ?>
                                                <div class="col-6 mb-2">
                                                    <img src="<?php echo htmlspecialchars($url); ?>" 
                                                         class="img-fluid rounded" style="height: 60px; object-fit: cover;">
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                <?php endif; ?>
                                
                                <div id="gallery_preview" class="row mt-3"></div>
                            </div>
                        </div>

                        <div class="card mb-4">
                            <div class="card-header">
                                <h6>اطلاعات محصول</h6>
                            </div>
                            <div class="card-body">
                                <div class="list-group list-group-flush">
                                    <div class="list-group-item d-flex justify-content-between px-0">
                                        <span>شناسه:</span>
                                        <strong><?php echo $product_data['id']; ?></strong>
                                    </div>
                                    <div class="list-group-item d-flex justify-content-between px-0">
                                        <span>وضعیت:</span>
                                        <span class="badge <?php echo $product_data['is_active'] ? 'bg-success' : 'bg-danger'; ?>">
                                            <?php echo $product_data['is_active'] ? 'فعال' : 'غیرفعال'; ?>
                                        </span>
                                    </div>
                                    <div class="list-group-item d-flex justify-content-between px-0">
                                        <span>تاریخ ایجاد:</span>
                                        <small class="text-muted">
                                            <?php echo date('Y/m/d H:i', strtotime($product_data['created_at'])); ?>
                                        </small>
                                    </div>
                                </div>
                            </div>
                        </div>


                    </div>
                </div>

                <div class="card">
                    <div class="card-body">
                        <button type="submit" class="btn btn-primary me-2">ذخیره تغییرات</button>
                        <a href="index.php" class="btn btn-secondary">انصراف</a>
                        
                        <!-- دکمه پیش‌نمایش توضیحات -->
                        <button type="button" class="btn btn-info me-2" onclick="previewDescription()">
                            پیش‌نمایش توضیحات
                        </button>
                    </div>
                </div>
            </form>
        </main>
    </div>
</div>

<!-- Modal برای پیش‌نمایش توضیحات -->
<div class="modal fade" id="descriptionPreviewModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">پیش‌نمایش توضیحات</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="descriptionPreviewContent" class="border rounded p-3"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">بستن</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.tiny.cloud/1/u91ty2sy0tkkig9umbwybvtm6yohdhras5soe40sdofnryuf/tinymce/6/tinymce.min.js" referrerpolicy="origin"></script>

<script>
// تنظیم TinyMCE
tinymce.init({
    selector: '#description',
    height: 300,
    language: 'fa',
    directionality: 'rtl',
    plugins: [
        'advlist', 'autolink', 'lists', 'link', 'image', 'charmap', 'preview',
        'anchor', 'searchreplace', 'visualblocks', 'code', 'fullscreen',
        'insertdatetime', 'media', 'table', 'help', 'wordcount'
    ],
    toolbar: 'undo redo | blocks | ' +
    'bold italic forecolor | alignleft aligncenter ' +
    'alignright alignjustify | bullist numlist outdent indent | ' +
    'removeformat | help',
    content_style: 'body { font-family: Vazir, Arial, sans-serif; font-size: 14px; direction: rtl; }',
    setup: function (editor) {
        editor.on('change', function () {
            editor.save();
            // بروزرسانی پیش‌نمایش در صورت وجود
            updateDescriptionPreview();
        });
    }
});

// تابع پیش‌نمایش توضیحات
function previewDescription() {
    const description = tinymce.get('description').getContent();
    document.getElementById('descriptionPreviewContent').innerHTML = description;
    
    // نمایش modal
    const modal = new bootstrap.Modal(document.getElementById('descriptionPreviewModal'));
    modal.show();
}

// بروزرسانی پیش‌نمایش در صفحه
function updateDescriptionPreview() {
    const previewElement = document.querySelector('.bg-light');
    if (previewElement) {
        const description = tinymce.get('description').getContent();
        previewElement.innerHTML = description;
    }
}

document.addEventListener('DOMContentLoaded', function() {
    const mainImageInput = document.querySelector('input[name="main_image_url"]');
    const mainImagePreview = document.getElementById('main_image_preview');
    
    if (mainImageInput) {
        mainImageInput.addEventListener('input', function() {
            const url = this.value.trim();
            if (url && isValidImageUrl(url)) {
                mainImagePreview.src = url;
                mainImagePreview.style.display = 'block';
            } else {
                mainImagePreview.style.display = 'none';
            }
        });
    }
    
    const galleryInput = document.querySelector('textarea[name="gallery_urls"]');
    const galleryPreview = document.getElementById('gallery_preview');
    
    if (galleryInput) {
        galleryInput.addEventListener('input', function() {
            const urls = this.value.split('\n').filter(url => url.trim() !== '');
            galleryPreview.innerHTML = '';
            
            urls.forEach(function(url) {
                url = url.trim();
                if (isValidImageUrl(url)) {
                    const col = document.createElement('div');
                    col.className = 'col-6 mb-2';
                    
                    const img = document.createElement('img');
                    img.src = url;
                    img.className = 'img-fluid rounded';
                    img.style.height = '80px';
                    img.style.objectFit = 'cover';
                    
                    col.appendChild(img);
                    galleryPreview.appendChild(col);
                }
            });
        });
    }
});

function isValidImageUrl(url) {
    return /^https?:\/\/.+\.(jpg|jpeg|png|gif|webp)(\?.*)?$/i.test(url);
}
</script>

<?php include '../../includes/footer.php'; ?>