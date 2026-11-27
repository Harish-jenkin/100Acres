import { useCallback, useEffect, useState } from 'react';
import api from '../../api/client';

const TABS = ['states', 'categories', 'amenities', 'cities', 'localities'];

export default function AdminMasters() {
  const [tab, setTab] = useState('categories');
  const [rows, setRows] = useState([]);
  const [form, setForm] = useState({ name: '' });
  const [states, setStates] = useState([]);
  const [cities, setCities] = useState([]);
  const [districts, setDistricts] = useState([]);
  const [groups, setGroups] = useState([]);

  useEffect(() => {
    api.get('/states').then((r) => setStates(r.data));
    api.get('/cities').then((r) => setCities(r.data));
    api.get('/groups').then((r) => setGroups(r.data));
  }, []);

  const load = useCallback(() => {
    const p = tab === 'localities' && form.district_id ? `?district_id=${form.district_id}` : '';
    api.get(`/admin/masters/${tab}${p}`).then((r) => {
      const d = r.data[tab] ?? r.data;
      setRows(Array.isArray(d) ? d : d.data ?? []);
    });
  }, [tab, form.district_id]);

  useEffect(() => { load(); }, [load]);

  useEffect(() => {
    if (form.state_id) {
      api.get(`/districts?state_id=${form.state_id}`).then((r) => setDistricts(r.data));
    } else {
      setDistricts([]);
    }
  }, [form.state_id]);

  const create = async (e) => {
    e.preventDefault();
    try {
      const payload = { name: form.name };
      if (tab === 'cities') payload.state_id = form.state_id;
      if (tab === 'localities') {
        payload.city_id = form.city_id;
        payload.district_id = form.district_id;
      }
      if (tab === 'categories') payload.property_group_id = form.property_group_id;
      if (tab === 'amenities') payload.group_tag = form.group_tag || 'all';
      await api.post(`/admin/masters/${tab}`, payload);
      setForm({ name: '' });
      load();
    } catch (err) { alert(err.message); }
  };

  const remove = async (id) => {
    if (!window.confirm('Delete this item?')) return;
    try { await api.delete(`/admin/masters/${tab}/${id}`); load(); }
    catch (err) { alert(err.message); }
  };

  const toggleActive = async (row) => {
    await api.put(`/admin/masters/${tab}/${row.id}`, { is_active: !row.is_active });
    load();
  };

  return (
    <div>
      <h4 className="section-title mb-4">Master Data</h4>
      <ul className="nav nav-pills mb-3">
        {TABS.map((t) => (
          <li className="nav-item" key={t}>
            <button className={`nav-link ${tab === t ? 'bg-brand text-white' : 'text-secondary'}`} onClick={() => { setTab(t); setForm({ name: '' }); }}>
              {t}
            </button>
          </li>
        ))}
      </ul>

      <form className="d-flex gap-2 mb-3" onSubmit={create}>
        <input className="form-control w-auto" placeholder="Name" required value={form.name}
          onChange={(e) => setForm({ ...form, name: e.target.value })} />
        {(tab === 'cities' || tab === 'localities') && (
          <select className="form-select w-auto" required value={form.state_id || ''}
            onChange={(e) => setForm({ ...form, state_id: e.target.value, district_id: '', city_id: '' })}>
            <option value="">State…</option>
            {states.map((state) => <option key={state.id} value={state.id}>{state.name}</option>)}
          </select>
        )}
        {tab === 'localities' && (
          <select className="form-select w-auto" required value={form.city_id || ''}
            onChange={(e) => setForm({ ...form, city_id: e.target.value })}>
            <option value="">City…</option>
            {cities.filter((city) => String(city.state_id) === String(form.state_id)).map((c) => <option key={c.id} value={c.id}>{c.name}</option>)}
          </select>
        )}
        {tab === 'localities' && (
          <select className="form-select w-auto" required value={form.district_id || ''}
            onChange={(e) => setForm({ ...form, district_id: e.target.value })}>
            <option value="">District…</option>
            {districts.map((district) => <option key={district.id} value={district.id}>{district.name}</option>)}
          </select>
        )}
        {tab === 'categories' && (
          <select className="form-select w-auto" required value={form.property_group_id || ''}
            onChange={(e) => setForm({ ...form, property_group_id: e.target.value })}>
            <option value="">Group…</option>
            {groups.map((g) => <option key={g.id} value={g.id}>{g.name}</option>)}
          </select>
        )}
        {tab === 'amenities' && (
          <select className="form-select w-auto" value={form.group_tag || 'all'}
            onChange={(e) => setForm({ ...form, group_tag: e.target.value })}>
            {['all', 'residential', 'commercial', 'pg'].map((t) => <option key={t} value={t}>{t}</option>)}
          </select>
        )}
        <button className="btn btn-brand">Add</button>
      </form>

      {tab === 'localities' && (
        <div className="card mb-3 border-primary">
          <div className="card-body py-3">
            <div className="d-flex flex-wrap justify-content-between align-items-center gap-2">
              <div className="small">
                <span className="fw-semibold">📥 Bulk import localities</span>
                <span className="text-muted ms-2">CSV with header: <code>district_id,name,slug,pincode</code> (slug & pincode optional)</span>
              </div>
              <input type="file" accept=".csv,text/csv" className="form-control w-auto form-control-sm"
                onChange={async (e) => {
                  const file = e.target.files[0];
                  if (!file) return;
                  const fd = new FormData();
                  fd.append('csv', file);
                  try {
                    const res = await api.post('/admin/localities/bulk-import', fd,
                      { headers: { 'Content-Type': 'multipart/form-data' } });
                    window.alert(res.message);
                    load();
                  } catch (err) { alert(err.message); }
                  e.target.value = '';
                }} />
            </div>
          </div>
        </div>
      )}

      <div className="table-responsive bg-white rounded border">
        <table className="table align-middle mb-0">
          <thead><tr><th>ID</th><th>Name</th><th>Slug</th><th>Active</th><th></th></tr></thead>
          <tbody>
            {rows.map((r) => (
              <tr key={r.id}>
                <td>{r.id}</td>
                <td>{r.name}</td>
                <td className="text-muted small">{r.slug}</td>
                <td><span className={`badge ${r.is_active ? 'bg-success' : 'bg-secondary'}`}>{r.is_active ? 'yes' : 'no'}</span></td>
                <td className="text-end">
                  <button className="btn btn-sm btn-outline-secondary me-1" onClick={() => toggleActive(r)}>Toggle</button>
                  <button className="btn btn-sm btn-outline-danger" onClick={() => remove(r.id)}>Delete</button>
                </td>
              </tr>
            ))}
            {rows.length === 0 && <tr><td colSpan={5} className="text-center text-muted py-4">No rows.</td></tr>}
          </tbody>
        </table>
      </div>
    </div>
  );
}
