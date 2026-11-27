import { useEffect, useRef, useState } from 'react';
import { Link, useNavigate, useParams } from 'react-router-dom';
import api from '../../api/client';
import { waitForEmailDelivery } from '../../api/emailDelivery';

/**
 * 5-section posting flow (all 10 API steps still respected server-side):
 *  1 Basics        → API step 1 (transaction) + step 2 (category)
 *  2 Location      → API step 3 (state/district/locality/project/pin)
 *  3 Details       → API step 4 (specs) + step 5 (pricing)
 *  4 Photos        → API step 6 (media) + step 7 (amenities)
 *  5 Description   → API step 8 (description) + step 9 (contact) → submit
 * Step 10 (preview) is replaced by the live summary card in the sidebar.
 */

const SECTIONS = [
  { key: 'basics', label: 'Basics', icon: '🏠' },
  { key: 'location', label: 'Location', icon: '📍' },
  { key: 'details', label: 'Details & Price', icon: '🛏' },
  { key: 'photos', label: 'Photos & Amenities', icon: '📷' },
  { key: 'description', label: 'Description & Contact', icon: '📝' },
];

const TRANSACTION_OPTIONS = [
  { v: 'sell', t: 'Sale', d: 'Sell your property', icon: '🏷' },
  { v: 'rent', t: 'Rent', d: 'Rent out your property', icon: '🔑' },
  { v: 'pg', t: 'PG', d: 'List PG / Co-living', icon: '🛏' },
];

const GROUP_META = {
  residential: { label: 'Residential', icon: '🏠' },
  commercial: { label: 'Commercial', icon: '🏢' },
  rental: { label: 'PG / Rental', icon: '🛏' },
};

export default function PostProperty() {
  const navigate = useNavigate();
  const { id: routePropertyId } = useParams();
  const isEditing = Boolean(routePropertyId);
  const [section, setSection] = useState(0);
  const [propertyId, setPropertyId] = useState(null);
  const [originalStatus, setOriginalStatus] = useState(null);
  const [form, setForm] = useState({});
  const [groups, setGroups] = useState([]);
  const [categories, setCategories] = useState([]);
  const [states, setStates] = useState([]);
  const [districts, setDistricts] = useState([]);
  const [localities, setLocalities] = useState([]);
  const [amenities, setAmenities] = useState([]);
  const [mediaList, setMediaList] = useState([]);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState(null);
  const [message, setMessage] = useState(null);
  const [eligibility, setEligibility] = useState(null);
  const [resendingVerification, setResendingVerification] = useState(false);
  const [verificationNotice, setVerificationNotice] = useState(null);
  const [verificationError, setVerificationError] = useState(null);
  const topRef = useRef(null);

  useEffect(() => {
    api.get('/groups').then((r) => setGroups(r.data));
    api.get('/categories').then((r) => setCategories(r.data));
    api.get('/states').then((r) => setStates(r.data));
    api.get('/amenities').then((r) => setAmenities(r.data));
    // Posting gate: email must be verified
    api.get('/auth/posting-eligibility').then((r) => {
      setEligibility(r.data);
    }).catch(() => {});
  }, []);

  useEffect(() => {
    if (!routePropertyId) return;

    api.get(`/properties/${routePropertyId}`).then((r) => {
      const property = r.data.property;
      setPropertyId(property.id);
      setOriginalStatus(property.status);
      setForm({
        ...property,
        property_category_id: Number(property.category?.id || property.property_category_id),
        state_id: property.district?.state_id || '',
        district_id: property.district?.id || property.district_id || '',
        locality_id: property.locality?.id || property.locality_id || '',
        amenity_ids: (property.amenities || []).map((amenity) => Number(amenity.id)),
      });
      setMediaList(property.media || []);
    }).catch((err) => {
      setError(err.message);
    });
  }, [routePropertyId]);

  useEffect(() => {
    if (form.state_id) api.get(`/districts?state_id=${form.state_id}`).then((r) => setDistricts(r.data));
    else setDistricts([]);
  }, [form.state_id]);

  useEffect(() => {
    if (form.district_id) api.get(`/localities?district_id=${form.district_id}`).then((r) => setLocalities(r.data));
    else setLocalities([]);
  }, [form.district_id]);

  useEffect(() => { topRef.current?.scrollIntoView({ behavior: 'smooth' }); }, [section]);

  // ---- API plumbing ----

  const ensureDraft = async () => {
    if (propertyId) return propertyId;
    const res = await api.post('/properties', form.transaction_type ? { transaction_type: form.transaction_type } : {});
    setPropertyId(res.data.property.id);
    return res.data.property.id;
  };

  const saveStep = async (apiStep, payload) => {
    setBusy(true);
    setError(null);
    try {
      const id = await ensureDraft();
      const res = await api.put(`/properties/${id}/steps/${apiStep}`, payload);
      setForm((f) => ({ ...f, ...res.data.property }));
      return res.data.property;
    } catch (err) {
      setError(err.errors ? Object.values(err.errors).flat().join(' ') : err.message);
      throw err;
    } finally {
      setBusy(false);
    }
  };

  const upload = async (files) => {
    const id = await ensureDraft();
    setBusy(true);
    try {
      for (const file of files.slice(0, 15)) {
        const fd = new FormData();
        fd.append('file', file);
        fd.append('type', file.type.startsWith('video') ? 'video' : 'image');
        fd.append('property_id', id);
        const res = await api.post('/media', fd, { headers: { 'Content-Type': 'multipart/form-data' } });
        setMediaList((m) => [...m, res.data.media]);
      }
    } catch (err) {
      setError(err.message);
    } finally {
      setBusy(false);
    }
  };

  const removeMedia = async (m) => {
    try {
      await api.delete(`/media/${m.id}`);
      setMediaList((list) => list.filter((x) => x.id !== m.id));
    } catch (err) {
      setError(err.message);
    }
  };

  // ---- Section validation & saves ----

  const canContinue = () => {
    switch (section) {
      case 0: return form.transaction_type && form.property_category_id;
      case 1: return form.state_id && form.district_id && form.locality_id;
      case 2: return form.price;
      case 3: return mediaList.some((m) => m.type === 'image');
      case 4: return (form.description || '').length >= 30 && form.contact_name && form.contact_mobile;
      default: return false;
    }
  };

  const next = async () => {
    setError(null);
    try {
      if (section === 0) {
        await saveStep(1, { transaction_type: form.transaction_type });
        await saveStep(2, { property_category_id: Number(form.property_category_id) });
      } else if (section === 1) {
        await saveStep(3, {
          state_id: Number(form.state_id),
          district_id: Number(form.district_id),
          locality_id: Number(form.locality_id),
          project_name: form.project_name,
          pincode: form.pincode,
        });
      } else if (section === 2) {
        await saveStep(4, form);
        await saveStep(5, {
          price: form.price,
          price_negotiable: form.price_negotiable,
          security_deposit: form.security_deposit,
        });
      } else if (section === 3) {
        await saveStep(7, { amenity_ids: form.amenity_ids || [] });
      } else if (section === 4) {
        if (eligibility && !eligibility.can_post) {
          setError('Please verify your email first (link at the top of this page).');
          return;
        }
        await saveStep(8, { description: form.description });
        await saveStep(9, form);
      }
    } catch {
      return; // error shown by saveStep
    }

    if (section < 4) {
      setSection(section + 1);
      setMessage(null);
    } else {
      // Submit for approval
      setBusy(true);
      try {
        if (!isEditing || !['approved', 'pending', 'sold', 'rented', 'inactive'].includes(originalStatus)) {
          await api.post(`/properties/${propertyId}/submit`);
        }
        navigate('/dashboard/properties', { state: { posted: true } });
      } catch (err) {
        setError(err.message);
        setBusy(false);
      }
    }
  };

  const back = () => setSection((s) => Math.max(s - 1, 0));

  const visibleCategories = categories.filter((c) => {
    if (form.transaction_type === 'pg') return c.group?.slug === 'rental';
    if (form.transaction_type === 'sell') return ['residential', 'commercial'].includes(c.group?.slug);
    if (form.transaction_type === 'rent') return ['residential', 'commercial', 'rental'].includes(c.group?.slug) && c.slug !== 'pg-coliving';
    return true;
  });

  const priceLabel = form.transaction_type === 'rent' || form.transaction_type === 'pg' ? 'Monthly rent (₹)' : 'Expected price (₹)';

  if (isEditing && !propertyId && !error) {
    return <div className="container py-5 text-center">Loading property…</div>;
  }

  if (isEditing && !propertyId) {
    return (
      <div className="container py-5">
        <div className="alert alert-danger">{error || 'Unable to load this property.'}</div>
        <Link to="/dashboard/properties" className="btn btn-outline-secondary">Back to My Properties</Link>
      </div>
    );
  }

  return (
    <div className="container py-4">
      <div ref={topRef} />

      {eligibility && !eligibility.can_post && (
        <div className="alert alert-warning d-flex flex-wrap justify-content-between align-items-center">
          <span>✉️ {eligibility.message || 'Verify your email before posting.'}</span>
          <div className="d-flex gap-2">
            <button className="btn btn-sm btn-outline-primary" disabled={resendingVerification} onClick={async () => {
              setResendingVerification(true);
              setVerificationNotice(null);
              setVerificationError(null);
              try {
                const response = await api.post('/auth/resend-verification');
                const { email, email_delivery_id: deliveryId } = response.data;
                const deliveryStatus = await waitForEmailDelivery(deliveryId);
                if (deliveryStatus === 'sent') {
                  setVerificationNotice({ status: 'sent', text: `Verification email sent to ${email}.` });
                }
              } catch (err) {
                setVerificationNotice(null);
                setVerificationError(err.message);
              } finally {
                setResendingVerification(false);
              }
            }}>{resendingVerification ? 'Sending…' : 'Resend link'}</button>
            <Link to="/profile" className="btn btn-sm btn-link">Profile</Link>
          </div>
          {verificationNotice && (
            <div className={`alert alert-${verificationNotice.status === 'sent' ? 'success' : 'info'} py-2 mt-2 mb-0 w-100`} role="status">
              {verificationNotice.text}
            </div>
          )}
          {verificationError && <div className="alert alert-danger py-2 mt-2 mb-0 w-100" role="alert">{verificationError}</div>}
        </div>
      )}

      {/* Page heading */}
      <div className="d-flex flex-wrap justify-content-between align-items-end mb-3 gap-2">
        <div>
          <h3 className="section-title mb-1">{isEditing ? 'Edit your property' : 'Post your property'}</h3>
          <p className="text-muted mb-0 small">{isEditing ? 'Update your listing details below.' : 'Free listing · reviewed within 24 hours · editable anytime'}</p>
        </div>
        <span className="badge bg-success-subtle text-success align-self-center">🔒 Draft auto-saved to server</span>
      </div>

      {/* Progress bar */}
      <div className="wizard-progress card mb-4">
        <div className="card-body py-3">
          <div className="d-flex justify-content-between align-items-center position-relative">
            <div className="progress position-absolute start-0 end-0" style={{ top: 17, height: 3, zIndex: 0 }}>
              <div className="progress-bar bg-brand" style={{ width: `${(section / (SECTIONS.length - 1)) * 100}%` }} />
            </div>
            {SECTIONS.map((s, i) => (
              <div key={s.key} className="text-center position-relative" style={{ zIndex: 1, flex: 1 }}>
                <div className={`wizard-step mx-auto ${i === section ? 'active' : i < section ? 'done' : 'bg-white border text-muted'}`}>
                  {i < section ? '✓' : s.icon}
                </div>
                <div className={`small mt-1 fw-semibold ${i === section ? 'text-brand' : i < section ? 'text-success' : 'text-muted'}`}
                  style={{ fontSize: '.72rem' }}>{s.label}</div>
              </div>
            ))}
          </div>
        </div>
      </div>

      <div className="row g-4">
        {/* Main form column */}
        <div className="col-lg-8">
          {error && <div className="alert alert-danger py-2">{error}</div>}
          {message && <div className="alert alert-success py-2">{message}</div>}

          <div className="card shadow-sm">
            <div className="card-body p-4">
              {section === 0 && (
                <BasicsSection form={form} setForm={setForm} groups={groups} categories={visibleCategories} />
              )}
              {section === 1 && (
                <LocationSection form={form} setForm={setForm} states={states} districts={districts} localities={localities} />
              )}
              {section === 2 && (
                <DetailsSection form={form} setForm={setForm} categories={categories} priceLabel={priceLabel} />
              )}
              {section === 3 && (
                <PhotosSection mediaList={mediaList} upload={upload} removeMedia={removeMedia} amenities={amenities} form={form} setForm={setForm} busy={busy} />
              )}
              {section === 4 && (
                <DescriptionSection form={form} setForm={setForm} />
              )}

              <hr className="mt-4" />
              <div className="d-flex justify-content-between align-items-center">
                <button className="btn btn-outline-secondary" onClick={back} disabled={section === 0 || busy}>← Back</button>
                <div className="d-flex align-items-center gap-2">
                  {busy && <span className="text-muted small"><span className="spinner-border spinner-border-sm me-1" />Saving…</span>}
                  <button className="btn btn-brand px-4" disabled={!canContinue() || busy} onClick={next}>
                    {section === 4 ? (isEditing && ['approved', 'pending', 'sold', 'rented', 'inactive'].includes(originalStatus) ? '✓ Save changes' : '✓ Submit for Approval') : 'Continue →'}
                  </button>
                </div>
              </div>
              {!canContinue() && (
                <p className="text-muted small mb-0 mt-2 text-center">Complete the highlighted fields to continue</p>
              )}
            </div>
          </div>
        </div>

        {/* Live summary sidebar */}
        <div className="col-lg-4">
          <SummaryCard form={form} mediaList={mediaList} />
        </div>
      </div>
    </div>
  );
}

/* ================= Sections ================= */

function BasicsSection({ form, setForm, groups, categories }) {
  return (
    <div>
      <h5 className="fw-bold mb-1">Let's start with the basics</h5>
      <p className="text-muted small mb-3">What do you want to do, and what kind of property is it?</p>

      <label className="form-label small fw-semibold">I want to…</label>
      <div className="row g-2 mb-4">
        {TRANSACTION_OPTIONS.map((o) => (
          <div className="col-md-4" key={o.v}>
            <label className={`choice-tile h-100 ${form.transaction_type === o.v ? 'selected' : ''}`}>
              <input type="radio" name="transaction_type" checked={form.transaction_type === o.v}
                onChange={() => setForm((f) => ({ ...f, transaction_type: o.v, property_category_id: '' }))} />
              <div className="fs-3">{o.icon}</div>
              <div className="fw-semibold">{o.t}</div>
              <div className="text-muted" style={{ fontSize: '.75rem' }}>{o.d}</div>
            </label>
          </div>
        ))}
      </div>

      {form.transaction_type && (
        <>
          <label className="form-label small fw-semibold">Property type</label>
          {groups.map((g) => {
            const cats = categories.filter((c) => c.group?.id === g.id);
            if (!cats.length) return null;
            return (
              <div key={g.id} className="mb-3">
                <div className="small text-muted mb-1">{GROUP_META[g.slug]?.icon} {GROUP_META[g.slug]?.label || g.name}</div>
                <div className="row g-2">
                  {cats.map((c) => (
                    <div className="col-6 col-md-4" key={c.id}>
                      <label className={`choice-tile-sm ${form.property_category_id === c.id ? 'selected' : ''}`}>
                        <input type="radio" name="property_category" checked={form.property_category_id === c.id}
                          onChange={() => setForm((f) => ({ ...f, property_category_id: c.id }))} />
                        <span className="small fw-semibold">{c.name}</span>
                      </label>
                    </div>
                  ))}
                </div>
              </div>
            );
          })}
        </>
      )}
    </div>
  );
}

function LocationSection({ form, setForm, states, districts, localities }) {
  return (
    <div>
      <h5 className="fw-bold mb-1">Where is your property?</h5>
      <p className="text-muted small mb-3">We use this to show your listing to nearby buyers.</p>
      <div className="row g-3">
        <div className="col-md-4">
          <label className="form-label small fw-semibold">State</label>
          <select className="form-select" value={form.state_id || ''}
            onChange={(e) => setForm((f) => ({ ...f, state_id: e.target.value, district_id: '', locality_id: '' }))}>
            <option value="">Select state</option>
            {states.map((s) => <option key={s.id} value={s.id}>{s.name}</option>)}
          </select>
        </div>
        <div className="col-md-4">
          <label className="form-label small fw-semibold">District</label>
          <select className="form-select" value={form.district_id || ''} disabled={!form.state_id}
            onChange={(e) => setForm((f) => ({ ...f, district_id: e.target.value, locality_id: '' }))}>
            <option value="">{form.state_id ? 'Select district' : 'Select state first'}</option>
            {districts.map((d) => <option key={d.id} value={d.id}>{d.name}</option>)}
          </select>
        </div>
        <div className="col-md-4">
          <label className="form-label small fw-semibold">Locality</label>
          <select className="form-select" value={form.locality_id || ''} disabled={!form.district_id}
            onChange={(e) => setForm((f) => ({ ...f, locality_id: e.target.value }))}>
            <option value="">{form.district_id ? 'Select locality' : 'Select district first'}</option>
            {localities.map((l) => <option key={l.id} value={l.id}>{l.name}</option>)}
          </select>
        </div>
        <div className="col-md-6">
          <label className="form-label small fw-semibold">Project / Society <span className="text-muted fw-normal">(optional)</span></label>
          <input className="form-control" placeholder="e.g. Green Meadows Apartments" value={form.project_name || ''}
            onChange={(e) => setForm((f) => ({ ...f, project_name: e.target.value }))} />
        </div>
        <div className="col-md-6">
          <label className="form-label small fw-semibold">PIN code <span className="text-muted fw-normal">(optional)</span></label>
          <input className="form-control" placeholder="6-digit PIN" inputMode="numeric" value={form.pincode || ''}
            onChange={(e) => setForm((f) => ({ ...f, pincode: e.target.value.replace(/\D/g, '').slice(0, 6) }))} />
        </div>
      </div>
      {form.locality_id && (
        <div className="alert alert-light border mt-3 mb-0 small">
          📍 <span className="fw-semibold">{form.project_name ? `${form.project_name}, ` : ''}
            {localities.find((l) => l.id == form.locality_id)?.name}, {districts.find((d) => d.id == form.district_id)?.name}</span>
        </div>
      )}
    </div>
  );
}

function DetailsSection({ form, setForm, categories, priceLabel }) {
  const cat = categories.find((c) => c.id === Number(form.property_category_id));
  const cfg = cat?.spec_field_config || {};
  const set = (k, v) => setForm((f) => ({ ...f, [k]: v }));
  const isRent = form.transaction_type === 'rent' || form.transaction_type === 'pg';

  return (
    <div>
      <h5 className="fw-bold mb-1">Tell us about the property</h5>
      <p className="text-muted small mb-3">Only fields relevant to a {cat?.name || 'property'} are shown.</p>

      <label className="form-label small fw-semibold">{priceLabel} <span className="text-danger">*</span></label>
      <div className="input-group mb-1">
        <span className="input-group-text">₹</span>
        <input type="number" className="form-control" min="1000" placeholder={isRent ? 'e.g. 15000' : 'e.g. 5500000'}
          value={form.price || ''} onChange={(e) => set('price', e.target.value)} />
      </div>
      <div className="d-flex gap-3 mb-4 small">
        <div className="form-check">
          <input type="checkbox" className="form-check-input" id="neg" checked={!!form.price_negotiable}
            onChange={(e) => set('price_negotiable', e.target.checked)} />
          <label className="form-check-label" htmlFor="neg">Negotiable</label>
        </div>
        {isRent && (
          <div className="input-group input-group-sm" style={{ width: 220 }}>
            <span className="input-group-text">Deposit ₹</span>
            <input type="number" className="form-control" value={form.security_deposit || ''}
              onChange={(e) => set('security_deposit', e.target.value)} />
          </div>
        )}
      </div>

      <hr />
      <label className="form-label small fw-semibold">Specifications</label>
      <div className="row g-3">
        {(cfg.bhk || cfg.bedrooms) && (
          <div className="col-6 col-md-3">
            <label className="form-label small text-muted mb-1">BHK</label>
            <select className="form-select" value={form.bhk || ''} onChange={(e) => set('bhk', e.target.value)}>
              <option value="">Select</option>
              {[1, 2, 3, 4, 5].map((n) => <option key={n} value={n}>{n} BHK</option>)}
            </select>
          </div>
        )}
        {cfg.bathrooms && (
          <div className="col-6 col-md-3">
            <label className="form-label small text-muted mb-1">Bathrooms</label>
            <input type="number" className="form-control" min="0" value={form.bathrooms || ''} onChange={(e) => set('bathrooms', e.target.value)} />
          </div>
        )}
        {cfg.balconies && (
          <div className="col-6 col-md-3">
            <label className="form-label small text-muted mb-1">Balconies</label>
            <input type="number" className="form-control" min="0" value={form.balconies || ''} onChange={(e) => set('balconies', e.target.value)} />
          </div>
        )}
        {cfg.area_builtup && (
          <>
            <div className="col-6 col-md-3">
              <label className="form-label small text-muted mb-1">Built-up area</label>
              <input type="number" className="form-control" value={form.area_value || ''} onChange={(e) => set('area_value', e.target.value)} />
            </div>
            <div className="col-6 col-md-3">
              <label className="form-label small text-muted mb-1">Unit</label>
              <select className="form-select" value={form.area_unit || 'sqft'} onChange={(e) => set('area_unit', e.target.value)}>
                <option value="sqft">sq.ft</option><option value="sqyd">sq.yd</option><option value="acre">acres</option>
              </select>
            </div>
          </>
        )}
        {cfg.area_plot && (
          <div className="col-6 col-md-3">
            <label className="form-label small text-muted mb-1">Plot area</label>
            <input type="number" className="form-control" value={form.plot_area_value || ''} onChange={(e) => set('plot_area_value', e.target.value)} />
          </div>
        )}
        {cfg.floors && (
          <>
            <div className="col-6 col-md-3">
              <label className="form-label small text-muted mb-1">Floor no.</label>
              <input type="number" className="form-control" value={form.floor_no || ''} onChange={(e) => set('floor_no', e.target.value)} />
            </div>
            <div className="col-6 col-md-3">
              <label className="form-label small text-muted mb-1">Total floors</label>
              <input type="number" className="form-control" value={form.total_floors || ''} onChange={(e) => set('total_floors', e.target.value)} />
            </div>
          </>
        )}
        {cfg.furnishing && (
          <div className="col-6 col-md-3">
            <label className="form-label small text-muted mb-1">Furnishing</label>
            <select className="form-select" value={form.furnishing || ''} onChange={(e) => set('furnishing', e.target.value)}>
              <option value="">Select</option>
              <option value="unfurnished">Unfurnished</option>
              <option value="semi_furnished">Semi furnished</option>
              <option value="fully_furnished">Fully furnished</option>
            </select>
          </div>
        )}
        {cfg.age && (
          <div className="col-6 col-md-3">
            <label className="form-label small text-muted mb-1">Age</label>
            <select className="form-select" value={form.age_band || ''} onChange={(e) => set('age_band', e.target.value)}>
              <option value="">Select</option>
              <option value="new">New</option><option value="0_1">0-1 yr</option><option value="1_5">1-5 yrs</option>
              <option value="5_10">5-10 yrs</option><option value="10_plus">10+ yrs</option>
            </select>
          </div>
        )}
        {cfg.facing && (
          <div className="col-6 col-md-3">
            <label className="form-label small text-muted mb-1">Facing</label>
            <select className="form-select" value={form.facing || ''} onChange={(e) => set('facing', e.target.value)}>
              <option value="">Select</option>
              {['north', 'south', 'east', 'west', 'north_east', 'north_west', 'south_east', 'south_west'].map((f) => (
                <option key={f} value={f}>{f.replace(/_/g, ' ')}</option>
              ))}
            </select>
          </div>
        )}
        {cfg.parking && (
          <>
            <div className="col-6 col-md-3">
              <label className="form-label small text-muted mb-1">Covered parking</label>
              <input type="number" className="form-control" min="0" value={form.covered_parking || 0} onChange={(e) => set('covered_parking', e.target.value)} />
            </div>
            <div className="col-6 col-md-3">
              <label className="form-label small text-muted mb-1">Open parking</label>
              <input type="number" className="form-control" min="0" value={form.open_parking || 0} onChange={(e) => set('open_parking', e.target.value)} />
            </div>
          </>
        )}
        {cfg.ownership && (
          <div className="col-6 col-md-3">
            <label className="form-label small text-muted mb-1">Ownership</label>
            <select className="form-select" value={form.ownership_type || ''} onChange={(e) => set('ownership_type', e.target.value)}>
              <option value="">Select</option>
              <option value="freehold">Freehold</option><option value="leasehold">Leasehold</option>
              <option value="cooperative_society">Co-op society</option><option value="power_of_attorney">PoA</option>
            </select>
          </div>
        )}
        {cfg.meals_included && (
          <div className="col-6 col-md-3 d-flex align-items-end">
            <div className="form-check">
              <input type="checkbox" className="form-check-input" id="meals" checked={!!form.meals_included}
                onChange={(e) => set('meals_included', e.target.checked)} />
              <label className="form-check-label small" htmlFor="meals">Meals included</label>
            </div>
          </div>
        )}
      </div>
    </div>
  );
}

function PhotosSection({ mediaList, upload, removeMedia, amenities, form, setForm, busy }) {
  const selected = form.amenity_ids || [];
  const toggle = (id) => setForm((f) => ({
    ...f,
    amenity_ids: selected.includes(id) ? selected.filter((x) => x !== id) : [...selected, id],
  }));
  const images = mediaList.filter((m) => m.type === 'image');
  const videos = mediaList.filter((m) => m.type === 'video');

  return (
    <div>
      <h5 className="fw-bold mb-1">Add photos & amenities</h5>
      <p className="text-muted small mb-3">Listings with 3+ photos get up to 5× more enquiries. Max 15 photos + 1 video.</p>

      <div
        className="upload-dropzone text-center py-4 mb-3"
        onClick={() => document.getElementById('mediaInput')?.click()}
        role="button"
        tabIndex={0}
        onKeyDown={(e) => e.key === 'Enter' && document.getElementById('mediaInput')?.click()}
      >
        <div className="fs-2 mb-1">📸</div>
        <div className="fw-semibold">Click to add photos</div>
        <div className="text-muted small">JPG, PNG or WebP up to 4 MB each · MP4/WebM video up to 50 MB</div>
        <input id="mediaInput" type="file" multiple accept="image/jpeg,image/png,image/webp,video/mp4,video/webm"
          hidden onChange={(e) => { upload([...e.target.files]); e.target.value = ''; }} />
      </div>

      {busy && <p className="text-muted small"><span className="spinner-border spinner-border-sm me-1" />Uploading…</p>}

      {images.length > 0 && (
        <>
          <label className="form-label small fw-semibold">Photos ({images.length})</label>
          <div className="d-flex flex-wrap gap-2 mb-3">
            {images.map((m, i) => (
              <div key={m.id} className="position-relative">
                <img src={m.url} style={{ height: 74, width: 100, objectFit: 'cover', borderRadius: 8 }} alt="" />
                {i === 0 && <span className="position-absolute top-0 start-0 badge bg-brand" style={{ fontSize: '.6rem' }}>Cover</span>}
                <button type="button" className="btn-close position-absolute top-0 end-0 bg-white rounded-circle p-1"
                  style={{ fontSize: '.55rem', margin: 2 }} onClick={() => removeMedia(m)} aria-label="Remove photo" />
              </div>
            ))}
          </div>
        </>
      )}
      {videos.map((m) => (
        <div key={m.id} className="d-flex justify-content-between align-items-center border rounded p-2 mb-3 small">
          <span>🎬 {m.original_name}</span>
          <button type="button" className="btn-close" onClick={() => removeMedia(m)} aria-label="Remove video" />
        </div>
      ))}

      <hr />
      <label className="form-label small fw-semibold">Amenities <span className="text-muted fw-normal">(optional)</span></label>
      <div className="d-flex flex-wrap gap-2">
        {amenities.map((a) => (
          <label key={a.id} className={`chip ${selected.includes(a.id) ? 'selected' : ''}`}>
            <input type="checkbox" checked={selected.includes(a.id)} onChange={() => toggle(a.id)} />
            {a.name}
          </label>
        ))}
      </div>
    </div>
  );
}

function DescriptionSection({ form, setForm }) {
  const set = (k, v) => setForm((f) => ({ ...f, [k]: v }));
  return (
    <div>
      <h5 className="fw-bold mb-1">Describe & provide contact</h5>
      <p className="text-muted small mb-3">Last step! A good description helps buyers decide faster.</p>

      <label className="form-label small fw-semibold">Description <span className="text-danger">*</span></label>
      <textarea className="form-control mb-1" rows={6} minLength={30} maxLength={4000} required
        placeholder="Describe the project, locality highlights, nearby landmarks, water/electricity availability, reason for selling…"
        value={form.description || ''} onChange={(e) => set('description', e.target.value)} />
      <div className={`small mb-4 ${(form.description || '').length < 30 ? 'text-muted' : 'text-success'}`}>
        {(form.description || '').length} / 4000 characters (minimum 30)
      </div>

      <hr />
      <label className="form-label small fw-semibold">Contact details</label>
      <div className="row g-3">
        <div className="col-md-4">
          <label className="form-label small text-muted mb-1">Contact name <span className="text-danger">*</span></label>
          <input className="form-control" value={form.contact_name || ''} onChange={(e) => set('contact_name', e.target.value)} />
        </div>
        <div className="col-md-4">
          <label className="form-label small text-muted mb-1">Mobile <span className="text-danger">*</span></label>
          <input className="form-control" inputMode="numeric" placeholder="10-digit mobile" value={form.contact_mobile || ''}
            onChange={(e) => set('contact_mobile', e.target.value.replace(/\D/g, '').slice(0, 10))} />
        </div>
        <div className="col-md-4">
          <label className="form-label small text-muted mb-1">Alternate mobile</label>
          <input className="form-control" inputMode="numeric" placeholder="Optional" value={form.contact_alt_mobile || ''}
            onChange={(e) => set('contact_alt_mobile', e.target.value.replace(/\D/g, '').slice(0, 10))} />
        </div>
        <div className="col-md-4">
          <label className="form-label small text-muted mb-1">Contact email</label>
          <input type="email" className="form-control" value={form.contact_email || ''}
            onChange={(e) => set('contact_email', e.target.value)} />
        </div>
        <div className="col-md-4">
          <label className="form-label small text-muted mb-1">Best time to call</label>
          <input className="form-control" placeholder="e.g. 10 AM - 7 PM" value={form.best_time_to_call || ''}
            onChange={(e) => set('best_time_to_call', e.target.value)} />
        </div>
        <div className="col-12">
          <div className="form-check">
            <input type="checkbox" className="form-check-input" id="hideC" checked={!!form.hide_contact}
              onChange={(e) => set('hide_contact', e.target.checked)} />
            <label className="form-check-label small" htmlFor="hideC">
              Hide my number — buyers contact me through the portal
            </label>
          </div>
        </div>
      </div>

      <div className="alert alert-success mt-4 mb-0 small">
        ✓ Ready to publish! Your listing will be reviewed by our team (usually within 24 hours) and then go live across India.
      </div>
    </div>
  );
}

/* ================= Sidebar ================= */

function SummaryCard({ form, mediaList }) {
  const cat = form.category?.name;
  const distName = form.district?.name;
  const locName = form.locality?.name;
  const images = mediaList.filter((m) => m.type === 'image').length;

  const rows = [
    ['Type', form.transaction_type ? form.transaction_type.toUpperCase() : null],
    ['Category', cat],
    ['Location', locName ? `${locName}${distName ? `, ${distName}` : ''}` : null],
    ['Price', form.price ? `₹${Number(form.price).toLocaleString('en-IN')}${form.transaction_type !== 'sell' ? ' /mo' : ''}` : null],
    ['BHK', form.bhk ? `${form.bhk} BHK` : null],
    ['Area', form.area_value ? `${form.area_value} ${form.area_unit || 'sqft'}` : null],
    ['Photos', images ? `${images} uploaded` : null],
    ['Amenities', form.amenity_ids?.length ? `${form.amenity_ids.length} selected` : null],
  ].filter(([, v]) => v);

  return (
    <div className="card shadow-sm sticky-top" style={{ top: 90 }}>
      <div className="card-body">
        <h6 className="fw-bold mb-3">Your listing so far</h6>
        {rows.length === 0 && <p className="text-muted small mb-0">Start filling the form — a live preview appears here.</p>}
        {rows.map(([k, v]) => (
          <div key={k} className="d-flex justify-content-between border-bottom py-2 small">
            <span className="text-muted">{k}</span>
            <span className="fw-semibold text-end">{v}</span>
          </div>
        ))}
        {form.title && <div className="mt-3 small text-muted">Auto title: <span className="fw-semibold">{form.title}</span></div>}
      </div>
    </div>
  );
}
