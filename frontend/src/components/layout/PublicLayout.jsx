import { useCallback, useEffect, useState } from 'react';
import { Link, NavLink, Outlet, useLocation, useNavigate } from 'react-router-dom';
import { useAuth } from '../../features/auth/AuthContext';
import BrandLogo from '../common/BrandLogo';
import WhatsAppFab from '../common/WhatsAppFab';
import api from '../../api/client';
import { useToast } from '../common/Toast';

export default function PublicLayout() {
  const { user, logout, isAdvertiser } = useAuth();
  const toast = useToast();
  const navigate = useNavigate();
  const location = useLocation();
  const [menuOpen, setMenuOpen] = useState(false);
  const [unreadCount, setUnreadCount] = useState(0);

  useEffect(() => {
    setMenuOpen(false);
  }, [location.pathname]);

  const refreshUnreadCount = useCallback(async () => {
    if (!user) return;

    try {
      const response = await api.get('/notifications?per_page=1');
      setUnreadCount(response.meta.unread_count);
    } catch (error) {
      toast(error.message, 'error');
    }
  }, [toast, user]);

  useEffect(() => {
    refreshUnreadCount();
    window.addEventListener('notifications:updated', refreshUnreadCount);
    return () => window.removeEventListener('notifications:updated', refreshUnreadCount);
  }, [location.pathname, refreshUnreadCount]);

  const handleLogout = async () => {
    await logout();
    navigate('/');
  };

  return (
    <div className="d-flex flex-column min-vh-100">
      <nav className="navbar navbar-expand-lg navbar-light bg-white shadow-sm sticky-top classZINdex site-navbar">
        <div className="container">
          <Link className="navbar-brand d-flex align-items-center site-navbar-brand" to="/" aria-label="100 Acres home">
            <BrandLogo />
          </Link>
          <button
            className="navbar-toggler"
            type="button"
            aria-controls="nav"
            aria-expanded={menuOpen}
            aria-label={menuOpen ? 'Close navigation menu' : 'Open navigation menu'}
            onClick={() => setMenuOpen((open) => !open)}
          >
            <span className="navbar-toggler-icon" />
          </button>
          <div className={`collapse navbar-collapse ${menuOpen ? 'show' : ''}`} id="nav">
            <ul className="navbar-nav me-auto mb-2 mb-lg-0 site-primary-nav">
              <li className="nav-item"><NavLink className={({ isActive }) => `nav-link${isActive ? ' active' : ''}`} to="/buy">Buy</NavLink></li>
              <li className="nav-item"><NavLink className={({ isActive }) => `nav-link${isActive ? ' active' : ''}`} to="/rent">Rent</NavLink></li>
              <li className="nav-item"><NavLink className={({ isActive }) => `nav-link${isActive ? ' active' : ''}`} to="/pg">PG</NavLink></li>
              <li className="nav-item"><NavLink className={({ isActive }) => `nav-link${isActive ? ' active' : ''}`} to="/commercial">Commercial</NavLink></li>
            </ul>
            {isAdvertiser && (
              <Link to="/post-property" className="btn btn-outline-primary site-post-button">Post Property</Link>
            )}
            {user ? (
              <>
                <Link
                  to="/notifications"
                  className="site-notification-link"
                  aria-label={`Notifications${unreadCount ? `, ${unreadCount} unread` : ''}`}
                  title={unreadCount ? `${unreadCount} unread notifications` : 'Notifications'}
                >
                  <svg viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9" />
                    <path d="M10 21h4" />
                  </svg>
                  {unreadCount > 0 && <span className="site-notification-badge">{unreadCount > 99 ? '99+' : unreadCount}</span>}
                </Link>
                {user.role === 'admin'
                  ? <Link to="/admin" className="btn btn-brand site-dashboard-button">Admin</Link>
                  : <Link to="/dashboard" className="btn btn-brand site-dashboard-button">Dashboard</Link>}
                <Link to="/profile" className="site-profile-link" title="My profile">
                  <span className="site-profile-avatar" aria-hidden="true">{user.name?.charAt(0).toUpperCase() || 'U'}</span>
                  <span>{user.name.split(' ')[0]}</span>
                </Link>
                <button className="btn btn-link site-logout-button" onClick={handleLogout}>Logout</button>
              </>
            ) : (
              <>
                <Link to="/login" className="btn btn-outline-primary site-login-button">Login</Link>
                <Link to="/register" className="btn btn-brand site-dashboard-button">Sign Up</Link>
              </>
            )}
          </div>
        </div>
      </nav>

      <main className="flex-grow-1">
        <Outlet />
      </main>

      <footer className="site-footer mt-5 py-4">
        <div className="container">
          <div className="row g-4">
            <div className="col-md-4">
              <BrandLogo className="brand-logo--footer mb-2" />
              <p className="small">India's property marketplace — buy, rent and discover PG options across every state and district.</p>
            </div>
            <div className="col-md-2">
              <h6 className="text-white">Explore</h6>
              <ul className="list-unstyled small">
                <li><Link to="/buy">Buy</Link></li>
                <li><Link to="/rent">Rent</Link></li>
                <li><Link to="/pg">PG</Link></li>
                <li><Link to="/commercial">Commercial</Link></li>
              </ul>
            </div>
            <div className="col-md-3">
              <h6 className="text-white">For Advertisers</h6>
              <ul className="list-unstyled small">
                <li><Link to="/post-property">Post a property</Link></li>
                <li><Link to="/plans">Plans & Pricing</Link></li>
                <li><Link to="/register">Create account</Link></li>
              </ul>
            </div>
            <div className="col-md-3">
              <h6 className="text-white">Company</h6>
              <ul className="list-unstyled small">
                <li><Link to="/about">About us</Link></li>
                <li><Link to="/contact">Contact us</Link></li>
                <li><Link to="/terms">Terms &amp; Conditions</Link></li>
                <li><Link to="/privacy">Privacy Policy</Link></li>
              </ul>
            </div>
          </div>
          <hr className="border-secondary" />
          <p className="small mb-0">© {new Date().getFullYear()} 100Acres. All rights reserved.</p>
        </div>
      </footer>

      <WhatsAppFab hideOnMobile />
    </div>
  );
}
