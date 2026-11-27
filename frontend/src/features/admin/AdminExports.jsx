import { API_URL } from '../../api/client';

export default function AdminExports() {
  const download = (type) => {
    // Use fetch with token, then save blob (axios would need extra config)
    fetch(`${API_URL}/api/v1/admin/exports/${type}`, {
      headers: { Authorization: `Bearer ${localStorage.getItem('token')}` },
    })
      .then((r) => { if (!r.ok) throw new Error('Export failed'); return r.blob(); })
      .then((blob) => {
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = `100acres_${type}.csv`;
        a.click();
        URL.revokeObjectURL(url);
      })
      .catch((e) => alert(e.message));
  };

  return (
    <div>
      <h4 className="section-title mb-4">CSV Exports</h4>
      <div className="row g-3">
        {[['listings', 'All property listings'], ['users', 'All registered users'], ['enquiries', 'All customer enquiries']].map(([type, label]) => (
          <div className="col-md-4" key={type}>
            <div className="stat-card h-100 d-flex flex-column">
              <div className="fw-semibold mb-2 text-capitalize">{label}</div>
              <button className="btn btn-brand mt-auto" onClick={() => download(type)}>📥 Download {type}.csv</button>
            </div>
          </div>
        ))}
      </div>
    </div>
  );
}
