<?php
declare(strict_types=1);

use App\Core\Helpers;

$appName = (string) ($appConfig['app_name'] ?? 'FlowState TaskManager');
$appAuthor = (string) ($appConfig['app_author'] ?? 'Riad Rahimbayov');
?>
            </main>

            <footer class="workspace-footer no-print">
                <span>&copy; 2025&ndash;<?= date('Y') ?> <strong><?= Helpers::e($appAuthor) ?></strong> &mdash; <?= Helpers::e($appName) ?></span>
                <span class="footer-mono">Personal Productivity Workspace</span>
            </footer>
        </div>
    </div>

    <script src="assets/js/app.js"></script>
    <?= $extraScripts ?? '' ?>
</body>
</html>
