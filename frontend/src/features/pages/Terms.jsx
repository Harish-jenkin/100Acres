import LegalPage from './LegalPage';

export default function Terms() {
  return (
    <LegalPage
      title="Terms & Conditions"
      updated="Last updated: 27 November 2026"
    >
      <p>
        Welcome to 100Acres. By accessing or using the platform you agree to these Terms. If you
        do not agree, please do not use the service.
      </p>

      <h2>1. What 100Acres is</h2>
      <p>
        100Acres is an online classifieds platform that allows owners, agents and builders to
        advertise real estate, and buyers/tenants to discover them and contact advertisers.
        <strong> We are not a party to any transaction</strong> between buyers and advertisers, we
        are not a real-estate broker, and we do not verify legal title, ownership documents or the
        accuracy of every claim made in a listing.
      </p>

      <h2>2. Accounts & eligibility</h2>
      <ul>
        <li>You must provide accurate registration information and keep it current.</li>
        <li>You are responsible for your credentials and all activity under your account.</li>
        <li>Posting listings requires a verified email address (and, where enforced, a verified mobile number).</li>
        <li>Roles (buyer/owner/agent) determine your permissions; changing roles requires platform approval.</li>
      </ul>

      <h2>3. Listing rules</h2>
      <ul>
        <li>Post only properties you are authorised to advertise. Duplicate listings (same contact + locality + near-identical price) are blocked.</li>
        <li>All listings pass moderation before going live; we may approve, reject (with reason), feature or deactivate any listing.</li>
        <li>Edits to approved listings are re-moderated automatically.</li>
        <li>Prohibited: misleading prices/photos, false contact details, discriminatory content, illegal or unauthorised properties, spam.</li>
      </ul>

      <h2>4. Fees & subscriptions</h2>
      <p>
        Some features may require a paid subscription (see Plans & Pricing). Payments are handled
        by our gateway; subscriptions are governed by the plan terms shown at purchase. Unless
        stated otherwise, fees are non-refundable once the service period starts. Free features
        may change with notice.
      </p>

      <h2>5. User conduct</h2>
      <ul>
        <li>Do not scrape, reverse-engineer, overload or disrupt the platform.</li>
        <li>Do not harass advertisers or misuse contact information; enquiry and site-visit tools are for genuine interest only.</li>
        <li>Report listings that breach our rules using the report button rather than confronting the advertiser.</li>
      </ul>

      <h2>6. Content licence</h2>
      <p>
        You keep ownership of the content you upload. By posting it, you grant 100Acres a
        worldwide, royalty-free licence to host, display, and promote that content on the platform
        (including search results and promotional materials) while your listing is active.
      </p>

      <h2>7. Intellectual property</h2>
      <p>
        The 100Acres name, logo, design and software are our property. You may not copy branding
        or use our marks without permission.
      </p>

      <h2>8. Disclaimer & limitation of liability</h2>
      <p>
        The service is provided "as is". We disclaim all warranties regarding listing accuracy,
        availability, and fitness for a particular purpose. To the maximum extent permitted by
        law, our total liability for any claim relating to the service is limited to the amount
        you paid us in the 12 months preceding the claim. We are not liable for indirect or
        consequential losses, or for disputes between buyers and advertisers.
      </p>

      <h2>9. Suspension & termination</h2>
      <p>
        We may suspend or terminate accounts that breach these terms, post prohibited content, or
        abuse the platform. You may stop using the service and request account deactivation at any
        time.
      </p>

      <h2>10. Governing law</h2>
      <p>
        These terms are governed by the laws of India; courts at Warangal, Telangana have exclusive
        jurisdiction.
      </p>

      <h2>11. Changes</h2>
      <p>
        We may update these terms; continued use after an update constitutes acceptance. Significant
        changes will be notified on the site or by email.
      </p>
    </LegalPage>
  );
}
