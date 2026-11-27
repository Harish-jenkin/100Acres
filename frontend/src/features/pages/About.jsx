import { Link } from 'react-router-dom';
import BrandLogo from '../../components/common/BrandLogo';

const stats = [
  { icon: '🏙️', label: 'States & UTs covered', value: '36' },
  { icon: '📍', label: 'Districts mapped', value: '730+' },
  { icon: '🏘️', label: 'Localities with PIN codes', value: '9,480+' },
  { icon: '🏷️', label: 'Property categories', value: '13' },
];

const values = [
  {
    icon: '🛡️',
    title: 'Verified & moderated',
    text: 'Every listing is reviewed by our team before it goes live. Duplicate listings, suspicious content and low-quality posts never reach you.',
  },
  {
    icon: '🗺️',
    title: 'Truly all-India',
    text: 'From metro cities to tier-3 towns — a real state → district → locality data model means you can search where you actually want to live.',
  },
  {
    icon: '🤝',
    title: 'Fair for advertisers',
    text: 'Owners, agents and builders get a simple guided wizard, dashboards and direct buyer enquiries — no jargon, no hidden fees to get started.',
  },
  {
    icon: '💬',
    title: 'Direct conversations',
    text: 'Enquiries, site-visit scheduling and notifications connect buyers and advertisers directly — we stay out of the middle of your deal.',
  },
];

const audience = [
  { title: 'Buyers & Tenants', text: 'Search across intent tabs (Buy, Rent, PG, Commercial), filter precisely, shortlist favourites and reach advertisers in one click.', link: '/buy', linkText: 'Start searching' },
  { title: 'Owners', text: 'Post your property free with a guided 5-section wizard. Manage enquiries and site visits from your dashboard.', link: '/register', linkText: 'List your property' },
  { title: 'Agents & Builders', text: 'Manage a portfolio of listings, analyse views/enquiries/visits per property and build your brand with a verified profile.', link: '/register', linkText: 'Join as an agent' },
];

export default function About() {
  return (
    <>
      <section className="hero py-5">
        <div className="container py-3">
          <h1>About 100Acres</h1>
          <p className="lead-soft lead mb-0">
            India's property marketplace — connecting people who want to buy, rent or find a PG with
            the owners, agents and builders who have the keys.
          </p>
        </div>
      </section>

      <div className="container py-5">
        <div className="row justify-content-center">
          <div className="col-lg-10">
            <p className="fs-5">
              100Acres was built on a simple observation: finding a home in India is needlessly hard.
              Listings go stale, contact details are wrong, and searching outside the metros is
              nearly impossible. We set out to fix that with a platform that treats <strong>data
                quality</strong> and <strong>honest coverage</strong> as first-class features — every
              property is human-moderated, every location is real (state → district → locality),
              and every advertiser stands behind what they post.
            </p>

            {/* Stats */}
            <div className="row g-3 my-4">
              {stats.map((s) => (
                <div className="col-6 col-md-3" key={s.label}>
                  <div className="stat-card h-100">
                    <div className="stat-icon">{s.icon}</div>
                    <div className="stat-value">{s.value}</div>
                    <div className="stat-label">{s.label}</div>
                  </div>
                </div>
              ))}
            </div>

            <h2 className="h4 mt-4">What we stand for</h2>
            <div className="row g-3 my-3">
              {values.map((v) => (
                <div className="col-md-6" key={v.title}>
                  <div className="tile h-100">
                    <div className="tile-icon">{v.icon}</div>
                    <h3 className="h6 fw-bold">{v.title}</h3>
                    <p className="text-muted small mb-0">{v.text}</p>
                  </div>
                </div>
              ))}
            </div>

            <h2 className="h4 mt-4">Built for everyone in the journey</h2>
            <div className="row g-3 my-3">
              {audience.map((a) => (
                <div className="col-md-4" key={a.title}>
                  <div className="card h-100 border-0 shadow-sm">
                    <div className="card-body d-flex flex-column">
                      <h3 className="h6 fw-bold text-brand">{a.title}</h3>
                      <p className="text-muted small flex-grow-1">{a.text}</p>
                      <Link to={a.link} className="btn btn-sm btn-outline-primary align-self-start">{a.linkText}</Link>
                    </div>
                  </div>
                </div>
              ))}
            </div>

            <div className="text-center my-5 py-4 bg-brand rounded-3 text-white px-4">
              <h2 className="h4">Have a property to sell or rent?</h2>
              <p className="mb-3 opacity-75">Post it in minutes — moderation keeps the marketplace trustworthy for everyone.</p>
              <Link to="/post-property" className="btn btn-light fw-semibold">Post your property</Link>
            </div>

            <p className="text-center small text-muted">
              Questions? <Link to="/contact">Contact us</Link> · Read our <Link to="/terms">Terms</Link> and <Link to="/privacy">Privacy Policy</Link>
            </p>
          </div>
        </div>
      </div>
    </>
  );
}
