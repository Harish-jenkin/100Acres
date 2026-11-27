import { useEffect } from 'react';
import { createPortal } from 'react-dom';

/** Center-screen modal (no Bootstrap JS dependency). */
export default function Modal({ open, onClose, title, subtitle, children, size = 'md' }) {
  useEffect(() => {
    if (!open) return;
    const prev = document.body.style.overflow;
    document.body.style.overflow = 'hidden';
    const onKey = (e) => e.key === 'Escape' && onClose?.();
    document.addEventListener('keydown', onKey);
    return () => {
      document.body.style.overflow = prev;
      document.removeEventListener('keydown', onKey);
    };
  }, [open, onClose]);

  if (!open) return null;

  const width = { sm: 380, md: 520, lg: 720 }[size] || 520;

  return createPortal(
    <div className="modal-backdrop" onClick={onClose}>
      <div
        className="modal-panel"
        style={{ maxWidth: width }}
        role="dialog"
        aria-modal="true"
        onClick={(e) => e.stopPropagation()}
      >
        <div className="modal-panel-head">
          <div>
            {title && <h5 className="fw-bold mb-0">{title}</h5>}
            {subtitle && <div className="text-muted" style={{ fontSize: '.8rem' }}>{subtitle}</div>}
          </div>
          <button type="button" className="btn-close" onClick={onClose} aria-label="Close" />
        </div>
        <div className="modal-panel-body">{children}</div>
      </div>
    </div>,
    document.body
  );
}
