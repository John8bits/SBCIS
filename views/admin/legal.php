<?php
declare(strict_types=1);

use App\Support\AdminSession;
use App\Support\View;

require_once __DIR__ . '/../../config/bootstrap.php';
AdminSession::requireLogin();
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

$document = (string) ($_GET['document'] ?? 'terms');
if (!in_array($document, ['terms', 'privacy'], true)) {
    http_response_code(404);
    exit('Document not found.');
}
$isSuperAdmin = AdminSession::isSuperAdmin();
$audience = $isSuperAdmin ? 'Super Admin' : 'Admin';
$title = $audience . ' ' . ($document === 'privacy' ? 'Privacy Policy' : 'Terms of Use');
$subtitle = 'Guidance for your SBCIS access and responsibilities';
$section = 'legal_' . $document;
$activePage = 'legal.php';
$escape = [View::class, 'escape'];
$extraHead = '<link rel="stylesheet" href="../../src/css/admin-legal.css?v=' . filemtime(__DIR__ . '/../../src/css/admin-legal.css') . '">';
require __DIR__ . '/overview_shell.php';
?>
<div class="admin-legal">
    <nav class="admin-legal-switch" aria-label="Your legal documents">
        <a href="legal.php?document=terms"<?= $document === 'terms' ? ' aria-current="page"' : '' ?>>Terms of Use</a>
        <a href="legal.php?document=privacy"<?= $document === 'privacy' ? ' aria-current="page"' : '' ?>>Privacy Policy</a>
    </nav>
    <p class="admin-legal-audience"><i class="fa-solid fa-shield-halved" aria-hidden="true"></i> For <?= $escape($audience) ?> accounts only</p>
    <article class="admin-legal-reading" aria-label="<?= $escape($title) ?>">
        <?php if ($document === 'privacy'): ?>
            <p class="admin-legal-lead">This notice explains the account and activity information processed when you administer SBCIS. The public map has a separate <a href="../privacy.php">Public Privacy Policy</a>.</p>
            <nav class="admin-legal-toc" aria-label="On this page"><a href="#account-data">Account data</a><a href="#activity-data">Activity records</a><a href="#access-sharing">Access and sharing</a><a href="#retention-rights">Retention and rights</a></nav>
            <section id="account-data"><h2>Account and sign-in data</h2>
                <p>SBCIS stores your sign-in email, password hash, and role. It uses a session cookie to keep you signed in. Failed sign-in counts are linked to a hash of the network address; security events can also be written to server logs using shortened hashes of the email and network address. Password reset requests may send your email address and a one-use reset link to the configured email provider.</p>
            </section>
            <section id="activity-data"><h2>Administrative activity</h2>
                <p>SBCIS records some sign-ins, sign-outs, record changes, and import or validation actions in audit and import history. Uploaded municipality workbooks, review results, and backups may contain source record information. These records support access control, data quality, troubleshooting, and recovery.</p>
                <?php if ($isSuperAdmin): ?><p>Your superadmin account may also be associated with administrator account changes and notification preferences. The Notifications &amp; Alerts page stores system event notifications and their read status for superadmin review.</p><?php endif; ?>
            </section>
            <section id="access-sharing"><h2>Access and sharing</h2>
                <p>Administration pages require an authorized account. Superadmins can manage administrator accounts and inspect the available audit and notification pages; ordinary admins do not have those settings permissions. Public visitors can see records published to the public GIS map, so review source data before publication. Backup and export files should be handled only by authorized personnel.</p>
            </section>
            <section id="retention-rights"><h2>Retention, protection, and your rights</h2>
                <p>Admin sessions expire by default after 30 minutes of inactivity or 8 hours from sign-in; deployments can configure different limits. Password reset links expire after 30 minutes. SBCIS uses password hashing, role checks, and browser security headers. No confirmed deletion schedule was found for server logs, audit records, notifications, uploaded files, or backups.</p>
                <p>Under applicable Philippine privacy law, rights may include being informed, access, correction, erasure or blocking, and data portability where applicable. The responsible organization, direct privacy contact, processing bases, and retention schedule still need client or Data Protection Officer confirmation. Until then, raise account concerns through your supervising administrator.</p>
            </section>
        <?php else: ?>
            <p class="admin-legal-lead">These terms apply to your authenticated SBCIS role. The public GIS map has separate <a href="../terms.php">Public Terms of Use</a>.</p>
            <nav class="admin-legal-toc" aria-label="On this page"><a href="#authorized-use">Authorized use</a><a href="#dataset-care">Dataset care</a><a href="#confidentiality">Confidentiality</a><?php if ($isSuperAdmin): ?><a href="#superadmin-duties">Superadmin duties</a><?php endif; ?></nav>
            <section id="authorized-use"><h2>Authorized use and account security</h2>
                <p>Use only your assigned account and permissions for SBCIS work. Keep your password private, sign out on shared devices, and do not bypass access controls or use another person's credentials. Administrative actions may be recorded in audit history.</p>
            </section>
            <section id="dataset-care"><h2>Municipality data and technical records</h2>
                <p>Check municipality workbook sources, project and borehole identities, depth rows, coordinates, classifications, and bearing capacity values before applying an import or editing a record. Review the import preview and validation issues before merge or replacement. Do not treat unverified coordinates as mapped borehole locations or publish a record that still needs source verification.</p>
            </section>
            <section id="confidentiality"><h2>Confidentiality and exports</h2>
                <p>Use uploaded workbooks, source reports, exports, and backups only for authorized SBCIS work. Protect them from unauthorized access, modification, or disclosure. Avoid adding unnecessary personal information to records that may appear on the public map.</p>
            </section>
            <?php if ($isSuperAdmin): ?><section id="superadmin-duties"><h2>Superadmin responsibilities</h2>
                <p>Grant and change administrator roles only for authorized personnel. Review account changes, audit history, and security notifications within the superadmin settings available to you. Remove access when no longer authorized, and protect backups and configuration credentials used for system operations. Do not use elevated access to conceal or improperly alter official records.</p>
            </section><?php endif; ?>
        <?php endif; ?>
        <p class="admin-legal-review">The responsible organization and a direct contact address have not been confirmed. The privacy and terms text needs review by the client or designated Data Protection Officer before final publication.</p>
    </article>
</div>
</main>
</div>
</body>
</html>
