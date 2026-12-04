<footer class="footer">
    <div class="container">
        <div class="footer-minimal">
            <p>جميع الحقوق محفوظة &copy; <?php echo date('Y'); ?> — <strong>منصة الوكالة | ALWAKALA</strong></p>
            <a href="https://wa.me/<?php echo $SUPPORT_WHATSAPP ?? '967770037401'; ?>?text=<?php echo urlencode('السلام عليكم، أرغب في استضافة محلي لقطع الغيار على منصة الوكالة (ALWAKALA)'); ?>"
                target="_blank" class="footer-wa-link">
                <i class="fa-brands fa-whatsapp"></i> انضم كصاحب محل
            </a>
        </div>
    </div>
</footer>

<!-- حاوية الإشعارات الفورية الأنيقة (Toast) -->
<div class="toast-container" id="toastContainer"></div>

<script src="js/app.js?v=<?php echo @filemtime(__DIR__ . '/../js/app.js'); ?>"></script>
</body>

</html>