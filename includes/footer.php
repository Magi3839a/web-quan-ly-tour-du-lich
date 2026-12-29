</main>

<footer class="site-footer pt-5 pb-4">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-5">
                <h5 class="text-white fw-bold mb-3"><?= e(APP_NAME) ?></h5>
                <p class="small mb-3">
                    Website đặt và quản lý tour du lịch trực tuyến với đầy đủ thông tin lịch trình tham quan, lưu trú khách sạn, thực đơn nhà hàng và thanh toán hóa đơn.
                </p>
                <p class="small mb-1"><i class="bi bi-geo-alt me-2 text-warning"></i>Đường 3/2, Quận Ninh Kiều, TP. Cần Thơ</p>
                <p class="small mb-0"><i class="bi bi-telephone me-2 text-warning"></i><?= e(SUPPORT_PHONE) ?> - Hỗ trợ đặt tour mỗi ngày</p>
            </div>
            <div class="col-lg-3 col-md-6">
                <h6 class="text-white fw-semibold mb-3">Liên kết nhanh</h6>
                <ul class="list-unstyled small">
                    <li class="mb-2"><a href="<?= e(url('index.php')) ?>">Trang chủ</a></li>
                    <li class="mb-2"><a href="<?= e(url('tours.php')) ?>">Danh sách tour</a></li>
                    <li class="mb-2"><a href="<?= e(url('my-bookings.php')) ?>">Tra cứu đơn đặt tour</a></li>
                    <li class="mb-2"><a href="<?= e(url('login.php')) ?>">Đăng nhập / Đăng ký</a></li>
                </ul>
            </div>
            <div class="col-lg-4 col-md-6">
                <h6 class="text-white fw-semibold mb-3">Thông tin thực hiện</h6>
                <ul class="list-unstyled small">
                    <li class="mb-2"><i class="bi bi-person-badge me-2 text-info"></i>Sinh viên thực hiện: <strong class="text-white"><?= e(STUDENT_NAME) ?></strong></li>
                    <li class="mb-2"><i class="bi bi-upc-scan me-2 text-info"></i>Mã số sinh viên: <strong class="text-white"><?= e(STUDENT_ID) ?></strong></li>
                    <li class="mb-2"><i class="bi bi-mortarboard me-2 text-info"></i>Ngành Hệ thống Thông tin - Trường CNTT&amp;TT, ĐH Cần Thơ</li>
                </ul>
            </div>
        </div>
        <hr class="border-secondary my-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center small">
            <span>&copy; <?= date('Y') ?> <?= e(APP_NAME) ?>. Thực hiện bởi <?= e(STUDENT_NAME) ?> (<?= e(STUDENT_ID) ?>).</span>
            <span>Niên luận Cơ sở ngành Hệ thống Thông tin</span>
        </div>
    </div>
</footer>

<script src="<?= e(url('assets/vendor/bootstrap/bootstrap.bundle.min.js')) ?>"></script>
<script src="<?= e(url('assets/js/app.js')) ?>"></script>
</body>
</html>
