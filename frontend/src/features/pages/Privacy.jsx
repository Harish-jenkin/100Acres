import LegalPage from './LegalPage';

export default function Privacy() {
  return (
    <LegalPage
      title="Privacy Policy"
      updated="Last updated: 27 November 2026"
    >
      <p>
        100Acres ("we", "us") respects your privacy and is committed to handling personal data in
        line with the principles of India's <strong>Digital Personal Data Protection Act, 2023 (DPDP)</strong>.
        This policy explains what we collect, why, and the choices you have.
      </p>

      <h2>1. Information we collect</h2>
      <ul>
        <li><strong>Account data</strong> — name, email address, mobile number, password (hashed), role and, for agents/builders, organisation and RERA details.</li>
        <li><strong>Listing data</strong> — property details, photos/videos you upload, location and contact information you choose to display.</li>
        <li><strong>Usage data</strong> — property views (deduplicated), saved properties, enquiries, site-visit requests and server logs.</li>
        <li><strong>Support data</strong> — messages you send us via the contact page or email.</li>
      </ul>

      <h2>2. How we use it</h2>
      <ul>
        <li>To operate the marketplace: publish listings, connect buyer enquiries and site-visit requests with advertisers, and send transactional notifications.</li>
        <li>To verify accounts (email verification, mobile OTP) and to secure the platform (rate limiting, moderation, abuse reports, audit logs).</li>
        <li>To process subscription payments through our payment gateway (Razorpay). <strong>Card/banking data never touches our servers</strong> — it is handled entirely by the gateway.</li>
      </ul>

      <h2>3. What is public</h2>
      <p>
        Approved listings are publicly visible. Advertiser contact details are shown on listings
        only as configured by your profile privacy settings; you can hide your phone number from
        listings at any time. Your email address is never published.
      </p>

      <h2>4. Sharing</h2>
      <p>
        We do not sell personal data. We share it only with service providers strictly necessary
        to run the platform (e-mail delivery, SMS/OTP provider, payment gateway, hosting) under
        confidentiality obligations, and when required by law.
      </p>

      <h2>5. Data retention & deletion</h2>
      <ul>
        <li>You can deactivate your account from your profile at any time (soft, reversible).</li>
        <li>Full deletion of account data is performed by our team on request, subject to legal retention needs (e.g. payment records, moderation audit logs).</li>
        <li>Media not attached to any listing is removed automatically in a nightly cleanup job.</li>
      </ul>

      <h2>6. Security</h2>
      <p>
        Passwords are stored with bcrypt; tokens use Laravel Sanctum; uploads are validated for
        type and size before storage; sensitive actions are rate-limited; admin actions are
        audit-logged. No system is perfectly secure — please use a unique password and tell us
        immediately if you notice anything suspicious.
      </p>

      <h2>7. Your rights</h2>
      <p>
        You may access, correct or delete your personal data, withdraw consent (which may limit
        features like posting), and raise grievances with us via the <a href="/contact">contact page</a>.
        We respond to verified requests within a reasonable timeframe.
      </p>

      <h2>8. Cookies & similar</h2>
      <p>
        We use essential cookies/session storage for login sessions and to deduplicate property
        view counts. We do not use advertising trackers.
      </p>

      <h2>9. Changes</h2>
      <p>
        We may update this policy as the platform evolves; material changes will be announced on
        the site or by email.
      </p>
    </LegalPage>
  );
}
