</main>
<script src="<?= e(url('public/js/app.js')) ?>"></script>
<?php if (!empty($scripts) && is_array($scripts)): ?>
    <?php foreach ($scripts as $script): ?>
        <script src="<?= e(url($script)) ?>"></script>
    <?php endforeach; ?>
<?php endif; ?>
</body>
</html>