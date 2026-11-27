import { useState } from 'react';
import { Link } from 'react-router-dom';

const WHATSAPP_NUMBER = '919999999999'; // 10-digit number in international format, no '+'

const channels = [
  { icon: '📞', label: 'Phone', value: '+91 99999 99999', href: 'tel:+919999999999' },
  { icon: '✉️', label: 'Email', value: 'support@100acres.test', href: 'mailto:support@100acres.test' },
  { icon: '💬', label: 'WhatsApp', value: 'Chat with us instantly', href: `https://wa.me/${WHATSAPP_NUMBER}` },
  { icon: '🕐', label: 'Support hours', value: 'Mon–Sat, 9:30 AM – 6:30 PM IST', href: null },
  { icon: '📌', label: 'Address', value: '100Acres, Warangal, Telangana, India', href: null },
];

const faqs = [
  {
    q: 'Do I need an account to search properties?',
    a: 'No. Browsing, searching and viewing property details are open to everyone. You only need an account to save properties, send enquiries, request site visits or post a listing.',
  },
  {
    q: 'How long does moderation take?',
    a: 'Most listings are reviewed within 24 hours. You will receive a notification the moment your property is approved (or if we need changes, with a reason).',
  },
  {
    q: 'I found incorrect or suspicious information on a listing.',
    a: 'Use the "Report this listing" button on the property page. Our moderation team reviews every report and takes the listing down if it breaks the rules.',
  },
  {
    q: 'Can I change my role from Buyer to Owner?',
    a: 'Yes — request it from your profile or contact support and we will upgrade your account.',
  },
];

export default function Contact() {
  const [form, setForm] = useState({ name: '', email: '', subject: '', message: '' });
  const [sent, setSent] = useState(false);
  const [sending, setSending] = useState(false);
  const [openFaq, setOpenFaq] = useState(0);

  const onSubmit = (e) => {
    e.preventDefault();
    setSending(true);
    // Simple mailto handoff — no backend endpoint needed for support mail.
    const body = encodeURIComponent(`${form.message}\n\n— ${form.name} (${form.email})`);
    window.location.href = `mailto:support@100acres.test?subject=${encodeURIComponent(form.subject || '100Acres enquiry')}&body=${body}`;
    setSending(false);
    setSent(true);
  };

  return (
    <>
      <section className="hero py-5">
        <div className="container py-3">
          <h1>Contact Us</h1>
          <p className="lead-soft lead mb-0">Questions, feedback or a listing issue — we're here to help.</p>
        </div>
      </section>

      <div className="container py-5">
        <div className="row justify-content-center">
          <div className="col-lg-10">
            <div className="row g-4">
              <div className="col-md-5">
                <div className="card border-0 shadow-sm h-100">
                  <div className="card-body">
                    <h2 className="h5 fw-bold">Reach us directly</h2>
                    <ul className="list-unstyled my-4 d-grid gap-3">
                      {channels.map((c) => (
                        <li className="d-flex align-items-start gap-3" key={c.label}>
                          <span className="dashboard-list-icon">{c.icon}</span>
                          <div>
                            <div className="stat-label">{c.label}</div>
                            {c.href
                              ? <a className="dashboard-text-link text-decoration-none" href={c.href} target={c.href?.startsWith('http') ? '_blank' : undefined} rel="noreferrer">{c.value}</a>
                              : <div className="fw-semibold">{c.value}</div>}
                          </div>
                        </li>
                      ))}
                    </ul>
                    <p className="small text-muted mb-0">
                      Prefer browsing first? See <Link to="/about">About us</Link> for what the platform does.
                    </p>
                  </div>
                </div>
              </div>

              <div className="col-md-7">
                <div className="card border-0 shadow-sm h-100">
                  <div className="card-body">
                    <h2 className="h5 fw-bold">Send us a message</h2>
                    <form onSubmit={onSubmit} className="mt-3 d-grid gap-3">
                      <div className="row g-3">
                        <div className="col-md-6">
                          <label className="form-label small fw-semibold">Your name</label>
                          <input className="form-control" required value={form.name} onChange={(e) => setForm({ ...form, name: e.target.value })} />
                        </div>
                        <div className="col-md-6">
                          <label className="form-label small fw-semibold">Email</label>
                          <input type="email" className="form-control" required value={form.email} onChange={(e) => setForm({ ...form, email: e.target.value })} />
                        </div>
                      </div>
                      <div>
                        <label className="form-label small fw-semibold">Subject</label>
                        <input className="form-control" required value={form.subject} onChange={(e) => setForm({ ...form, subject: e.target.value })} />
                      </div>
                      <div>
                        <label className="form-label small fw-semibold">Message</label>
                        <textarea className="form-control" rows={5} required value={form.message} onChange={(e) => setForm({ ...form, message: e.target.value })} />
                      </div>
                      <button className="btn btn-brand" disabled={sending}>
                        {sending ? 'Opening…' : 'Send message'}
                      </button>
                      {sent && (
                        <div className="alert alert-success py-2 mb-0 small">
                          Your email client should have opened with the message ready to send. Thank you!
                        </div>
                      )}
                    </form>
                  </div>
                </div>
              </div>
            </div>

            <h2 className="h4 mt-5 mb-3">Frequently asked questions</h2>
            <div className="accordion" id="faq">
              {faqs.map((f, i) => (
                <div className="accordion-item" key={f.q}>
                  <h3 className="accordion-header">
                    <button
                      className={`accordion-button ${openFaq === i ? '' : 'collapsed'}`}
                      type="button"
                      aria-expanded={openFaq === i}
                      aria-controls={`faq-${i}`}
                      onClick={() => setOpenFaq((current) => current === i ? null : i)}
                    >
                      {f.q}
                    </button>
                  </h3>
                  <div id={`faq-${i}`} className={`accordion-collapse collapse ${openFaq === i ? 'show' : ''}`}>
                    <div className="accordion-body small text-muted">{f.a}</div>
                  </div>
                </div>
              ))}
            </div>
          </div>
        </div>
      </div>
    </>
  );
}
