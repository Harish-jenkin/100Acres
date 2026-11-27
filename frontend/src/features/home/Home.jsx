import { useEffect, useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import api from '../../api/client';
import PropertyCard from '../../components/property/PropertyCard';
import { INTENTS } from '../../utils/formatters';

export default function Home() {
  const [featured, setFeatured] = useState([]);
  const [newest, setNewest] = useState([]);
  const [states, setStates] = useState([]);
  const [districts, setDistricts] = useState([]);
  const [intent, setIntent] = useState('buy');
  const [keyword, setKeyword] = useState('');
  const [stateId, setStateId] = useState('');
  const [districtId, setDistrictId] = useState('');
  const navigate = useNavigate();

  useEffect(() => {
    api.get('/properties/search?sort=newest&per_page=6').then((r) => setNewest(r.data)).catch(() => { });
    api.get('/states').then((r) => setStates(r.data)).catch(() => { });
  }, []);

  useEffect(() => {
    if (stateId) {
      api.get(`/districts?state_id=${stateId}`).then((r) => setDistricts(r.data)).catch(() => { });
    } else {
      setDistricts([]);
    }
  }, [stateId]);

  useEffect(() => {
    api.get('/properties/search?per_page=3').then((r) => setFeatured(r.data.filter((p) => p.is_featured))).catch(() => { });
  }, []);

  const search = (e) => {
    e.preventDefault();
    const params = new URLSearchParams();
    if (stateId) params.set('state_id', stateId);
    if (districtId) params.set('district_ids', districtId);
    if (keyword) params.set('q', keyword);
    navigate(`/${intent}?${params.toString()}`);
  };

  return (
    <>
      <section className="hero text-center">
        <div className="container">
          <h1>Find your perfect property across India</h1>
          <p className="lead lead-soft">Flats, houses, plots, offices and PGs — verified listings from real owners and agents, now in every state and district.</p>
        </div>
      </section>

      <div className="container">
        <div className="card search-card">
          <div className="card-body p-3 p-md-4">
            <ul className="nav nav-pills mb-3 gap-1">
              {INTENTS.map((t) => (
                <li className="nav-item" key={t.key}>
                  <button type="button" className={`nav-link ${intent === t.key ? 'bg-brand text-white' : 'text-secondary'}`} onClick={() => setIntent(t.key)}>
                    {t.label}
                  </button>
                </li>
              ))}
            </ul>
            <form className="row g-2" onSubmit={search}>
              <div className="col-md-3">
                <select className="form-select" value={stateId} onChange={(e) => { setStateId(e.target.value); setDistrictId(''); }} aria-label="State">
                  <option value="">All India</option>
                  {states.map((s) => <option key={s.id} value={s.id}>{s.name}</option>)}
                </select>
              </div>
              <div className="col-md-3">
                <select className="form-select" value={districtId} disabled={!stateId} onChange={(e) => setDistrictId(e.target.value)} aria-label="District">
                  <option value="">{stateId ? 'All districts' : 'Select state first'}</option>
                  {districts.map((d) => <option key={d.id} value={d.id}>{d.name}</option>)}
                </select>
              </div>
              <div className="col-md-4">
                <input className="form-control" placeholder="Search locality, project or keyword…" value={keyword} onChange={(e) => setKeyword(e.target.value)} />
              </div>
              <div className="col-md-2 d-grid">
                <button className="btn btn-brand" type="submit">🔍 Search</button>
              </div>
            </form>
          </div>
        </div>
      </div>

      <section className="container py-5">
        <h4 className="section-title mb-3">Browse by type</h4>
        <div className="row g-3">
          {[
            ['🏢', 'Apartments', 'buy'],
            ['🏠', 'Houses & Villas', 'buy'],
            ['🌳', 'Plots', 'buy'],
            ['🔑', 'Rentals', 'rent'],
            ['🛏', 'PG / Co-living', 'pg'],
            ['🏬', 'Commercial', 'commercial'],
          ].map(([icon, label, to]) => (
            <div className="col-6 col-md-2" key={label}>
              <Link to={`/${to}`} className="tile d-block h-100">
                <div className="tile-icon">{icon}</div>
                <div className="small fw-semibold mt-1">{label}</div>
              </Link>
            </div>
          ))}
        </div>
      </section>

      {featured.length > 0 && (
        <section className="container pb-4">
          <h4 className="section-title mb-3">Featured properties</h4>
          <div className="row g-4">
            {featured.map((p) => <div className="col-sm-6 col-lg-4" key={p.id}><PropertyCard property={p} showSave={false} /></div>)}
          </div>
        </section>
      )}

      <section className="container pb-5">
        <div className="d-flex justify-content-between mb-3">
          <h4 className="section-title mb-0">Newly listed</h4>
          <Link to="/buy" className="text-brand fw-semibold">View all →</Link>
        </div>
        <div className="row g-4">
          {newest.map((p) => <div className="col-sm-6 col-lg-4" key={p.id}><PropertyCard property={p} showSave={false} /></div>)}
        </div>
      </section>

      <section className="bg-white py-5 border-top">
        <div className="container text-center">
          <h4 className="section-title">Own a property? List it free.</h4>
          <p className="text-muted">Reach buyers and tenants across India — every state, every district.</p>
          <Link to="/post-property" className="btn btn-brand btn-lg px-4">Post Your Property</Link>
        </div>
      </section>
    </>
  );
}
