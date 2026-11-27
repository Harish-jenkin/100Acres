import { NavLink, Outlet } from 'react-router-dom';
import { useAuth } from '../../features/auth/AuthContext';
import BrandLogo from '../common/BrandLogo';

export default function AdminLayout() {
  const { user } = useAuth();

  return (
    <div className="row g-4 py-3">
      <aside className="col-lg-3">
        <div className="bg-dark text-white p-3 rounded-3 sticky-top" style={{ top: 84 }}>
          <BrandLogo className="brand-logo--admin mb-3" />
          <ul className="nav flex-column">
            <li className="nav-item mb-1">
              <NavLink to="/admin" end className={({ isActive }) => `nav-link text-white ${isActive ? 'bg-brand' : ''}`}>📊 Overview</NavLink>
            </li>
            <li className="nav-item mb-1">
              <NavLink to="/admin/moderation" className={({ isActive }) => `nav-link text-white ${isActive ? 'bg-brand' : ''}`}>🗂 Moderation</NavLink>
            </li>
            <li className="nav-item mb-1">
              <NavLink to="/admin/users" className={({ isActive }) => `nav-link text-white ${isActive ? 'bg-brand' : ''}`}>👥 Users</NavLink>
            </li>
            <li className="nav-item mb-1">
              <NavLink to="/admin/masters" className={({ isActive }) => `nav-link text-white ${isActive ? 'bg-brand' : ''}`}>🧩 Masters</NavLink>
            </li>
            <li className="nav-item mb-1">
              <NavLink to="/admin/reports" className={({ isActive }) => `nav-link text-white ${isActive ? 'bg-brand' : ''}`}>🚩 Reports</NavLink>
            </li>
            <li className="nav-item mb-1">
              <NavLink to="/admin/exports" className={({ isActive }) => `nav-link text-white ${isActive ? 'bg-brand' : ''}`}>📥 Exports</NavLink>
            </li>
            <li className="nav-item">
              <NavLink to="/" className="nav-link text-white">← Back to site</NavLink>
            </li>
          </ul>
        </div>
      </aside>
      <main className="col-lg-9">
        <p className="text-muted small">Signed in as {user?.name} (admin)</p>
        <Outlet />
      </main>
    </div>
  );
}
