import { useEffect, useState } from 'react';
import { Link, useSearchParams } from 'react-router-dom';
import api from '../../api/client';
import DashboardLayout from '../../components/layout/DashboardLayout';
import PropertyCard from '../../components/property/PropertyCard';
import { useToast } from '../../components/common/Toast';

const TABS = [
  { key: 'overview', label: 'Overview', to: '/dashboard' },
  { key: 'saved', label: 'Saved Properties', to: '/dashboard/saved' },
  { key: 'enquiries', label: 'My Enquiries', to: '/dashboard?tab=enquiries' },
  { key: 'visits', label: 'My Visits', to: '/dashboard?tab=visits' },
];

export default function BuyerDashboard({ tab = 'overview' }) {
  const toast = useToast();
  const [searchParams] = useSearchParams();
  const requestedTab = searchParams.get('tab');
  const activeTab = tab === 'overview' && ['enquiries', 'visits'].includes(requestedTab) ? requestedTab : tab;
  const [stats, setStats] = useState(null);
  const [saved, setSaved] = useState([]);
  const [enquiries, setEnquiries] = useState([]);
  const [visits, setVisits] = useState([]);

  useEffect(() => {
    const reportError = (err) => toast(err.message, 'error');
    api.get('/dashboard/stats').then((r) => setStats(r.data.stats)).catch(reportError);
    api.get('/saved-properties').then((r) => setSaved(r.data)).catch(reportError);
    api.get('/my/enquiries').then((r) => setEnquiries(r.data)).catch(reportError);
    api.get('/my/visits').then((r) => setVisits(r.data)).catch(reportError);
  }, [toast]);

  const unsave = async (id) => {
    try {
      await api.delete(`/properties/${id}/save`);
      setSaved((s) => s.filter((p) => p.id !== id));
      toast('Property removed from your saved list.', 'success');
    } catch (err) {
      toast(err.message, 'error');
    }
  };

  return (
    <DashboardLayout tabs={TABS} activeTab={activeTab}>
      {activeTab === 'overview' && (
        <>
          <div className="dashboard-section-heading">
            <div>
              <h2>Your activity</h2>
              <p>A quick look at the homes and conversations on your radar.</p>
            </div>
            <Link to="/buy" className="btn btn-brand dashboard-explore-button">Explore properties <span aria-hidden="true">→</span></Link>
          </div>
          <div className="row g-3 g-lg-4 mb-5">
            {[
              ['Saved properties', stats?.saved_properties, '♡', '/dashboard/saved', 'Homes you want to revisit'],
              ['My enquiries', stats?.my_enquiries, '✉', '/dashboard?tab=enquiries', 'Conversations with owners'],
              ['Visit requests', stats?.my_visits, '⌖', '/dashboard?tab=visits', 'Property visits you have planned'],
            ].map(([label, value, icon, to, hint]) => (
              <div className="col-md-4" key={label}>
                <Link to={to} className="stat-card dashboard-stat-card">
                  <span className="stat-icon dashboard-stat-icon" aria-hidden="true">{icon}</span>
                  <span className="dashboard-stat-copy">
                    <span className="stat-label">{label}</span>
                    <span className="stat-value">{value ?? 0}</span>
                    <span className="dashboard-stat-hint">{hint}</span>
                  </span>
                  <span className="dashboard-stat-arrow" aria-hidden="true">↗</span>
                </Link>
              </div>
            ))}
          </div>
          <div className="dashboard-section-heading dashboard-saved-heading">
            <div>
              <h2>Your saved properties</h2>
              <p>Keep your favourite places close while you compare.</p>
            </div>
            {saved.length > 0 && <Link to="/dashboard/saved" className="dashboard-text-link">View all <span aria-hidden="true">→</span></Link>}
          </div>
          {saved.length === 0
            ? (
              <section className="dash-empty-state">
                <div className="dash-empty-icon" aria-hidden="true">⌂</div>
                <div>
                  <h3>Your next favourite place is out there</h3>
                  <p>You haven’t saved any properties yet. Browse homes and tap the heart to keep the ones you love here.</p>
                  <Link to="/buy" className="btn btn-brand">Find a property <span aria-hidden="true">→</span></Link>
                </div>
              </section>
            )
            : (
              <div className="row g-4">
                {saved.slice(0, 6).map((p) => <div className="col-sm-6 col-lg-4" key={p.id}><PropertyCard property={p} showSave={false} /></div>)}
              </div>
            )}
        </>
      )}

      {activeTab === 'saved' && (
        <>
          <div className="dashboard-section-heading">
            <div><h2>Saved properties</h2><p>Your shortlist of places worth a closer look.</p></div>
            <Link to="/buy" className="btn btn-brand dashboard-explore-button">Explore properties <span aria-hidden="true">→</span></Link>
          </div>
          <div className="row g-4">
            {saved.map((p) => (
              <div className="col-sm-6 col-lg-4" key={p.id}>
                <PropertyCard property={p} showSave={false} />
                <button className="btn btn-sm btn-outline-danger mt-2" onClick={() => unsave(p.id)}>Remove</button>
              </div>
            ))}
            {saved.length === 0 && (
              <div className="col-12">
                <section className="dash-empty-state">
                  <div className="dash-empty-icon" aria-hidden="true">♡</div>
                  <div><h3>Your shortlist is ready to start</h3><p>Save a property you like and it will be waiting for you here.</p><Link to="/buy" className="btn btn-brand">Browse properties <span aria-hidden="true">→</span></Link></div>
                </section>
              </div>
            )}
          </div>
        </>
      )}

      {activeTab === 'enquiries' && (
        <section>
          <div className="dashboard-section-heading"><div><h2>My enquiries</h2><p>Follow up on the properties you’ve reached out about.</p></div></div>
          <div className="dashboard-list">
            {enquiries.length === 0 && <div className="dashboard-list-empty">No enquiries yet. When you contact an owner, your conversations will appear here.</div>}
            {enquiries.map((e) => (
              <div key={e.id} className="dashboard-list-row">
                <span className="dashboard-list-icon" aria-hidden="true">✉</span>
                <div className="dashboard-list-copy">
                  <div className="fw-semibold">{e.property?.title || 'Property enquiry'}</div>
                  <div className="small text-muted">{e.message || 'No message added'} <span aria-hidden="true">·</span> {new Date(e.created_at).toLocaleDateString()}</div>
                </div>
                <span className={`badge ${e.status === 'new' ? 'bg-primary' : 'bg-secondary'}`}>{e.status}</span>
              </div>
            ))}
          </div>
        </section>
      )}

      {activeTab === 'visits' && (
        <section>
          <div className="dashboard-section-heading"><div><h2>My visits</h2><p>All your upcoming property viewings, together.</p></div></div>
          <div className="dashboard-list">
            {visits.length === 0 && <div className="dashboard-list-empty">No visits booked yet. Request a visit from a property page to see it here.</div>}
            {visits.map((v) => (
              <div key={v.id} className="dashboard-list-row">
                <span className="dashboard-list-icon" aria-hidden="true">⌖</span>
                <div className="dashboard-list-copy">
                  <div className="fw-semibold">{v.property?.title || 'Property visit'}</div>
                  <div className="small text-muted">{v.visit_date} <span aria-hidden="true">·</span> {v.slot}</div>
                </div>
                <span className={`badge ${v.status === 'pending' ? 'bg-warning text-dark' : v.status === 'confirmed' ? 'bg-success' : 'bg-secondary'}`}>{v.status}</span>
              </div>
            ))}
          </div>
        </section>
      )}
    </DashboardLayout>
  );
}
