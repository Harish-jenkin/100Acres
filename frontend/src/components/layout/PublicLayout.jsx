import { Link, NavLink, Outlet, useNavigate } from 'react-router-dom';
import { useAuth } from '../../features/auth/AuthContext';
import BrandLogo from '../common/BrandLogo';

export default function PublicLayout() {
  const { user, logout, isAdvertiser } = useAuth();
  const navigate = useNavigate();

  const handleLogout = async () => {
    await logout();
    navigate('/');
  };

  return (
    <div className="d-flex flex-column min-vh-100">
      <nav className="navbar navbar-expand-lg navbar-light bg-white shadow-sm sticky-top classZINdex">
        <div className="container">
          <Link className="navbar-brand d-flex align-items-center" to="/" aria-label="100 Acres home">
            <BrandLogo />
          </Link>
          <button className="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav">
            <span className="navbar-toggler-icon" />
          </button>
          <div className="collapse navbar-collapse" id="nav">
            <ul className="navbar-nav me-auto mb-2 mb-lg-0">
              <li className="nav-item"><NavLink className="nav-link" to="/buy">Buy</NavLink></li>
              <li className="nav-item"><NavLink className="nav-link" to="/rent">Rent</NavLink></li>
              <li className="nav-item"><NavLink className="nav-link" to="/pg">PG</NavLink></li>
              <li className="nav-item"><NavLink className="nav-link" to="/commercial">Commercial</NavLink></li>
            </ul>
            {isAdvertiser && (
              <Link to="/post-property" className="btn btn-outline-primary me-2">Post Property</Link>
            )}
            {user ? (
              <>
                <Link to="/notifications" className="btn btn-link text-secondary me-1">🔔</Link>
                {user.role === 'admin'
                  ? <Link to="/admin" className="btn btn-brand me-2">Admin</Link>
                  : <Link to="/dashboard" className="btn btn-brand me-2">Dashboard</Link>}
                <Link to="/profile" className="btn btn-link text-secondary me-1" title="My profile">👤 {user.name.split(' ')[0]}</Link>
                <button className="btn btn-link text-secondary" onClick={handleLogout}>Logout</button>
              </>
            ) : (
              <>
                <Link to="/login" className="btn btn-outline-primary me-2">Login</Link>
                <Link to="/register" className="btn btn-brand">Sign Up</Link>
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
                <li><a href="/about">About</a></li>
                <li><a href="/terms">Terms</a></li>
                <li><a href="/privacy">Privacy</a></li>
              </ul>
            </div>
          </div>
          <hr className="border-secondary" />
          <p className="small mb-0">© {new Date().getFullYear()} 100Acres. All rights reserved.</p>
        </div>
      </footer>
    </div>
  );
}
