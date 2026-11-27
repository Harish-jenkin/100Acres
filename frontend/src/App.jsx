import { BrowserRouter, Routes, Route, Navigate, useLocation } from 'react-router-dom';
import { AuthProvider, useAuth } from './features/auth/AuthContext';
import { ToastProvider } from './components/common/Toast';
import PublicLayout from './components/layout/PublicLayout';
import AdminLayout from './components/layout/AdminLayout';
import Home from './features/home/Home';
import Login from './features/auth/Login';
import Register from './features/auth/Register';
import SearchResults from './features/search/SearchResults';
import PropertyDetails from './features/property/PropertyDetails';
import PostProperty from './features/post-property/PostProperty';
import OwnerDashboard from './features/dashboards/OwnerDashboard';
import BuyerDashboard from './features/dashboards/BuyerDashboard';
import AdminDashboard from './features/admin/AdminDashboard';
import AdminModeration from './features/admin/AdminModeration';
import AdminUsers from './features/admin/AdminUsers';
import AdminMasters from './features/admin/AdminMasters';
import AdminReports from './features/admin/AdminReports';
import AdminExports from './features/admin/AdminExports';
import Notifications from './features/notifications/Notifications';
import Profile from './features/profile/Profile';
import PlansPage from './features/plans/PlansPage';
import PlaceLanding from './features/search/PlaceLanding';
import About from './features/pages/About';
import Contact from './features/pages/Contact';
import Privacy from './features/pages/Privacy';
import Terms from './features/pages/Terms';

function RequireAuth({ children, roles }) {
  const { user, loading } = useAuth();
  const location = useLocation();
  if (loading) return <div className="p-5 text-center">Loading…</div>;
  if (!user) return <Navigate to="/login" state={{ from: location }} replace />;
  if (roles && !roles.includes(user.role)) return <Navigate to="/" replace />;
  return children;
}

function DashboardRouter() {
  const { user } = useAuth();
  if (user.role === 'admin') return <Navigate to="/admin" replace />;
  return user.role === 'buyer' ? <BuyerDashboard /> : <OwnerDashboard />;
}

export default function App() {
  return (
    <AuthProvider>
      <ToastProvider>
      <BrowserRouter>
        {/* Every page shares the site header & footer */}
        <Routes>
          <Route element={<PublicLayout />}>
            <Route path="/" element={<Home />} />
            <Route path="/:intent" element={<SearchResults />} />
            <Route path="/property/:citySlug/:slugAndId" element={<PropertyDetails />} />
            <Route path="/in/:stateSlug/:districtSlug" element={<PlaceLanding />} />
            <Route path="/login" element={<Login />} />
            <Route path="/register" element={<Register />} />
            <Route path="/post-property" element={
              <RequireAuth roles={['owner', 'agent', 'admin']}><PostProperty /></RequireAuth>
            } />
            <Route path="/notifications" element={<RequireAuth><Notifications /></RequireAuth>} />
            <Route path="/profile" element={<RequireAuth><Profile /></RequireAuth>} />

            {/* Dashboards */}
            <Route path="/dashboard" element={<RequireAuth><DashboardRouter /></RequireAuth>} />
            <Route path="/dashboard/properties" element={<RequireAuth roles={['owner', 'agent']}><OwnerDashboard tab="properties" /></RequireAuth>} />
            <Route path="/dashboard/properties/:id/edit" element={<RequireAuth roles={['owner', 'agent']}><PostProperty /></RequireAuth>} />
            <Route path="/dashboard/saved" element={<RequireAuth><BuyerDashboard tab="saved" /></RequireAuth>} />

            {/* Admin (sidebar lives inside; header/footer shared) */}
            <Route path="/admin" element={<RequireAuth roles={['admin']}><AdminLayout /></RequireAuth>}>
              <Route index element={<AdminDashboard />} />
              <Route path="moderation" element={<AdminModeration />} />
              <Route path="users" element={<AdminUsers />} />
              <Route path="masters" element={<AdminMasters />} />
              <Route path="reports" element={<AdminReports />} />
              <Route path="exports" element={<AdminExports />} />
            </Route>

            {/* Static pages */}
            <Route path="/about" element={<About />} />
            <Route path="/contact" element={<Contact />} />
            <Route path="/privacy" element={<Privacy />} />
            <Route path="/terms" element={<Terms />} />

            {/* Phase 2: subscription plans & payments */}
            <Route path="/plans" element={<RequireAuth><PlansPage /></RequireAuth>} />
            <Route path="*" element={<Navigate to="/" replace />} />
          </Route>
        </Routes>
      </BrowserRouter>
      </ToastProvider>
    </AuthProvider>
  );
}
