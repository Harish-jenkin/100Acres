import { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import api from '../../api/client';

const CARDS = [
  { key: 'pending_properties', label: 'Pending moderation', to: '/admin/moderation', icon: '⏳', accent: '#f59e0b', soft: '#fef3c7' },
  { key: 'approved_properties', label: 'Approved listings', to: '/admin/moderation?status=approved', icon: '✅', accent: '#16a34a', soft: '#dcfce7' },
  { key: 'rejected_properties', label: 'Rejected listings', to: '/admin/moderation?status=rejected', icon: '⛔', accent: '#dc2626', soft: '#fee2e2' },
  { key: 'total_users', label: 'Total users', to: '/admin/users', icon: '👥', accent: '#0b5ed7', soft: '#e7f0ff' },
  { key: 'total_views', label: 'Total views', icon: '👁', accent: '#0891b2', soft: '#cffafe' },
  { key: 'total_enquiries', label: 'Enquiries', icon: '💬', accent: '#7c3aed', soft: '#ede9fe' },
];

const ROLE_ICONS = { admin: '🛡', owner: '🏠', agent: '💼', buyer: '🛒' };

export default function AdminDashboard() {
  const [stats, setStats] = useState(null);
  useEffect(() => { api.get('/admin/stats').then((r) => setStats(r.data.stats)); }, []);

  const pending = stats?.pending_properties ?? 0;

  return (
    <div>
      {/* Hero banner */}
      <div className="dash-hero d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
          <h4 className="fw-bold mb-1">Admin Overview</h4>
          <div className="small small-soft">
            {stats ? (
              pending > 0
                ? <>🔔 <strong>{pending}</strong> listing{pending === 1 ? '' : 's'} waiting for your review</>
                : <>🎉 All caught up — nothing pending in moderation</>
            ) : 'Loading dashboard…'}
          </div>
        </div>
        <Link to="/admin/moderation" className="btn btn-light fw-semibold">Open Moderation Queue</Link>
      </div>

      {/* Stat cards */}
      <div className="row g-3">
        {CARDS.map((c) => (
          <div className="col-sm-6 col-lg-4" key={c.key}>
            {c.to ? <Link to={c.to} className="stat-card text-body">
              <span className="stat-strip" style={{ background: c.accent }} />
              <span className="stat-icon" style={{ background: c.soft }}>{c.icon}</span>
              <div className="stat-value">{stats ? (stats[c.key] ?? 0) : '—'}</div>
              <div className="stat-label">{c.label}</div>
            </Link> : <div className="stat-card text-body">
              <span className="stat-strip" style={{ background: c.accent }} />
              <span className="stat-icon" style={{ background: c.soft }}>{c.icon}</span>
              <div className="stat-value">{stats ? (stats[c.key] ?? 0) : '—'}</div>
              <div className="stat-label">{c.label}</div>
            </div>}
          </div>
        ))}
      </div>

      {/* Users by role */}
      {stats?.users_by_role && (
        <div className="dash-panel mt-4">
          <div className="dash-panel-header">Users by role</div>
          <div className="card-body d-flex flex-wrap gap-3 p-3">
            {Object.entries(stats.users_by_role).map(([role, count]) => (
              <div className="role-chip" key={role}>
                <span style={{ fontSize: '1.1rem' }}>{ROLE_ICONS[role] || '👤'}</span>
                <span className="role-count">{count}</span>
                <span className="role-name">{role}s</span>
              </div>
            ))}
          </div>
        </div>
      )}
    </div>
  );
}
