import { useEffect, useState } from 'react';
import api from '../../api/client';
import { useToast } from '../../components/common/Toast';
import { waitForEmailDelivery } from '../../api/emailDelivery';

export default function AdminReports() {
  const [reports, setReports] = useState([]);
  const toast = useToast();

  const load = () => api.get('/admin/reports').then((r) => setReports(r.data.reports?.data ?? []));

  useEffect(() => { load(); }, []);

  const act = async (id, status, takedown) => {
    try {
      const response = await api.put(`/admin/reports/${id}`, { status, takedown, reason: takedown ? 'Removed after abuse report.' : undefined });
      if (response.data.email_delivery_id) {
        waitForEmailDelivery(response.data.email_delivery_id)
          .then((deliveryStatus) => {
            if (deliveryStatus === 'sent') toast('Owner notification email was sent.', 'success');
          })
          .catch((err) => toast(err.message, 'error'));
      }
      load();
    } catch (e) { alert(e.message); }
  };

  return (
    <div>
      <h4 className="section-title mb-4">Abuse Reports</h4>
      {reports.length === 0 && <p className="text-muted">No open reports. 🎉</p>}
      <div className="card">
        <div className="card-body">
          {reports.map((r) => (
            <div key={r.id} className="border-bottom py-3 d-flex justify-content-between">
              <div>
                <div className="fw-semibold">#{r.id} · {r.reason}</div>
                <div className="small text-muted">
                  {r.details || '(no details)'} — property: <span className="fw-semibold">{r.property?.title}</span> ({r.property?.status})
                  {r.user ? ` · reported by ${r.user.name}` : ''}
                </div>
              </div>
              <div className="text-end">
                <button className="btn btn-sm btn-outline-danger me-1" onClick={() => act(r.id, 'actioned', true)}>Takedown</button>
                <button className="btn btn-sm btn-outline-secondary" onClick={() => act(r.id, 'dismissed', false)}>Dismiss</button>
              </div>
            </div>
          ))}
        </div>
      </div>
    </div>
  );
}
