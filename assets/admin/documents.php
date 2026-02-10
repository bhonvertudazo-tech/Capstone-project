<?php
require_once '../config.php';
requireLogin();

require_once '../includes/admin_header.php';

$pageTitle = 'Documents';
$pageDescription = 'Manage document requests, approvals, and printing.';

renderAdminHeader($pageTitle);
renderAdminPageHeader($pageTitle, $pageDescription);
?>

        <div class="form-card">
            <div class="card-body">
                <p class="text-muted">Document request management will be displayed here with filters, approve/reject actions, and print options.</p>
            </div>
        </div>

<?php renderAdminFooter(); ?>
