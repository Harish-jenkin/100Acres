import { useMemo, useState } from 'react';
import Modal from '../../components/common/Modal';
import { useToast } from '../../components/common/Toast';
import { waitForEmailDelivery } from '../../api/emailDelivery';
import api from '../../api/client';

const SLOTS = [
  { key: 'morning', label: 'Morning', time: '9 AM – 12 PM', icon: '🌅' },
  { key: 'afternoon', label: 'Afternoon', time: '12 PM – 4 PM', icon: '☀️' },
  { key: 'evening', label: 'Evening', time: '4 PM – 7 PM', icon: '🌆' },
];

/** Neat scheduling popup for site visits: date strip + time slots + message. */
export default function VisitModal({ open, onClose, property }) {
  const toast = useToast();
  const today = useMemo(() => new Date(), []);
  const [selectedDate, setSelectedDate] = useState(null);
  const [slot, setSlot] = useState('morning');
  const [message, setMessage] = useState('');
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState(null);

  // Next 14 bookable days (skip today; API requires date > today)
  const days = useMemo(() => {
    const list = [];
    for (let i = 1; i <= 14; i++) {
      const d = new Date(today);
      d.setDate(today.getDate() + i);
      list.push(d);
    }
    return list;
  }, [today]);

  const fmtISO = (d) => {
    const y = d.getFullYear();
    const m = String(d.getMonth() + 1).padStart(2, '0');
    const day = String(d.getDate()).padStart(2, '0');
    return `${y}-${m}-${day}`;
  };

  const reset = () => {
    setSelectedDate(null);
    setSlot('morning');
    setMessage('');
    setError(null);
  };

  const submit = async () => {
    setBusy(true);
    setError(null);
    try {
      const response = await api.post(`/properties/${property.id}/visits`, {
        visit_date: fmtISO(selectedDate),
        slot,
        message: message || undefined,
      });
      waitForEmailDelivery(response.data.email_delivery_id)
        .then((status) => {
          if (status === 'sent') toast('Email notification sent to the advertiser.', 'success');
        })
        .catch((err) => toast(err.message, 'error'));
      reset();
      onClose();
    } catch (err) {
      setError(err.errors ? Object.values(err.errors).flat().join(' ') : err.message);
    } finally {
      setBusy(false);
    }
  };

  return (
    <Modal
      open={open}
      onClose={() => { reset(); onClose(); }}
      title="Schedule a site visit"
      subtitle={property?.title}
      size="md"
    >
      {error && <div className="alert alert-danger py-2 small">{error}</div>}

      {/* Date picker */}
      <label className="form-label small fw-semibold mb-2">Pick a date</label>
      <div className="date-strip">
        {days.map((d) => {
          const iso = fmtISO(d);
          const isSel = selectedDate && fmtISO(selectedDate) === iso;
          return (
            <button
              key={iso}
              type="button"
              className={`date-chip ${isSel ? 'selected' : ''}`}
              onClick={() => setSelectedDate(d)}
            >
              <span className="dow">{d.toLocaleDateString('en-IN', { weekday: 'short' })}</span>
              <span className="dom">{d.getDate()}</span>
              <span className="mon">{d.toLocaleDateString('en-IN', { month: 'short' })}</span>
            </button>
          );
        })}
      </div>

      {/* Time slots */}
      <label className="form-label small fw-semibold mb-2 mt-3">Preferred time</label>
      <div className="row g-2">
        {SLOTS.map((s) => (
          <div className="col-4" key={s.key}>
            <button
              type="button"
              className={`slot-chip w-100 ${slot === s.key ? 'selected' : ''}`}
              onClick={() => setSlot(s.key)}
            >
              <span className="fs-5">{s.icon}</span>
              <span className="fw-semibold d-block" style={{ fontSize: '.8rem' }}>{s.label}</span>
              <span className="text-muted d-block" style={{ fontSize: '.68rem' }}>{s.time}</span>
            </button>
          </div>
        ))}
      </div>

      {/* Message */}
      <label className="form-label small fw-semibold mb-1 mt-3">
        Message <span className="text-muted fw-normal">(optional)</span>
      </label>
      <textarea
        className="form-control"
        rows={2}
        maxLength={1000}
        placeholder="Anything the advertiser should know? e.g. “We're a family of 4, arriving by car.”"
        value={message}
        onChange={(e) => setMessage(e.target.value)}
      />

      {/* Summary + submit */}
      <div className="visit-summary mt-3">
        📅 {selectedDate
          ? selectedDate.toLocaleDateString('en-IN', { weekday: 'long', day: 'numeric', month: 'long' })
          : 'Select a date'}
        {' · '}
        {SLOTS.find((s) => s.key === slot)?.time}
      </div>

      <div className="d-flex justify-content-end gap-2 mt-3">
        <button type="button" className="btn btn-outline-secondary" onClick={() => { reset(); onClose(); }}>
          Cancel
        </button>
        <button type="button" className="btn btn-brand px-4" disabled={!selectedDate || busy} onClick={submit}>
          {busy ? <><span className="spinner-border spinner-border-sm me-1" />Sending…</> : '✓ Request visit'}
        </button>
      </div>
    </Modal>
  );
}
