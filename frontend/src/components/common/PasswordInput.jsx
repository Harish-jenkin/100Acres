import { useState } from 'react';

export default function PasswordInput({ className = 'form-control', ...props }) {
  const [visible, setVisible] = useState(false);

  return (
    <div className="password-input input-group">
      <input
        {...props}
        type={visible ? 'text' : 'password'}
        className={className}
        aria-describedby={props['aria-describedby']}
      />
      <button
        type="button"
        className="btn btn-outline-secondary password-toggle"
        onClick={() => setVisible((current) => !current)}
        aria-label={visible ? 'Hide password' : 'Show password'}
        aria-pressed={visible}
        title={visible ? 'Hide password' : 'Show password'}
      >
        {visible ? (
          <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true">
            <path d="M3 3l18 18M10.6 10.7a2 2 0 002.7 2.7M9.9 4.2A10.8 10.8 0 0112 4c5.5 0 9.5 5.5 9.5 8a9 9 0 01-2.1 3.3M6.2 6.2A11.5 11.5 0 002.5 12c0 2.5 4 8 9.5 8a9.7 9.7 0 004.2-1" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round"/>
          </svg>
        ) : (
          <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true">
            <path d="M2.5 12c0-2.5 4-8 9.5-8s9.5 5.5 9.5 8-4 8-9.5 8-9.5-5.5-9.5-8z" fill="none" stroke="currentColor" strokeWidth="1.8"/>
            <circle cx="12" cy="12" r="3" fill="none" stroke="currentColor" strokeWidth="1.8"/>
          </svg>
        )}
      </button>
    </div>
  );
}
