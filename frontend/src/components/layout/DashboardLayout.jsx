import { useEffect } from 'react';
import { Link, Outlet, useLocation } from 'react-router-dom';
import { useAuth } from '../../features/auth/AuthContext';
import { useToast } from '../common/Toast';
import { waitForEmailDelivery } from '../../api/emailDelivery';

export default function DashboardLayout({ children, tabs, activeTab }) {
  const { user } = useAuth();
  const location = useLocation();
  const toast = useToast();

  useEffect(() => {
    const { emailDeliveryId, email } = location.state || {};
    if (!emailDeliveryId) return;

    waitForEmailDelivery(emailDeliveryId)
      .then((status) => {
        if (status === 'sent') toast(`Verification email sent to ${email}.`, 'success');
      })
      .catch((err) => toast(err.message, 'error'));
  }, [location.state, toast]);

  return (
    <div className="container dashboard-container py-4 py-lg-5">
      <header className="dashboard-hero mb-4">
        <div>
          <span className="dashboard-eyebrow">YOUR 100ACRES SPACE</span>
          <h1>Dashboard</h1>
          <p>Keep your property journey moving, all in one place.</p>
        </div>
        <div className="dashboard-greeting">
          <span className="dashboard-avatar" aria-hidden="true">{user?.name?.trim().charAt(0).toUpperCase() || 'U'}</span>
          <span><small>Welcome back</small><strong>{user?.name}</strong></span>
        </div>
      </header>
      <ul className="nav dashboard-tabs mb-4" aria-label="Dashboard sections">
        {tabs.map((t) => (
          <li className="nav-item" key={t.key}>
            <Link
              to={t.to}
              aria-current={t.key === activeTab ? 'page' : undefined}
              className={`nav-link ${t.key === activeTab ? 'is-active' : ''}`}
            >
              {t.label}
            </Link>
          </li>
        ))}
      </ul>
      <div className="dashboard-content">{children || <Outlet />}</div>
    </div>
  );
}
