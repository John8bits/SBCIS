<?php
require_once __DIR__ . '/../config/bootstrap.php';
$legalTitle = 'Privacy Policy';
$legalDescription = 'How the public SBCIS website and GIS map handle visitor information.';
$legalPage = 'privacy';
$legalUpdated = 'January 2, 2027';
require __DIR__ . '/partials/legal_top.php';
?>
    <div class="legal-document">
    <div class="legal-layout">
      <div class="legal-content">
        <p class="legal-lead">You can view the public website, published borehole records, soil information, and GIS map without an account. The site does not ask public map visitors to provide a name or email address. Map searches and selections use the public data shown in the browser or requested from SBCIS.</p>
        <section id="technical-data"><h2>Technical data and cookies</h2>
          <p>Opening a public page starts a browser session used by the administrator sign-in form and its security token. Its session cookie is not an advertising cookie. If you use the administrator sign-in or password-reset forms, the submitted email and request details are processed to authenticate or deliver a reset link; role-specific information is available in the Admin Panel after sign-in.</p>
          <p>The hosting service may record ordinary request details such as IP address, requested page, browser information, and time to deliver and protect the website. No analytics or advertising tracker was identified in the application code reviewed for this policy. Hosting-level logging and any tools added by a deployment still need operator confirmation.</p>
        </section>
        <section id="map-providers"><h2>External map and interface services</h2>
          <p>The public map requests tiles or imagery from OpenStreetMap and Esri, and the website loads some fonts and interface libraries from external providers. Those providers may receive technical request information directly from your browser under their own terms and privacy practices. Publicly published borehole and soil information is available to other visitors who open the map.</p>
        </section>
        <section id="retention"><h2>Retention and protection</h2>
          <p>The session cookie is set for the browser session. SBCIS uses browser security headers and limits administrator functions to authenticated accounts. The operator has not confirmed the hosting log or session-storage retention schedule, so no fixed period is stated here.</p>
        </section>
        <section id="rights"><h2>Your rights and contact</h2>
          <p>Under Republic Act No. 10173, rights may include being informed about personal-data processing, access, correction, erasure or blocking, and data portability where applicable. You may raise a concern with the <a href="https://privacy.gov.ph/" rel="noopener noreferrer">National Privacy Commission</a>. SBCIS administrators operate the website; the responsible organization, applicable processing bases, and a direct privacy request address still need client or Data Protection Officer confirmation.</p>
        </section>
      </div>
    </div>
    </div>
<?php require __DIR__ . '/partials/legal_bottom.php'; ?>
