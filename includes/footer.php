
</main>
<footer id="footer-main" class="container-fluid px-3 py-5">
  <div class="row">
      <div class="col-6 col-md-3 mb-4">
        <h5 class="footer-title">لینک‌های مفید</h5>
        <ul class="nav flex-column">
          <li class="nav-item"><a href="about.php" class="nav-link p-0 footer-link <?php echo is_active('about.php'); ?>"><i class="bi bi-info-circle me-2"></i>درباره ما</a></li><li class="nav-item"><a href="#" class="nav-link p-0 footer-link <?php echo is_active('#'); ?>"><i class="bi bi-gear me-2"></i>خدمات</a></li><li class="nav-item"><a href="#" class="nav-link p-0 footer-link <?php echo is_active('#'); ?>"><i class="bi bi-shield-lock me-2"></i>سیاست حفظ حریم خصوصی</a></li>
        </ul>
      </div>
      <div class="col-6 col-md-3 mb-4">
        <h5 class="footer-title">راهنما</h5>
        <ul class="nav flex-column">
          <li class="nav-item"><a href="#" class="nav-link p-0 footer-link <?php echo is_active('#'); ?>"><i class="bi bi-question-circle me-2"></i>سوالات متداول</a></li><li class="nav-item"><a href="#" class="nav-link p-0 footer-link <?php echo is_active('#'); ?>"><i class="bi bi-headset me-2"></i>پشتیبانی</a></li>
        </ul>
      </div></div>
  <div class="d-flex flex-column flex-sm-row justify-content-between border-top">
    <p>© 2024 تمام حقوق محفوظ است.</p>
    <ul class="nav list-unstyled d-flex">
      <li class="ms-3"><a class="footer-social-link" href="#"><i class="bi bi-twitter-x"></i></a></li><li class="ms-3"><a class="footer-social-link" href="#"><i class="bi bi-instagram"></i></a></li><li class="ms-3"><a class="footer-social-link" href="#"><i class="bi bi-linkedin"></i></a></li>
    </ul>
  </div>
</footer>
</div> <!-- inner rtl wrapper -->
</div> <!-- .page-main-container -->
</div> <!-- .page-layout-wrapper -->
<?php if (true) : ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<?php endif; ?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const toggler = document.getElementById('sidebar-toggler'); const sidebar = document.querySelector('.page-sidebar'); if (toggler && sidebar) toggler.addEventListener('click', () => sidebar.classList.toggle('collapsed'));
});
</script>
</body>
</html>
