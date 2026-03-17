    </div>
    
    <?php
    // Determine base path for assets
    $is_in_pages = strpos($_SERVER['PHP_SELF'], '/pages/') !== false;
    $assets_path = $is_in_pages ? '../assets' : 'assets';
    ?>
    <script src="<?php echo $assets_path; ?>/js/bootstrap.bundle.min.js"></script>
</body>
</html>

