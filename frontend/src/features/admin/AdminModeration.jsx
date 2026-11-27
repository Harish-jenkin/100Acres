import { useCallback, useEffect, useState } from 'react';
import { useSearchParams } from 'react-router-dom';
import api from '../../api/client';
import { useToast } from '../../components/common/Toast';
import { waitForEmailDelivery } from '../../api/emailDelivery';

export default function AdminModeration() {
  const toast = useToast();
  const [searchParams, setSearchParams] = useSearchParams();
  const status = searchParams.get('status') || 'pending';
  const [queue, setQueue] = useState([]);
  const [selected, setSelected] = useState(null);
  const [checked, setChecked] = useState([]);
  const [reason, setReason] = useState('');
  const [busy, setBusy] = useState(false);

  const load = useCallback(() => {
    api.get(`/admin/properties?status=${status}`).then((r) => setQueue(r.data))
      .catch((err) => toast(err.message, 'error'));
    setChecked([]);
    setSelected(null);
  }, [status, toast]);

  useEffect(() => { load(); }, [load]);

  const toggleCheck = (id) => setChecked((c) => (c.includes(id) ? c.filter((x) => x !== id) : [...c, id]));

  const trackEmailDeliveries = (ids, successMessage) => {
    if (!ids.length) return;

    Promise.all(ids.map((id) => waitForEmailDelivery(id)))
      .then((statuses) => {
        const sentCount = statuses.filter((status) => status === 'sent').length;
        if (sentCount === ids.length) toast(successMessage, 'success');
      })
      .catch((err) => toast(err.message, 'error'));
  };

  const bulk = async (action) => {
    if (checked.length === 0) return;
    if (action === 'reject' && !reason.trim()) return alert('Enter a rejection reason first.');
    setBusy(true);
    try {
      const res = await api.post('/admin/properties/bulk-action', { action, property_ids: checked, reason: reason || undefined });
      const emailDeliveryIds = res.data.email_delivery_ids || [];
      if (emailDeliveryIds.length) {
        trackEmailDeliveries(emailDeliveryIds, 'All owner notification emails were sent.');
      } else {
        toast(res.message, 'success');
      }
      load();
    } catch (e) { alert(e.message); } finally { setBusy(false); }
  };

  const approve = async (id) => {
    setBusy(true);
    try {
      const res = await api.post(`/admin/properties/${id}/approve`);
      setSelected(null);
      await load();
      if (res.data.email_delivery_id) {
        trackEmailDeliveries([res.data.email_delivery_id], 'Owner notification email was sent.');
      } else {
        toast(res.message, 'success');
      }
    }
    catch (e) { alert(e.message); } finally { setBusy(false); }
  };

  const reject = async (id) => {
    if (!reason.trim()) return alert('Rejection reason is required.');
    setBusy(true);
    try {
      const res = await api.post(`/admin/properties/${id}/reject`, { reason });
      setSelected(null);
      setReason('');
      await load();
      if (res.data.email_delivery_id) {
        trackEmailDeliveries([res.data.email_delivery_id], 'Owner notification email was sent.');
      } else {
        toast(res.message, 'success');
      }
    }
    catch (e) { alert(e.message); } finally { setBusy(false); }
  };

  return (
    <div>
      <div className="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h4 className="section-title mb-0 text-capitalize">{status.replace(/_/g, ' ')} listings ({queue.length})</h4>
        <select className="form-select form-select-sm w-auto" value={status}
          onChange={(e) => setSearchParams({ status: e.target.value })} aria-label="Filter listings by status">
          {['pending', 'approved', 'rejected', 'changes_requested', 'sold', 'rented', 'inactive', 'draft'].map((value) => (
            <option key={value} value={value}>{value.replace(/_/g, ' ')}</option>
          ))}
        </select>
      </div>
      {status === 'pending' && checked.length > 0 && (
        <div className="d-flex gap-2 align-items-center mb-3">
          <span className="small text-muted">{checked.length} selected</span>
          <button className="btn btn-sm btn-success" disabled={busy} onClick={() => bulk('approve')}>✓ Approve selected</button>
          <button className="btn btn-sm btn-danger" disabled={busy} onClick={() => bulk('reject')}>✕ Reject selected</button>
          <input className="form-control form-control-sm w-auto" placeholder="Rejection reason (for bulk reject)" value={reason} onChange={(e) => setReason(e.target.value)} />
        </div>
      )}
      <div className="row g-4">
        <div className="col-lg-5">
          {queue.length === 0 && <p className="text-muted">Queue is clear. 🎉</p>}
          {queue.map((p) => {
            const coverImage = typeof p.cover_image === 'string' ? p.cover_image : p.cover_image?.url;
            const coverImageUrl = typeof coverImage === 'string' && coverImage
              ? (coverImage.startsWith('http') ? coverImage : `/${coverImage.replace(/^\//, '')}`)
              : null;

            return (
              <div key={p.id} className={`card mb-3 ${selected?.id === p.id ? 'border-primary' : ''}`} role="button" onClick={() => setSelected(p)}>
                <div className="card-body d-flex gap-3">
                  {status === 'pending' && <input type="checkbox" className="mt-2" checked={checked.includes(p.id)}
                    onChange={() => toggleCheck(p.id)} onClick={(e) => e.stopPropagation()} aria-label={`Select ${p.title}`} />}
                  {coverImageUrl
                    ? <img src={coverImageUrl} style={{ width: 90, height: 64, objectFit: 'cover', borderRadius: 6 }} alt="" />
                    : <div className="bg-light d-flex align-items-center justify-content-center" style={{ width: 90, height: 64, borderRadius: 6 }}>—</div>}
                  <div className="flex-grow-1">
                    <div className="fw-semibold small">{p.title}</div>
                    <div className="text-muted small">{p.locality?.name} · ₹{Number(p.price).toLocaleString('en-IN')} · by {p.advertiser?.display_name || p.owner?.name}</div>
                  </div>
                </div>
              </div>
            );
          })}
        </div>
        <div className="col-lg-7">
          {selected ? (
            <div className="card">
              <div className="card-header bg-white fw-semibold">Review: {selected.title}</div>
              <div className="card-body">
                <dl className="row small">
                  <dt className="col-sm-3">Type</dt><dd className="col-sm-9 text-capitalize">{selected.transaction_type} · {selected.category?.name}</dd>
                  <dt className="col-sm-3">Location</dt><dd className="col-sm-9">{selected.locality?.name}, {selected.city?.name}</dd>
                  <dt className="col-sm-3">Price</dt><dd className="col-sm-9">₹{Number(selected.price).toLocaleString('en-IN')}</dd>
                  <dt className="col-sm-3">Advertiser</dt><dd className="col-sm-9">{selected.advertiser?.display_name} ({selected.advertiser?.mobile})</dd>
                  <dt className="col-sm-3">Description</dt><dd className="col-sm-9">{selected.description}</dd>
                </dl>
                {status === 'pending' && <>
                  <textarea className="form-control mb-3" rows={2} placeholder="Rejection reason (required to reject)" value={reason} onChange={(e) => setReason(e.target.value)} />
                  <div className="d-flex gap-2">
                    <button className="btn btn-success" disabled={busy} onClick={() => approve(selected.id)}>✓ Approve & Publish</button>
                    <button className="btn btn-danger" disabled={busy} onClick={() => reject(selected.id)}>✕ Reject</button>
                  </div>
                </>}
              </div>
            </div>
          ) : <p className="text-muted">Select a listing to review.</p>}
        </div>
      </div>
    </div>
  );
}
