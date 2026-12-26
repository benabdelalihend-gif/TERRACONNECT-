</main>

<footer>© 2026 TerraConnect - Agriculture durable</footer>
    </div>
<?php foreach (($extraJs ?? []) as $js): ?><script src="<?= $h($js) ?>?v=<?= (int) @filemtime(__DIR__ . '/../../' . $js) ?>" defer></script>
<?php endforeach; ?>
<script src="../js/menu-profil.js" defer></script>
</body>
</html>
