import { useEffect, useState } from 'react';
import api from '../../api/client';
import { useAuth } from '../auth/AuthContext';

export default function Profile() {
  const { user, setUser } = useAuth();
  const [form, setForm] = useState(null);
  const [pw, setPw] = useState({ current_password: '', password: '', password_confirmation: '' });
  const [otpSent, setOtpSent] = useState(false);
  const [otp, setOtp] = useState('');
  const [message, setMessage] = useState(null);
  const [error, setError] = useState(null);
  const [busy, setBusy] = useState(false);

  useEffect(() => {
    api.get('/profile').then((r) => {
      const u = r.data.user;
      setForm({
        name: u.name || '', email: u.email || '', mobile: u.mobile || '',
        about: u.about || '', organization_name: u.organization_name || '',
        rera_id: u.rera_id || '', city_id: u.city?.id || '', contact_display_name: u.contact_display_name || '',
        show_contact_publicly: u.show_contact_publicly,
      });
    });
  }, []);

  if (!form) return <div className="container py-5 text-center">Loading…</div>;

  const set = (k, v) => setForm((f) => ({ ...f, [k]: v }));

  const save = async (e) => {
    e.preventDefault();
    setBusy(true); setError(null); setMessage(null);
    try {
      const res = await api.put('/profile', form);
      setUser(res.data.user);
      localStorage.setItem('user', JSON.stringify(res.data.user));
      setMessage('Profile updated.');
    } catch (err) {
      setError(err.errors ? Object.values(err.errors).flat().join(' ') : err.message);
    } finally { setBusy(false); }
  };

  const changePw = async (e) => {
    e.preventDefault();
    setBusy(true); setError(null); setMessage(null);
    try {
      await api.put('/profile/password', pw);
      setMessage('Password changed.');
      setPw({ current_password: '', password: '', password_confirmation: '' });
    } catch (err) {
      setError(err.errors ? Object.values(err.errors).flat().join(' ') : err.message);
    } finally { setBusy(false); }
  };

  const revokeSessions = async () => {
    if (!window.confirm('Log out from all devices?')) return;
    await api.delete('/profile/sessions');
    localStorage.removeItem('token'); localStorage.removeItem('user');
    window.location.href = '/login';
  };

  return (
    <div className="container py-4" style={{ maxWidth: 720 }}>
      <h3 className="section-title mb-4">My Profile</h3>
      {message && <div className="alert alert-success py-2">{message}</div>}
      {error && <div className="alert alert-danger py-2">{error}</div>}

      <form onSubmit={save} className="card mb-4">
        <div className="card-body">
          <div className="row g-3">
            <div className="col-md-6">
              <label className="form-label small fw-semibold">Full name</label>
              <input className="form-control" value={form.name} onChange={(e) => set('name', e.target.value)} />
            </div>
            <div className="col-md-6">
              <label className="form-label small fw-semibold">Email</label>
              <input className="form-control" value={form.email} disabled />
            </div>
            <div className="col-md-6">
              <label className="form-label small fw-semibold">Mobile</label>
              <input className="form-control" value={form.mobile} onChange={(e) => set('mobile', e.target.value)} />
            </div>
            {['owner', 'agent'].includes(user?.role) && (
              <>
                <div className="col-md-6">
                  <label className="form-label small fw-semibold">Contact display name</label>
                  <input className="form-control" value={form.contact_display_name} onChange={(e) => set('contact_display_name', e.target.value)} />
                </div>
                <div className="col-md-6">
                  <label className="form-label small fw-semibold">Organization</label>
                  <input className="form-control" value={form.organization_name} onChange={(e) => set('organization_name', e.target.value)} />
                </div>
                <div className="col-md-6">
                  <label className="form-label small fw-semibold">RERA ID</label>
                  <input className="form-control" value={form.rera_id} onChange={(e) => set('rera_id', e.target.value)} />
                </div>
                <div className="col-md-6 d-flex align-items-end">
                  <div className="form-check">
                    <input type="checkbox" className="form-check-input" id="scp" checked={form.show_contact_publicly}
                      onChange={(e) => set('show_contact_publicly', e.target.checked)} />
                    <label className="form-check-label small" htmlFor="scp">Show my contact publicly on listings</label>
                  </div>
                </div>
              </>
            )}
            <div className="col-12">
              <label className="form-label small fw-semibold">About</label>
              <textarea className="form-control" rows={3} value={form.about} onChange={(e) => set('about', e.target.value)} />
            </div>
          </div>
          <button className="btn btn-brand mt-3" disabled={busy}>Save changes</button>
        </div>
      </form>

      <form onSubmit={changePw} className="card mb-4">
        <div className="card-body">
          <h5 className="fw-semibold mb-3">Change password</h5>
          <div className="row g-3">
            <div className="col-md-4">
              <input type="password" className="form-control" placeholder="Current password" required value={pw.current_password} onChange={(e) => setPw({ ...pw, current_password: e.target.value })} />
            </div>
            <div className="col-md-4">
              <input type="password" className="form-control" placeholder="New password" required minLength={8} value={pw.password} onChange={(e) => setPw({ ...pw, password: e.target.value })} />
            </div>
            <div className="col-md-4">
              <input type="password" className="form-control" placeholder="Confirm new password" required value={pw.password_confirmation} onChange={(e) => setPw({ ...pw, password_confirmation: e.target.value })} />
            </div>
          </div>
          <div className="d-flex gap-2 mt-3">
            <button className="btn btn-outline-primary" disabled={busy}>Update password</button>
            <button type="button" className="btn btn-outline-danger" onClick={revokeSessions}>Log out all devices</button>
          </div>
        </div>
      </form>

      {/* Mobile OTP verification */}
      {user && !user.mobile_verified && (
        <div className="card mb-4 border-warning">
          <div className="card-body">
            <h5 className="fw-semibold mb-2">📱 Verify your mobile number</h5>
            <p className="text-muted small">Verified numbers build buyer trust and are required for some features.</p>
            <div className="d-flex gap-2">
              <button type="button" className="btn btn-outline-primary btn-sm" onClick={async () => {
                try {
                  await api.post('/auth/mobile/send-otp', { mobile: form.mobile });
                  setOtpSent(true);
                } catch (err) { setError(err.message); }
              }}>Send OTP</button>
              {otpSent && (
                <>
                  <input className="form-control form-control-sm" style={{ width: 140 }} placeholder="6-digit OTP" inputMode="numeric"
                    value={otp} onChange={(e) => setOtp(e.target.value.replace(/\D/g, '').slice(0, 6))} />
                  <button type="button" className="btn btn-brand btn-sm" disabled={otp.length !== 6} onClick={async () => {
                    try {
                      await api.post('/auth/mobile/verify', { mobile: form.mobile, otp });
                      setMessage('Mobile verified successfully!');
                      const res = await api.get('/auth/me');
                      setUser(res.data.user);
                      localStorage.setItem('user', JSON.stringify(res.data.user));
                      setOtpSent(false);
                      setOtp('');
                    } catch (err) { setError(err.errors?.otp?.[0] || err.message); }
                  }}>Verify</button>
                </>
              )}
            </div>
            <p className="text-muted mt-2 mb-0" style={{ fontSize: '.72rem' }}>Dev mode: the OTP is written to the backend log (storage/logs/laravel.log).</p>
          </div>
        </div>
      )}
    </div>
  );
}
