<?php
require_once __DIR__ . '/../config/bootstrap.php';
$legalTitle = 'Privacy Policy';
$legalDescription = 'How SBCIS handles information about public map visitors and administrator accounts.';
$legalPage = 'privacy';
require __DIR__ . '/partials/legal_top.php';
?>
    <aside class="legal-review" role="note">
      <strong>Publication details still needed</strong>
      <p>SBCIS administrators operate this site. The responsible organization, a privacy request email or address, the legal basis for each type of personal-data processing, and retention periods for logs, audit records, notifications, and backups have not yet been confirmed. This notice should be completed and reviewed before it is presented as a final policy.</p>
    </aside>
    <div class="legal-layout">
      <nav class="legal-toc" aria-label="On this page">
        <strong>On this page</strong>
        <a href="#public-visitors">Public visitors</a>
        <a href="#administrators">Administrators</a>
        <a href="#sharing">Map services and sharing</a>
        <a href="#retention">Retention and security</a>
        <a href="#rights">Your choices and rights</a>
        <a href="#contact">Contact and updates</a>
      </nav>
      <div class="legal-content">
        <section id="public-visitors">
          <h2>Public visitors</h2>
          <p>You can view the public GIS map without creating an account. The map displays published borehole and soil investigation information, including locations and soil bearing capacity estimates. Your map searches and selections run in the browser or request the published map data from SBCIS.</p>
          <p>Opening the public website starts a session used for the administrator sign-in form and its security token. The session cookie is not an advertising cookie. The web host may also process ordinary request details, such as your IP address, requested page, browser information, and time, to deliver and secure the site. SBCIS does not currently provide a public visitor account or a newsletter subscription.</p>
        </section>
        <section id="administrators">
          <h2>Administrators</h2>
          <p>Authorized administrators provide an email address and password to sign in. SBCIS stores a password hash, account role, and session information. It also processes sign-in attempts and security events to help protect accounts.</p>
          <p>Administrator work can create audit history, import and validation history, notification records, uploaded workbooks, and backups. These records support accountability, data quality, and recovery. Password reset requests may send the administrator's email address and a reset link to the configured email delivery provider. Access to administration functions is restricted by account permissions. Administrators should avoid uploading unnecessary personal information into soil records or source files.</p>
        </section>
        <section id="sharing">
          <h2>Map services and sharing</h2>
          <p>The public GIS map loads map imagery or tiles and interface files from third-party services, including OpenStreetMap, Esri, Google Fonts, and software content delivery networks. When your browser requests those resources, the providers may receive technical request information under their own privacy terms. Map attribution remains visible in the interface.</p>
          <p>Published borehole and soil data are visible to anyone who opens the public map. Administrators should review records before publication, especially project names or notes that could identify a person.</p>
        </section>
        <section id="retention">
          <h2>Retention and security</h2>
          <p>By default, administrator sessions expire after 30 minutes of inactivity or 8 hours from sign-in; the deployment can configure different session limits. Password reset links expire after 30 minutes. The current implementation does not establish a documented automatic deletion period for server logs, audit records, notifications, uploaded files, or backups. The responsible organization must set and publish appropriate retention periods before this notice is finalized.</p>
          <p>SBCIS uses access controls, password hashing, and browser security headers. No online system can guarantee absolute security. Administrators should use individual accounts and protect exported files and backups.</p>
        </section>
        <section id="rights">
          <h2>Your choices and rights</h2>
          <p>You can browse the map without signing in. You may request information about personal data held about you, ask for correction of inaccurate information, or raise a privacy concern, subject to applicable law. You may also contact the <a href="https://privacy.gov.ph/" rel="noopener noreferrer">National Privacy Commission</a> about a privacy complaint. Administrators may request help with account data through their supervising administrator.</p>
        </section>
        <section id="contact">
          <h2>Contact and updates</h2>
          <p>A verified privacy contact has not yet been supplied. Until one is published here, contact the SBCIS administrators through the organization that provided access to the website. This is a temporary route and must be replaced with a direct privacy contact before final publication.</p>
          <p>If SBCIS changes how it handles data, this notice should be updated and the date above revised.</p>
        </section>
      </div>
    </div>
<?php require __DIR__ . '/partials/legal_bottom.php'; ?>
