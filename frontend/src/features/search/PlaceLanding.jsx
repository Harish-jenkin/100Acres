import { useEffect, useState } from 'react';
import { Link, useParams } from 'react-router-dom';
import api from '../../api/client';
import PropertyCard from '../../components/property/PropertyCard';

/** SEO landing page: /in/{state}/{district} — properties in a district. */
export default function PlaceLanding() {
  const { stateSlug, districtSlug } = useParams();
  const [place, setPlace] = useState(null);
  const [properties, setProperties] = useState([]);
  const [localities, setLocalities] = useState([]);
  const [loading, setLoading] = useState(true);
  const [notFound, setNotFound] = useState(false);

  useEffect(() => {
    setLoading(true);
    setNotFound(false);
    api.get('/states').then(async (r) => {
      const state = r.data.find((s) => s.slug === stateSlug);
      if (!state) return setNotFound(true);

      const dr = await api.get(`/districts?state_id=${state.id}`);
      const district = dr.data.find((d) => d.slug === districtSlug);
      if (!district) return setNotFound(true);

      setPlace({ state, district });

      const [pr, lr] = await Promise.all([
        api.get(`/properties/search?district_ids=${district.id}&per_page=24`),
        api.get(`/localities?district_id=${district.id}`),
      ]);
      setProperties(pr.data);
      setLocalities(lr.data.slice(0, 24));
      setLoading(false);

      document.title = `Property for Sale & Rent in ${district.name}, ${state.name} | 100Acres`;
    }).catch(() => setNotFound(true));
  }, [stateSlug, districtSlug]);

  if (notFound) {
    return (
      <div className="container py-5 text-center">
        <h4 className="section-title">Location not found</h4>
        <Link to="/" className="text-brand">← Back to home</Link>
      </div>
    );
  }
  if (loading || !place) return <div className="container py-5 text-center">Loading…</div>;

  const { state, district } = place;

  return (
    <div className="container py-4">
      <nav aria-label="breadcrumb">
        <ol className="breadcrumb small">
          <li className="breadcrumb-item"><Link to="/">Home</Link></li>
          <li className="breadcrumb-item"><Link to={`/?state_id=${state.id}`}>{state.name}</Link></li>
          <li className="breadcrumb-item active">{district.name}</li>
        </ol>
      </nav>

      {/* Hero */}
      <div className="hero rounded-3 p-4 p-md-5 mb-4 text-white">
        <h1 className="mb-1">Property in {district.name}</h1>
        <p className="mb-0 lead-soft">Flats, houses, plots, shops and PGs for sale & rent in {district.name}, {state.name}.</p>
      </div>

      {/* Quick intent links */}
      <div className="d-flex flex-wrap gap-2 mb-4">
        {['buy', 'rent', 'pg', 'commercial'].map((intent) => (
          <Link key={intent} to={`/${intent}?state_id=${state.id}&district_ids=${district.id}`}
            className="btn btn-outline-primary btn-sm text-capitalize">
            {intent === 'pg' ? 'PG' : intent === 'buy' ? 'Buy' : intent === 'rent' ? 'Rent' : 'Commercial'} in {district.name}
          </Link>
        ))}
      </div>

      <h4 className="section-title mb-3">{properties.meta?.total || properties.length} properties in {district.name}</h4>

      {properties.length === 0 ? (
        <div className="alert alert-light border">
          No live listings in {district.name} yet — be the first!{' '}
          <Link to="/post-property" className="text-brand fw-semibold">Post your property free →</Link>
        </div>
      ) : (
        <div className="row g-4 mb-4">
          {properties.map((p) => (
            <div className="col-sm-6 col-lg-3" key={p.id}>
              <PropertyCard property={p} showSave={false} />
            </div>
          ))}
        </div>
      )}

      {/* Localities */}
      {localities.length > 0 && (
        <>
          <h5 className="section-title mb-3">Popular localities in {district.name}</h5>
          <div className="d-flex flex-wrap gap-2 mb-4">
            {localities.map((l) => (
              <Link key={l.id} to={`/buy?state_id=${state.id}&district_ids=${district.id}&locality_ids=${l.id}`}
                className="badge badge-soft p-2">{l.name}</Link>
            ))}
          </div>
        </>
      )}
    </div>
  );
}
