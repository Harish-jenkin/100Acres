import { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import api from '../../api/client';

export default function Notifications() {
  const [items, setItems] = useState([]);
  const [page, setPage] = useState(1);
  const [lastPage, setLastPage] = useState(1);

  const load = (p = 1) => api.get(`/notifications?page=${p}`).then((r) => {
    setItems(r.data); setPage(r.meta.current_page); setLastPage(r.meta.last_page);
  });

  useEffect(() => { load(); }, []);

  const markRead = async (id) => {
    await api.put(`/notifications/${id}/read`);
    load(page);
  };

  const markAll = async () => {
    await api.put('/notifications/read-all');
    load(page);
  };

  return (
    <div className="container py-4" style={{ maxWidth: 760 }}>
      <div className="d-flex justify-content-between mb-3">
        <h4 className="section-title mb-0">Notifications</h4>
        <button className="btn btn-sm btn-outline-primary" onClick={markAll}>Mark all read</button>
      </div>
      {items.length === 0 && <p className="text-muted">No notifications yet.</p>}
      {items.map((n) => (
        <div key={n.id} className={`card mb-2 ${n.read_at ? '' : 'border-primary'}`}>
          <div className="card-body py-2 d-flex justify-content-between align-items-start">
            <div>
              <div className="fw-semibold small">{n.data?.title}</div>
              <div className="small text-muted">{n.data?.body}</div>
              <div className="text-muted" style={{ fontSize: '.72rem' }}>{new Date(n.created_at).toLocaleString()}</div>
            </div>
            {!n.read_at && <button className="btn btn-sm btn-link text-brand" onClick={() => markRead(n.id)}>Mark read</button>}
          </div>
        </div>
      ))}
      {lastPage > 1 && (
        <div className="d-flex justify-content-center gap-2 mt-3">
          <button className="btn btn-sm btn-outline-secondary" disabled={page <= 1} onClick={() => load(page - 1)}>Prev</button>
          <span className="align-self-center small">Page {page} / {lastPage}</span>
          <button className="btn btn-sm btn-outline-secondary" disabled={page >= lastPage} onClick={() => load(page + 1)}>Next</button>
        </div>
      )}
      <div className="text-center mt-3"><Link to="/" className="text-brand">← Back to site</Link></div>
    </div>
  );
}
