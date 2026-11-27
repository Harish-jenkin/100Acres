import { useEffect, useState } from 'react';
import api from '../../api/client';

const ROLES = ['admin', 'owner', 'agent', 'buyer'];

export default function AdminUsers() {
  const [users, setUsers] = useState([]);
  const [role, setRole] = useState('');
  const [q, setQ] = useState('');
  const [busy, setBusy] = useState(false);

  const load = () => {
    const p = new URLSearchParams();
    if (role) p.set('role', role);
    if (q) p.set('q', q);
    api.get(`/admin/users?${p}`).then((r) => setUsers(r.data));
  };

  useEffect(() => { load(); }, [role, q]);

  const update = async (id, data) => {
    setBusy(true);
    try {
      await api.put(`/admin/users/${id}`, data);
      load();
    } catch (e) { alert(e.message); } finally { setBusy(false); }
  };

  return (
    <div>
      <h4 className="section-title mb-4">User Management</h4>
      <div className="d-flex gap-2 mb-3">
        <select className="form-select w-auto" value={role} onChange={(e) => setRole(e.target.value)}>
          <option value="">All roles</option>
          {ROLES.map((r) => <option key={r} value={r}>{r}</option>)}
        </select>
        <input className="form-control w-auto" placeholder="Search name / email / mobile…" value={q} onChange={(e) => setQ(e.target.value)} />
      </div>
      <div className="table-responsive bg-white rounded border">
        <table className="table align-middle mb-0">
          <thead><tr><th>User</th><th>Role</th><th>Mobile</th><th>Status</th><th>Actions</th></tr></thead>
          <tbody>
            {users.map((u) => (
              <tr key={u.id}>
                <td><div className="fw-semibold">{u.name}</div><div className="text-muted small">{u.email}</div></td>
                <td>
                  <select className="form-select form-select-sm" value={u.role} disabled={busy}
                    onChange={(e) => update(u.id, { role: e.target.value })}>
                    {ROLES.map((r) => <option key={r} value={r}>{r}</option>)}
                  </select>
                </td>
                <td className="small">{u.mobile}</td>
                <td><span className={`badge ${u.is_active ? 'bg-success' : 'bg-secondary'}`}>{u.is_active ? 'active' : 'deactivated'}</span></td>
                <td>
                  <button className="btn btn-sm btn-outline-secondary" disabled={busy}
                    onClick={() => update(u.id, { is_active: !u.is_active })}>
                    {u.is_active ? 'Deactivate' : 'Activate'}
                  </button>
                </td>
              </tr>
            ))}
            {users.length === 0 && <tr><td colSpan={5} className="text-center text-muted py-4">No users found.</td></tr>}
          </tbody>
        </table>
      </div>
    </div>
  );
}
