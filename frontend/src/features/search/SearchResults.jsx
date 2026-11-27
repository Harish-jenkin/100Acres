import { useCallback, useEffect, useState } from 'react';
import { useSearchParams } from 'react-router-dom';
import api from '../../api/client';
import PropertyCard from '../../components/property/PropertyCard';
import { useAuth } from '../auth/AuthContext';

const intentByPath = { buy: 'buy', rent: 'rent', pg: 'pg', commercial: 'commercial' };

export default function SearchResults() {
  const [params, setParams] = useSearchParams();
  const pathIntent = intentByPath[location.pathname.split('/')[1]] || 'buy';
  const { user } = useAuth();
  const [data, setData] = useState({ data: [], meta: null });
  const [loading, setLoading] = useState(true);
  const [savedIds, setSavedIds] = useState([]);
  const [states, setStates] = useState([]);
  const [districts, setDistricts] = useState([]);
  const [filters, setFilters] = useState({ state_id: '', district_ids: '', min_price: '', max_price: '', bhk: '', sort: 'relevance' });

  const load = useCallback(async () => {
    setLoading(true);
    const p = new URLSearchParams(params);
    p.set('intent', pathIntent);
    Object.entries(filters).forEach(([k, v]) => { if (v) p.set(k, v); });
    try {
      const res = await api.get(`/properties/search?${p.toString()}`);
      setData(res);
    } finally {
      setLoading(false);
    }
  }, [params, pathIntent, filters]);

  useEffect(() => { load(); }, [load]);

  useEffect(() => {
    if (user) {
      api.get('/saved-properties?per_page=50').then((r) => setSavedIds(r.data.map((p) => p.id))).catch(() => { });
    }
  }, [user]);

  useEffect(() => {
    api.get('/states').then((r) => setStates(r.data));
  }, []);

  useEffect(() => {
    if (filters.state_id) {
      api.get(`/districts?state_id=${filters.state_id}`).then((r) => setDistricts(r.data));
    } else {
      setDistricts([]);
    }
  }, [filters.state_id]);

  const toggleSave = async (property) => {
    if (!user) { toast('Please login to save properties.', 'info'); return; }
    if (savedIds.includes(property.id)) {
      await api.delete(`/properties/${property.id}/save`);
      setSavedIds((ids) => ids.filter((id) => id !== property.id));
    } else {
      await api.post(`/properties/${property.id}/save`);
      setSavedIds((ids) => [...ids, property.id]);
    }
  };

  const setFilter = (k, v) => setFilters((f) => ({ ...f, [k]: v }));
  const page = Number(params.get('page') || 1);
  const lastPage = data.meta?.last_page || 1;

  const clearFilters = () => setFilters({ state_id: '', district_ids: '', min_price: '', max_price: '', bhk: '', sort: 'relevance' });

  const goPage = (n) => {
    const p = new URLSearchParams(params);
    p.set('page', n);
    setParams(p);
    window.scrollTo(0, 0);
  };

  return (
    <div className="container py-4">
      <div className="row g-4">
        {/* Filters sidebar */}
        <div className="col-lg-3">
          <div className="card">
            <div className="card-header fw-semibold bg-white">Filters</div>
            <div className="card-body">
              <label className="form-label small fw-semibold">State</label>
              <StateSelect value={filters.state_id} onChange={(v) => setFilter('state_id', v)} states={states} />
              <label className="form-label small fw-semibold mt-3">District</label>
              <select className="form-select form-select-sm" value={filters.district_ids} disabled={!filters.state_id}
                onChange={(e) => setFilter('district_ids', e.target.value)}>
                <option value="">{filters.state_id ? 'All districts' : 'Select state first'}</option>
                {districts.map((d) => <option key={d.id} value={d.id}>{d.name}</option>)}
              </select>
              <label className="form-label small fw-semibold mt-3">Budget (₹)</label>
              <div className="row g-2">
                <div className="col-6"><input type="number" className="form-control form-control-sm" placeholder="Min" value={filters.min_price} onChange={(e) => setFilter('min_price', e.target.value)} /></div>
                <div className="col-6"><input type="number" className="form-control form-control-sm" placeholder="Max" value={filters.max_price} onChange={(e) => setFilter('max_price', e.target.value)} /></div>
              </div>
              <label className="form-label small fw-semibold mt-3">BHK</label>
              <select className="form-select form-select-sm" value={filters.bhk} onChange={(e) => setFilter('bhk', e.target.value)}>
                <option value="">Any</option>
                {[1, 2, 3, 4, 5].map((n) => <option key={n} value={n}>{n} BHK</option>)}
              </select>
              <button className="btn btn-outline-secondary btn-sm w-100 mt-3" onClick={clearFilters}>Clear filters</button>
            </div>
          </div>
        </div>

        {/* Results */}
        <div className="col-lg-9">
          <div className="d-flex justify-content-between align-items-center mb-3">
            <span className="text-muted small">{loading ? 'Searching…' : `${data.meta?.total || 0} properties found`}</span>
            <select className="form-select form-select-sm w-auto" value={filters.sort} onChange={(e) => setFilter('sort', e.target.value)}>
              <option value="relevance">Sort: Relevance</option>
              <option value="newest">Newest first</option>
              <option value="price_low">Price low to high</option>
              <option value="price_high">Price high to low</option>
            </select>
          </div>

          {!loading && data.data.length === 0 && (
            <div className="text-center text-muted py-5">No properties match your search. Try widening your filters.</div>
          )}

          <div className="row g-4">
            {data.data.map((p) => (
              <div className="col-sm-6 col-xl-4" key={p.id}>
                <PropertyCard property={p} saved={savedIds.includes(p.id)} onSave={toggleSave} />
              </div>
            ))}
          </div>

          {lastPage > 1 && (
            <nav className="mt-4">
              <ul className="pagination justify-content-center">
                <li className={`page-item ${page <= 1 ? 'disabled' : ''}`}><button className="page-link" onClick={() => goPage(page - 1)}>«</button></li>
                {Array.from({ length: lastPage }, (_, i) => i + 1).map((n) => (
                  <li key={n} className={`page-item ${n === page ? 'active' : ''}`}>
                    <button className="page-link" onClick={() => goPage(n)}>{n}</button>
                  </li>
                ))}
                <li className={`page-item ${page >= lastPage ? 'disabled' : ''}`}><button className="page-link" onClick={() => goPage(page + 1)}>»</button></li>
              </ul>
            </nav>
          )}
        </div>
      </div>
    </div>
  );
}

function StateSelect({ value, onChange, states }) {
  return (
    <select className="form-select form-select-sm" value={value} onChange={(e) => onChange(e.target.value)}>
      <option value="">All India</option>
      {states.map((s) => <option key={s.id} value={s.id}>{s.name}</option>)}
    </select>
  );
}
