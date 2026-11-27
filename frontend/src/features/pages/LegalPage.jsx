/**
 * Shared shell for legal pages (Privacy Policy, Terms & Conditions).
 * Usage: <LegalPage title="..." updated="...">content…</LegalPage>
 */
export default function LegalPage({ title, updated, children }) {
  return (
    <>
      <section className="hero py-5">
        <div className="container py-3">
          <h1>{title}</h1>
          <p className="lead-soft small mb-0">{updated}</p>
        </div>
      </section>

      <div className="container py-5">
        <div className="row justify-content-center">
          <div className="col-lg-9 legal-page">
            {children}
          </div>
        </div>
      </div>
    </>
  );
}
