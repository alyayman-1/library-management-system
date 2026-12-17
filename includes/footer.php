<?php
/** footer.php - closes the tags opened in header.php */
$user = current_user();
?>
<?php if ($user): ?>
        </main>
    </div>
<?php else: ?>
    </main>
<?php endif; ?>
<footer class="footer">Library System &middot; Phase 1 UI prototype</footer>
</body>
</html>
