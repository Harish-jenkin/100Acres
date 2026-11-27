import { useEffect, useState } from 'react';
import { Link, useSearchParams } from 'react-router-dom';
import api from '../../api/client';
import { useAuth } from '../auth/AuthContext';
import DashboardLayout from '../../components/layout/DashboardLayout';
import PropertyCard from '../../components/property/PropertyCard';
import { useToast } from '../../components/common/Toast';
import { waitForEmailDelivery } from '../../api/emailDelivery';

const TABS = [
  { key: 'overview', label: 'Overview', to: '/dashboard' },
  { key: 'properties', label: 'My Properties', to: '/dashboard/properties' },
  { key: 'enquiries', label: 'Enquiries', to: '/dashboard?tab=enquiries' },
  { key: 'visits', label: 'Visits', to: '/dashboard?tab=visits' },
  { key: 'analytics', label: 'Analytics', to: '/dashboard?tab=analytics' },
];

export default function OwnerDashboard({ tab = 'overview' }) {
  const { user } = useAuth();
  const toast = useToast();
  const [searchParams] = useSearchParams();
  const requestedTab = searchParams.get('tab');
  const activeTab = tab === 'overview' && ['enquiries', 'visits', 'analytics'].includes(requestedTab) ? requestedTab : tab;
  const [stats, setStats] = useState(null);
  const [properties, setProperties] = useState([]);
  const [enquiries, setEnquiries] = useState([]);
  const [visits, setVisits] = useState([]);
  const [analytics, setAnalytics] = useState([]);
  const [statusFilter, setStatusFilter] = useState('');
  const [deletingPropertyId, setDeletingPropertyId] = useState(null);

  useEffect(() => {
    const reportError = (err) => toast(err.message, 'error');
    api.get('/dashboard/stats').then((r) => setStats(r.data.stats)).catch(reportError);
    api.get('/my/properties').then((r) => setProperties(r.data)).catch(reportError);
    api.get('/advertiser/enquiries').then((r) => setEnquiries(r.data)).catch(reportError);
    api.get('/advertiser/visits').then((r) => setVisits(r.data)).catch(reportError);
    if (['owner', 'agent'].includes(user?.role)) {
      api.get('/dashboard/agent-analytics').then((r) => setAnalytics(r.data.analytics)).catch(reportError);
    }
  }, [user, toast]);

  const setStatus = async (id, status) => {
    try {
      await api.post(`/properties/${id}/status`, { status });
      setProperties((ps) => ps.map((p) => (p.id === id ? { ...p, status } : p)));
      toast('Property status updated.', 'success');
    } catch (e) { toast(e.message, 'error'); }
  };

  const setEnquiryStatus = async (id, status) => {
    try {
      await api.put(`/enquiries/${id}/status`, { status });
      setEnquiries((es) => es.map((e) => (e.id === id ? { ...e, status } : e)));
      toast('Enquiry status updated.', 'success');
    } catch (err) {
      toast(err.message, 'error');
    }
  };

  const deleteProperty = async (property) => {
    if (!window.confirm(`Delete "${property.title || 'this listing'}"? This cannot be undone.`)) return;

    setDeletingPropertyId(property.id);
    try {
      await api.delete(`/properties/${property.id}`);
      setProperties((current) => current.filter((item) => item.id !== property.id));
      toast('Property deleted.', 'success');
    } catch (err) {
      toast(err.message, 'error');
    } finally {
      setDeletingPropertyId(null);
    }
  };

  const setVisitStatus = async (id, status) => {
    try {
      const response = await api.put(`/visits/${id}/status`, { status });
      setVisits((vs) => vs.map((v) => (v.id === id ? { ...v, status } : v)));
      waitForEmailDelivery(response.data.email_delivery_id)
        .then((deliveryStatus) => {
          if (deliveryStatus === 'sent') toast('Visit status email sent.', 'success');
        })
        .catch((err) => toast(err.message, 'error'));
    } catch (err) {
      toast(err.message, 'error');
    }
  };

  const filtered = statusFilter ? properties.filter((p) => p.status === statusFilter) : properties;

  return (
    <DashboardLayout tabs={TABS} activeTab={activeTab}>
      {activeTab === 'overview' && (
        <>
          <div className="row g-3 mb-4">
            {stats && [
              ['Active listings', stats.active_listings], ['Pending', stats.pending_listings],
              ['Drafts', stats.draft_listings], ['Total views', stats.total_views],
              ['New enquiries', stats.new_enquiries], ['Visit requests', stats.pending_visits],
            ].map(([label, value]) => (
              <div className="col-6 col-md-2" key={label}>
                <div className="stat-card h-100">
                  <div className="stat-value">{value ?? 0}</div>
                  <div className="stat-label">{label}</div>
                </div>
              </div>
            ))}
          </div>
          <div className="d-flex justify-content-between align-items-center mb-3">
            <h5 className="section-title mb-0">Recent listings</h5>
            <Link to="/post-property" className="btn btn-brand btn-sm">+ Post Property</Link>
          </div>
          <div className="row g-4">
            {properties.slice(0, 6).map((p) => (
              <div className="col-sm-6 col-lg-4" key={p.id}><PropertyCard property={p} showSave={false} /></div>
            ))}
          </div>
        </>
      )}

      {activeTab === 'properties' && (
        <>
          <div className="d-flex gap-2 mb-3 align-items-center">
            <select className="form-select w-auto form-select-sm" value={statusFilter} onChange={(e) => setStatusFilter(e.target.value)}>
              <option value="">All statuses</option>
              {['draft', 'pending', 'approved', 'rejected', 'changes_requested', 'sold', 'rented', 'inactive'].map((s) => <option key={s} value={s}>{s.replace(/_/g, ' ')}</option>)}
            </select>
            <Link to="/post-property" className="btn btn-brand btn-sm ms-auto">+ Post Property</Link>
            <Link to="/plans" className="btn btn-outline-primary btn-sm">★ Upgrade Plan</Link>
          </div>
          <div className="table-responsive">
            <table className="table align-middle bg-white">
              <thead><tr><th>Property</th><th>Status</th><th>Price</th><th>Views</th><th>Actions</th></tr></thead>
              <tbody>
                {filtered.map((p) => (
                  <tr key={p.id}>
                    <td><div className="fw-semibold">{p.title || '(draft)'}</div><div className="text-muted small">#{p.public_ref} · {p.locality?.name}</div></td>
                    <td><span className={`badge ${p.status === 'approved' ? 'bg-success' : p.status === 'pending' ? 'bg-warning text-dark' : p.status === 'rejected' ? 'bg-danger' : 'bg-secondary'}`}>{p.status}</span></td>
                    <td>{p.price ? `₹${Number(p.price).toLocaleString('en-IN')}` : '—'}</td>
                    <td>{p.views_count}</td>
                    <td>
                      <Link to={`/dashboard/properties/${p.id}/edit`} className="btn btn-sm btn-outline-primary me-1 mb-1">Edit</Link>
                      {p.status === 'approved' && <>
                        <button className="btn btn-sm btn-outline-secondary me-1 mb-1" onClick={() => setStatus(p.id, 'sold')}>Mark Sold</button>
                        <button className="btn btn-sm btn-outline-secondary me-1 mb-1" onClick={() => setStatus(p.id, 'rented')}>Mark Rented</button>
                      </>}
                      {['sold', 'rented', 'inactive'].includes(p.status) && <button className="btn btn-sm btn-outline-success me-1 mb-1" onClick={() => setStatus(p.id, 'approved')}>Reactivate</button>}
                      <button className="btn btn-sm btn-outline-danger mb-1" disabled={deletingPropertyId === p.id} onClick={() => deleteProperty(p)}>
                        {deletingPropertyId === p.id ? 'Deleting…' : 'Delete'}
                      </button>
                    </td>
                  </tr>
                ))}
                {filtered.length === 0 && <tr><td colSpan={5} className="text-center text-muted py-4">No listings yet. <Link to="/post-property">Post your first property</Link></td></tr>}
              </tbody>
            </table>
          </div>
        </>
      )}

      {activeTab === 'enquiries' && (
        <div className="card">
          <div className="card-body">
            {enquiries.length === 0 && <p className="text-muted mb-0">No enquiries yet.</p>}
            {enquiries.map((e) => (
              <div key={e.id} className="border-bottom py-3 d-flex justify-content-between">
                <div>
                  <div className="fw-semibold">{e.name} · {e.mobile}</div>
                  <div className="small text-muted">Re: {e.property?.title}</div>
                  {e.message && <div className="small">{e.message}</div>}
                </div>
                <div className="text-end">
                  <span className={`badge ${e.status === 'new' ? 'bg-primary' : 'bg-secondary'}`}>{e.status}</span>
                  <div className="mt-2">
                    <button className="btn btn-sm btn-outline-primary me-1" onClick={() => setEnquiryStatus(e.id, 'contacted')}>Contacted</button>
                    <button className="btn btn-sm btn-outline-secondary" onClick={() => setEnquiryStatus(e.id, 'closed')}>Close</button>
                  </div>
                </div>
              </div>
            ))}
          </div>
        </div>
      )}

      {activeTab === 'analytics' && (
        <div className="card">
          <div className="card-body">
            <h5 className="section-title mb-1">Listing performance</h5>
            <p className="text-muted small">Views → enquiries → visits funnel for your top listings.</p>
            {analytics.length === 0 && <p className="text-muted mb-0">No listing data yet. Post listings to see analytics.</p>}
            {analytics.map((a) => {
              const max = Math.max(a.views, 1);
              return (
                <div key={a.id} className="border-bottom py-2">
                  <div className="d-flex justify-content-between small">
                    <span className="fw-semibold text-truncate" style={{ maxWidth: 420 }}>{a.title}</span>
                    <span className="text-muted">#{a.public_ref} · {a.status}</span>
                  </div>
                  <div className="mt-1" style={{ display: 'grid', gap: 3 }}>
                    <div className="d-flex align-items-center gap-2">
                      <span className="text-muted" style={{ width: 68, fontSize: '.75rem' }}>👁 {a.views} views</span>
                      <div className="bg-light rounded flex-grow-1" style={{ height: 8 }}>
                        <div className="bg-brand rounded" style={{ height: 8, width: `${(a.views / max) * 100}%` }} />
                      </div>
                    </div>
                    <div className="d-flex align-items-center gap-2">
                      <span className="text-muted" style={{ width: 68, fontSize: '.75rem' }}>✉ {a.enquiries} enq.</span>
                      <div className="bg-light rounded flex-grow-1" style={{ height: 8 }}>
                        <div className="bg-warning rounded" style={{ height: 8, width: `${(a.enquiries / max) * 100}%` }} />
                      </div>
                    </div>
                    <div className="d-flex align-items-center gap-2">
                      <span className="text-muted" style={{ width: 68, fontSize: '.75rem' }}>📅 {a.visits} visits</span>
                      <div className="bg-light rounded flex-grow-1" style={{ height: 8 }}>
                        <div className="bg-success rounded" style={{ height: 8, width: `${(a.visits / max) * 100}%` }} />
                      </div>
                    </div>
                  </div>
                </div>
              );
            })}
          </div>
        </div>
      )}

      {activeTab === 'visits' && (
        <div className="card">
          <div className="card-body">
            {visits.length === 0 && <p className="text-muted mb-0">No visit requests yet.</p>}
            {visits.map((v) => (
              <div key={v.id} className="border-bottom py-3 d-flex justify-content-between">
                <div>
                  <div className="fw-semibold">{v.property?.title}</div>
                  <div className="small text-muted">{v.visit_date} ({v.slot}) · requested by {v.requester?.name} ({v.requester?.mobile})</div>
                </div>
                <div className="text-end">
                  <span className={`badge ${v.status === 'pending' ? 'bg-warning text-dark' : v.status === 'confirmed' ? 'bg-success' : 'bg-secondary'}`}>{v.status}</span>
                  {v.status === 'pending' && (
                    <div className="mt-2">
                      <button className="btn btn-sm btn-outline-success me-1" onClick={() => setVisitStatus(v.id, 'confirmed')}>Confirm</button>
                      <button className="btn btn-sm btn-outline-danger" onClick={() => setVisitStatus(v.id, 'declined')}>Decline</button>
                    </div>
                  )}
                </div>
              </div>
            ))}
          </div>
        </div>
      )}
    </DashboardLayout>
  );
}
