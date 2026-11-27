import { useCallback, useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import api from '../../api/client';
import { useToast } from '../../components/common/Toast';

export default function Notifications() {
  const toast = useToast();
  const [items, setItems] = useState([]);
  const [unreadCount, setUnreadCount] = useState(0);
  const [page, setPage] = useState(1);
  const [lastPage, setLastPage] = useState(1);
  const [loading, setLoading] = useState(true);
  const [loadError, setLoadError] = useState('');

  const load = useCallback(async (targetPage = 1) => {
    try {
      const response = await api.get(`/notifications?page=${targetPage}`);
      setItems(response.data);
      setPage(response.meta.current_page);
      setLastPage(response.meta.last_page);
      setUnreadCount(response.meta.unread_count);
    } catch (error) {
      setLoadError(error.message);
      toast(error.message, 'error');
    } finally {
      setLoading(false);
    }
  }, [toast]);

  useEffect(() => { load(); }, [load]);

  const reload = (targetPage = page) => {
    setLoading(true);
    setLoadError('');
    load(targetPage);
  };

  const markRead = async (id) => {
    try {
      await api.put(`/notifications/${id}/read`);
      setItems((current) => current.map((item) => item.id === id ? { ...item, read_at: new Date().toISOString() } : item));
      setUnreadCount((count) => Math.max(0, count - 1));
      window.dispatchEvent(new Event('notifications:updated'));
    } catch (error) {
      toast(error.message, 'error');
    }
  };

  const markAll = async () => {
    try {
      await api.put('/notifications/read-all');
      const readAt = new Date().toISOString();
      setItems((current) => current.map((item) => ({ ...item, read_at: item.read_at || readAt })));
      setUnreadCount(0);
      window.dispatchEvent(new Event('notifications:updated'));
      toast('All notifications marked as read.', 'success');
    } catch (error) {
      toast(error.message, 'error');
    }
  };

  return (
    <div className="notification-page container py-4 py-lg-5">
      <header className="notification-hero">
        <div className="notification-hero-icon" aria-hidden="true">
          <svg viewBox="0 0 24 24">
            <path d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9" />
            <path d="M10 21h4" />
          </svg>
        </div>
        <div className="notification-hero-copy">
          <span className="notification-eyebrow">YOUR ACTIVITY</span>
          <h1>Notifications</h1>
          <p>Important updates about your properties and enquiries, all in one place.</p>
        </div>
        <div className="notification-unread-summary">
          <strong>{unreadCount}</strong>
          <span>unread</span>
        </div>
      </header>
      <section className="notification-panel" aria-labelledby="notification-list-heading">
        <div className="notification-panel-header">
          <div>
            <h2 id="notification-list-heading">Recent activity</h2>
            <p>{items.length ? `Showing ${items.length} of your latest updates` : 'Updates from your 100Acres account'}</p>
          </div>
          <button
            className="btn notification-mark-all"
            onClick={markAll}
            disabled={unreadCount === 0 || loading}
          >
            Mark all as read
          </button>
        </div>

        {loading ? (
          <div className="notification-message" role="status">Loading your notifications...</div>
        ) : loadError ? (
          <div className="notification-message notification-error" role="alert">
            <p>We could not load your notifications.</p>
            <button className="btn btn-outline-primary btn-sm" onClick={() => reload(page)}>Try again</button>
          </div>
        ) : items.length === 0 ? (
          <div className="notification-empty">
            <span className="notification-empty-icon" aria-hidden="true">✦</span>
            <h3>You're all caught up</h3>
            <p>When there is an update about an enquiry, site visit, or property listing, it will appear here.</p>
            <Link to="/buy" className="btn btn-brand">Explore properties <span aria-hidden="true">→</span></Link>
          </div>
        ) : (
          <div className="notification-list">
            {items.map((notification) => (
              <article key={notification.id} className={`notification-item${notification.read_at ? '' : ' is-unread'}`}>
                <span className={`notification-item-icon ${getNotificationIconClass(notification)}`} aria-hidden="true">
                  {getNotificationIcon(notification)}
                </span>
                <div className="notification-item-content">
                  <div className="notification-item-heading">
                    <h3>{notification.data?.title}</h3>
                    {!notification.read_at && <span className="notification-new-label">NEW</span>}
                  </div>
                  <p>{notification.data?.body}</p>
                  <time dateTime={notification.created_at}>
                    {new Date(notification.created_at).toLocaleString([], { dateStyle: 'medium', timeStyle: 'short' })}
                  </time>
                </div>
                {!notification.read_at && (
                  <button className="notification-mark-read" onClick={() => markRead(notification.id)}>
                    Mark read
                  </button>
                )}
              </article>
            ))}
          </div>
        )}

        {!loading && !loadError && lastPage > 1 && (
          <div className="notification-pagination">
            <button className="btn btn-outline-secondary btn-sm" disabled={page <= 1} onClick={() => reload(page - 1)}>Previous</button>
            <span>Page {page} of {lastPage}</span>
            <button className="btn btn-outline-secondary btn-sm" disabled={page >= lastPage} onClick={() => reload(page + 1)}>Next</button>
          </div>
        )}
      </section>
      <div className="notification-back-link"><Link to="/">← Back to site</Link></div>
    </div>
  );
}

function getNotificationIcon(notification) {
  if (notification.type?.endsWith('NewEnquiryNotification')) return '✉';
  if (notification.type?.endsWith('SiteVisitStatusNotification')) return '◷';
  if (notification.data?.status === 'approved') return '✓';
  return '⌂';
}

function getNotificationIconClass(notification) {
  if (notification.type?.endsWith('NewEnquiryNotification')) return 'is-enquiry';
  if (notification.type?.endsWith('SiteVisitStatusNotification')) return 'is-visit';
  if (notification.data?.status === 'approved') return 'is-approved';
  return 'is-property';
}
