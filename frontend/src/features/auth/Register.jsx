import { useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import { useAuth } from './AuthContext';
import PasswordInput from '../../components/common/PasswordInput';

const ROLES = [
  { value: 'buyer', label: 'Buyer / Tenant', hint: 'Search & contact properties' },
  { value: 'owner', label: 'Property Owner', hint: 'List your own property' },
  { value: 'agent', label: 'Real Estate Agent', hint: 'List on behalf of clients' },
];

export default function Register() {
  const { register } = useAuth();
  const navigate = useNavigate();
  const [form, setForm] = useState({
    name: '', email: '', mobile: '', password: '', password_confirmation: '',
    role: 'buyer', organization_name: '', terms: false,
  });
  const [error, setError] = useState(null);
  const [fieldErrors, setFieldErrors] = useState({});
  const [busy, setBusy] = useState(false);

  const set = (k, v) => setForm((f) => ({ ...f, [k]: v }));

  const submit = async (e) => {
    e.preventDefault();
    setBusy(true);
    setError(null);
    setFieldErrors({});
    try {
      const result = await register(form);
      navigate('/dashboard', {
        state: { emailDeliveryId: result.email_delivery_id, email: result.email },
      });
    } catch (err) {
      setError(err.message);
      setFieldErrors(err.errors || {});
    } finally {
      setBusy(false);
    }
  };

  return (
    <div className="container py-5" style={{ maxWidth: 520 }}>
      <div className="card shadow-sm">
        <div className="card-body p-4">
          <h4 className="section-title mb-3 text-center">Create your account</h4>
          {error && <div className="alert alert-danger py-2 small">{error}</div>}
          <form onSubmit={submit}>
            <div className="row g-3 mb-3">
              {ROLES.map((r) => (
                <div className="col-4" key={r.value}>
                  <div className={`tile ${form.role === r.value ? 'border-primary' : ''}`} role="button" onClick={() => set('role', r.value)}>
                    <div className="fw-semibold small">{r.label}</div>
                    <div className="text-muted" style={{ fontSize: '.72rem' }}>{r.hint}</div>
                  </div>
                </div>
              ))}
            </div>
            <div className="mb-2">
              <label className="form-label small fw-semibold">Full name</label>
              <input className="form-control" required value={form.name} onChange={(e) => set('name', e.target.value)} />
              {fieldErrors.name && <div className="text-danger small">{fieldErrors.name[0]}</div>}
            </div>
            <div className="row">
              <div className="col-md-6 mb-2">
                <label className="form-label small fw-semibold">Email</label>
                <input type="email" className="form-control" required value={form.email} onChange={(e) => set('email', e.target.value)} />
                {fieldErrors.email && <div className="text-danger small">{fieldErrors.email[0]}</div>}
              </div>
              <div className="col-md-6 mb-2">
                <label className="form-label small fw-semibold">Mobile</label>
                <input className="form-control" required pattern="[6-9][0-9]{9}" placeholder="10-digit mobile" value={form.mobile} onChange={(e) => set('mobile', e.target.value)} />
                {fieldErrors.mobile && <div className="text-danger small">{fieldErrors.mobile[0]}</div>}
              </div>
            </div>
            {form.role === 'agent' && (
              <div className="mb-2">
                <label className="form-label small fw-semibold">Agency / Organization name</label>
                <input className="form-control" required value={form.organization_name} onChange={(e) => set('organization_name', e.target.value)} />
              </div>
            )}
            <div className="row">
              <div className="col-md-6 mb-2">
                <label className="form-label small fw-semibold">Password</label>
                <PasswordInput required minLength={8} value={form.password} onChange={(e) => set('password', e.target.value)} />
              </div>
              <div className="col-md-6 mb-2">
                <label className="form-label small fw-semibold">Confirm password</label>
                <PasswordInput required value={form.password_confirmation} onChange={(e) => set('password_confirmation', e.target.value)} />
              </div>
            </div>
            <div className="form-check mb-3">
              <input type="checkbox" className="form-check-input" id="terms" required checked={form.terms} onChange={(e) => set('terms', e.target.checked)} />
              <label className="form-check-label small" htmlFor="terms">I agree to the Terms & Privacy Policy</label>
            </div>
            <button className="btn btn-brand w-100" disabled={busy}>{busy ? 'Creating…' : 'Create Account'}</button>
          </form>
          <p className="text-center small mt-3 mb-0">
            Already registered? <Link to="/login" className="text-brand fw-semibold">Login</Link>
          </p>
        </div>
      </div>
    </div>
  );
}
