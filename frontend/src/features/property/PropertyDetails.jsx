import { useEffect, useState } from 'react';
import { Link, useParams } from 'react-router-dom';
import api from '../../api/client';
import PropertyCard from '../../components/property/PropertyCard';
import VisitModal from './VisitModal';
import { useToast } from '../../components/common/Toast';
import { waitForEmailDelivery } from '../../api/emailDelivery';
import { useAuth } from '../auth/AuthContext';
import { fmtPrice, fmtArea, fmtDate } from '../../utils/formatters';

const SPEC_LABELS = {
  bhk: 'BHK', bathrooms: 'Bathrooms', balconies: 'Balconies', furnishing: 'Furnishing',
  facing: 'Facing', age_band: 'Age', floor_no: 'Floor', total_floors: 'Total floors',
  ownership_type: 'Ownership', covered_parking: 'Covered parking', open_parking: 'Open parking',
};

export default function PropertyDetails() {
  const { citySlug, slugAndId } = useParams();
  const { user } = useAuth();
  const toast = useToast();
  const [property, setProperty] = useState(null);
  const [similar, setSimilar] = useState([]);
  const [saved, setSaved] = useState(false);
  const [activeImg, setActiveImg] = useState(0);
  const [enquiry, setEnquiry] = useState({ name: user?.name || '', mobile: user?.mobile || '', message: '' });
  const [enquirySent, setEnquirySent] = useState(false);
  const [report, setReport] = useState({ reason: '', details: '' });
  const [showReport, setShowReport] = useState(false);
  const [showVisit, setShowVisit] = useState(false);
  const [error, setError] = useState(null);

  useEffect(() => {
    api.get(`/properties/${citySlug}/${slugAndId}`)
      .then((res) => {
        setProperty(res.data.property);
        api.post(`/properties/${res.data.property.id}/view`).catch(() => { });
        api.get(`/properties/${res.data.property.id}/similar`)
          .then((r) => setSimilar(r.data.properties))
          .catch(() => { });
      })
      .catch((e) => setError(e.message));
  }, [citySlug, slugAndId]);

  useEffect(() => {
    if (user && property) {
      api.get('/saved-properties?per_page=50')
        .then((r) => setSaved(r.data.some((p) => p.id === property.id)))
        .catch(() => { });
    }
  }, [user, property]);

  if (error) return <div className="container py-5 text-center text-muted">{error} — <Link to="/">go home</Link></div>;
  if (!property) return <div className="container py-5 text-center">Loading…</div>;

  const images = property.media?.filter((m) => m.type === 'image') || [];
  const video = property.media?.find((m) => m.type === 'video');
  const specs = Object.entries(SPEC_LABELS).filter(([k]) => property[k]);

  const toggleSave = async () => {
    if (!user) { toast('Please login to save properties.', 'info'); return; }
    if (saved) { await api.delete(`/properties/${property.id}/save`); setSaved(false); toast('Removed from saved properties.', 'info'); }
    else { await api.post(`/properties/${property.id}/save`); setSaved(true); toast('Property saved to your shortlist!', 'success'); }
  };

  const submitEnquiry = async (e) => {
    e.preventDefault();
    try {
      const response = await api.post(`/properties/${property.id}/enquiries`, enquiry);
      setEnquirySent(true);
      waitForEmailDelivery(response.data.email_delivery_id)
        .then((status) => {
          if (status === 'sent') toast('Email notification sent to the advertiser.', 'success');
        })
        .catch((err) => toast(err.message, 'error'));
    } catch (err) {
      toast(err.message, 'error');
    }
  };

  const submitVisit = () => {
    if (!user) { toast('Please login to request a site visit.', 'info'); return; }
    setShowVisit(true);
  };

  const submitReport = async (e) => {
    e.preventDefault();
    try {
      await api.post(`/properties/${property.id}/reports`, report);
      toast('Thank you. Our team will review this listing.', 'success');
      setShowReport(false);
      setReport({ reason: '', details: '' });
    } catch (err) {
      toast(err.errors ? Object.values(err.errors).flat().join(' ') : err.message, 'error');
    }
  };

  return (
    <div className="container py-4">
      <nav aria-label="breadcrumb">
        <ol className="breadcrumb small">
          <li className="breadcrumb-item"><Link to="/">Home</Link></li>
          <li className="breadcrumb-item"><Link to={`/${property.listing_type || 'buy'}`}>{property.listing_type || 'Buy'}</Link></li>
          <li className="breadcrumb-item active text-truncate" style={{ maxWidth: 320 }}>{property.title}</li>
        </ol>
      </nav>

      <div className="row g-4">
        <div className="col-lg-8">
          {images.length > 0 && (
            <img className="gallery-main mb-2" src={images[activeImg]?.url} alt={images[activeImg]?.alt_text || property.title} />
          )}
          <div className="d-flex gap-2 mb-3 flex-wrap">
            {images.map((m, i) => (
              <img key={m.id} className={`gallery-thumb ${i === activeImg ? 'active' : ''}`} src={m.url} onClick={() => setActiveImg(i)} alt="" />
            ))}
            {video && <span className="badge badge-soft align-self-center">🎬 Video available</span>}
          </div>

          {property.status !== 'approved' && (
            <div className="alert alert-warning">This listing is no longer available.</div>
          )}

          <div className="card mb-4">
            <div className="card-body">
              <div className="d-flex justify-content-between">
                <div>
                  <h4 className="mb-1">{property.title}</h4>
                  <p className="text-muted mb-2">📍 {property.locality?.name}, {property.city?.name} {property.pincode ? `- ${property.pincode}` : ''}</p>
                  <span className="badge badge-soft me-1">{property.category?.name}</span>
                  {property.is_verified && <span className="badge bg-success me-1">Verified</span>}
                  <span className="text-muted small ms-2">Property ID: {property.public_ref} · Listed {fmtDate(property.created_at)}</span>
                </div>
                <button className="btn btn-link fs-4" onClick={toggleSave} aria-label="Save">{saved ? '❤️' : '🤍'}</button>
              </div>
              <hr />
              <div className="row g-3">
                <div className="col-md-6"><SpecBlock title="Price" value={fmtPrice(property.price, property.transaction_type)} sub={property.price_negotiable ? 'Negotiable' : ''} /></div>
                <div className="col-md-6"><SpecBlock title="Built-up area" value={fmtArea(property) || '—'} /></div>
              </div>
            </div>
          </div>

          <div className="card mb-4">
            <div className="card-header bg-white fw-semibold">Property details</div>
            <div className="card-body">
              <div className="row g-3">
                {specs.map(([k, label]) => (
                  <div className="col-6 col-md-3" key={k}>
                    <div className="small text-muted">{label}</div>
                    <div className="fw-semibold text-capitalize">{String(property[k]).replace(/_/g, ' ')}</div>
                  </div>
                ))}
              </div>
              {property.description && (
                <>
                  <hr />
                  <h6 className="fw-semibold">About this property</h6>
                  <p className="mb-0" style={{ whiteSpace: 'pre-line' }}>{property.description}</p>
                </>
              )}
            </div>
          </div>

          {property.amenities?.length > 0 && (
            <div className="card mb-4">
              <div className="card-header bg-white fw-semibold">Amenities</div>
              <div className="card-body d-flex flex-wrap gap-3">
                {property.amenities.map((a) => <span key={a.id}>✔ {a.name}</span>)}
              </div>
            </div>
          )}
        </div>

        {/* Right column: advertiser + enquiry */}
        <div className="col-lg-4">
          <div className="card mb-4 sticky-top" style={{ top: 90 }}>
            <div className="card-body">
              <div className="d-flex justify-content-between align-items-start">
                <div>
                  <div className="prop-price">{fmtPrice(property.price, property.transaction_type)}</div>
                  <div className="text-muted small">💬 {property.best_time_to_call || 'Any time'}</div>
                </div>
              </div>
              <hr />
              {property.advertiser && (
                <div className="mb-3">
                  <div className="fw-semibold">{property.advertiser.display_name || 'Advertiser'}</div>
                  <div className="text-muted small text-capitalize">
                    {property.advertiser.poster_role}
                    {property.advertiser.organization_name ? ` · ${property.advertiser.organization_name}` : ''}
                    {property.advertiser.rera_id ? ` · RERA ${property.advertiser.rera_id}` : ''}
                  </div>
                </div>
              )}
              <div className="d-grid gap-2">
                <a className="btn btn-brand" href={`tel:${property.advertiser?.mobile || ''}`} disabled={!property.advertiser?.mobile}>
                  📞 {property.advertiser?.mobile || 'Contact via enquiry'}
                </a>
                <button className="btn btn-outline-primary" onClick={submitVisit}>📅 Request site visit</button>
              </div>
              <hr />
              {enquirySent ? (
                <div className="alert alert-success mb-0 small">Enquiry sent! The advertiser will contact you soon.</div>
              ) : (
                <form onSubmit={submitEnquiry}>
                  <h6 className="fw-semibold">Send enquiry</h6>
                  <input className="form-control form-control-sm mb-2" placeholder="Your name" required value={enquiry.name} onChange={(e) => setEnquiry({ ...enquiry, name: e.target.value })} />
                  <input className="form-control form-control-sm mb-2" placeholder="Mobile" required pattern="[6-9][0-9]{9}" value={enquiry.mobile} onChange={(e) => setEnquiry({ ...enquiry, mobile: e.target.value })} />
                  <textarea className="form-control form-control-sm mb-2" rows={3} placeholder="Message (optional)" value={enquiry.message} onChange={(e) => setEnquiry({ ...enquiry, message: e.target.value })} />
                  <button className="btn btn-outline-primary w-100 btn-sm" type="submit">Send</button>
                </form>
              )}
              <hr />
              {showReport ? (
                <form onSubmit={submitReport}>
                  <h6 className="fw-semibold">Report this listing</h6>
                  <select className="form-select form-select-sm mb-2" required value={report.reason} onChange={(e) => setReport({ ...report, reason: e.target.value })}>
                    <option value="">Select reason…</option>
                    <option value="inaccurate_information">Inaccurate information</option>
                    <option value="sold_or_rented">Already sold/rented</option>
                    <option value="duplicate">Duplicate listing</option>
                    <option value="prohibited_content">Prohibited content</option>
                    <option value="fake_listing">Fake listing</option>
                    <option value="other">Other</option>
                  </select>
                  <textarea className="form-control form-control-sm mb-2" rows={2} placeholder="Details (optional)" value={report.details} onChange={(e) => setReport({ ...report, details: e.target.value })} />
                  <div className="d-flex gap-2">
                    <button className="btn btn-outline-danger btn-sm w-100" type="submit">Submit report</button>
                    <button type="button" className="btn btn-link btn-sm text-secondary" onClick={() => setShowReport(false)}>Cancel</button>
                  </div>
                </form>
              ) : (
                <button className="btn btn-link btn-sm text-secondary w-100" onClick={() => setShowReport(true)}>⚑ Report this listing</button>
              )}
            </div>
          </div>
        </div>
      </div>

      {similar.length > 0 && (
        <section className="mt-4">
          <h5 className="section-title mb-3">Similar properties</h5>
          <div className="row g-4">
            {similar.map((p) => <div className="col-sm-6 col-lg-3" key={p.id}><PropertyCard property={p} showSave={false} /></div>)}
          </div>
        </section>
      )}

      <VisitModal open={showVisit} onClose={() => setShowVisit(false)} property={property} />
    </div>
  );
}

function SpecBlock({ title, value, sub }) {
  return (
    <div>
      <div className="small text-muted">{title}</div>
      <div className="fs-5 fw-bold">{value}</div>
      {sub && <span className="badge badge-soft small">{sub}</span>}
    </div>
  );
}
