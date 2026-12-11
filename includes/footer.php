<?php /** includes/footer.php — pied de page et scripts (inclus par page_end()) */ ?>
</main>
<footer class="app-footer"><?php echo e(APP_NAME) ?> PRO &copy; <?php echo date('Y') ?> — <?php echo e(APP_SUB) ?></footer>
</div>
<script src="<?php echo e(url('assets/vendor/bootstrap/bootstrap.bundle.min.js')) ?>"></script>
<?php echo (isset($GLOBALS['PAGE']['extra_js']) ? $GLOBALS['PAGE']['extra_js'] : '')?>
<script src="<?php echo e(url('assets/js/app.js?v=' . APP_VERSION)) ?>"></script>
</body>
</html>
