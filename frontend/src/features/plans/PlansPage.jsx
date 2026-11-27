import { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import api from '../../api/client';
import { useAuth } from '../auth/AuthContext';

/** Pricing & subscription page (Phase 2). Uses Razorpay Checkout if keys are
 *  configured on the backend; otherwise runs a clearly-labelled mock checkout
 *  for local testing. */
export default function PlansPage() {
  const { user, setUser } = useAuth();
  const [plans, setPlans] = useState([]);
  const [gatewayReady, setGatewayReady] = useState(false);
  const [current, setCurrent] = useState(null);
  const [payments, setPayments] = useState([]);
  const [busyPlan, setBusyPlan] = useState(null);
  const [message, setMessage] = useState(null);
  const [error, setError] = useState(null);

  const isAdvertiser = user && ['owner', 'agent'].includes(user.role);

  const load = () => {
    api.get('/plans').then((r) => { setPlans(r.data.plans); setGatewayReady(r.data.gateway_configured); });
    api.get('/my/subscription').then((r) => {
      setCurrent(r.data.subscription);
      setPayments(r.data.payments);
    }).catch(() => { });
  };

  useEffect(() => { load(); }, []);

  const subscribe = async (plan) => {
    setBusyPlan(plan.slug);
    setError(null);
    try {
      if (Number(plan.price) === 0) {
        await api.post('/subscriptions', { plan_slug: plan.slug });
        setMessage('Free plan activated.');
        load();
        return;
      }

      const res = await api.post('/subscriptions', { plan_slug: plan.slug });
      const order = res.data.order;

      if (gatewayReady && window.Razorpay) {
        // Real Razorpay checkout
        const rz = new window.Razorpay({
          key: order.key_id,
          amount: order.amount,
          currency: order.currency,
          name: '100Acres',
          description: `${plan.name} plan subscription`,
          order_id: order.order_id,
          handler: async (rzs) => {
            await api.post('/subscriptions/confirm', {
              plan_slug: plan.slug,
              order_id: order.order_id,
              payment_id: rzs.razorpay_payment_id,
              signature: rzs.razorpay_signature,
            });
            setMessage(`${plan.name} plan activated!`);
            load();
          },
        });
        rz.open();
      } else {
        // Mock checkout (dev only)
        const ok = window.confirm(
          `DEV MOCK CHECKOUT\n\nPlan: ${plan.name} — ₹${plan.price}\nOrder: ${order.order_id}\n\nConfirm to simulate a successful payment.`
        );
        if (ok) {
          await api.post('/subscriptions/confirm', { plan_slug: plan.slug, order_id: order.order_id });
          setMessage(`${plan.name} plan activated! (mock payment)`);
          load();
        }
      }
    } catch (err) {
      setError(err.message);
    } finally {
      setBusyPlan(null);
    }
  };

  return (
    <div className="container py-4" style={{ maxWidth: 1000 }}>
      <h3 className="section-title">Plans & Pricing</h3>
      <p className="text-muted small">
        Boost your visibility with more listings and featured slots.
        {isAdvertiser ? '' : ' (Plans are for property posters — owners & agents.)'}
      </p>

      {message && <div className="alert alert-success py-2">{message} <Link to="/dashboard/properties" className="text-brand">Go to my listings →</Link></div>}
      {error && <div className="alert alert-danger py-2">{error}</div>}

      {current && (
        <div className="alert alert-info py-2">
          Current plan: <span className="fw-semibold">{current.plan?.name}</span>
          {current.ends_at && <> · valid till {new Date(current.ends_at).toLocaleDateString('en-IN')}</>}
          {' '}· listings used {current.listings_used}/{current.plan?.listing_quota}
        </div>
      )}

      <div className="row g-4 my-3">
        {plans.map((p) => {
          const isCurrent = current?.plan_id === p.id;
          return (
            <div className="col-md-3" key={p.id}>
              <div className={`card h-100 ${p.slug === 'gold' ? 'border-primary shadow' : ''}`}>
                <div className="card-body d-flex flex-column">
                  {p.slug === 'gold' && <span className="badge bg-brand align-self-start mb-2">Most popular</span>}
                  <h5 className="fw-bold mb-0">{p.name}</h5>
                  <div className="display-6 fw-bold my-2">
                    {Number(p.price) === 0 ? 'Free' : `₹${Number(p.price).toLocaleString('en-IN')}`}
                  </div>
                  {Number(p.price) !== 0 && <div className="text-muted small mb-2">per {p.validity_days} days</div>}
                  <ul className="list-unstyled small mb-3">
                    <li>✔ {p.listing_quota} active listings</li>
                    <li>✔ {p.featured_quota} featured slot{p.featured_quota === 1 ? '' : 's'}</li>
                    <li>✔ {p.validity_days} day validity</li>
                    <li>✔ Email support</li>
                  </ul>
                  <button
                    className={`btn mt-auto ${isCurrent ? 'btn-outline-secondary' : 'btn-brand'}`}
                    disabled={isCurrent || busyPlan === p.slug || !isAdvertiser}
                    onClick={() => subscribe(p)}
                  >
                    {isCurrent ? '✓ Current plan' : busyPlan === p.slug ? 'Processing…' : Number(p.price) === 0 ? 'Activate Free' : 'Subscribe'}
                  </button>
                </div>
              </div>
            </div>
          );
        })}
      </div>

      {!gatewayReady && (
        <div className="alert alert-light border small">
          ℹ️ Razorpay keys are not configured — payments run in <span className="fw-semibold">mock mode</span> for local testing.
          Add <code>RAZORPAY_KEY_ID</code> / <code>RAZORPAY_KEY_SECRET</code> to <code>backend/.env</code> to enable live checkout.
        </div>
      )}

      {payments.length > 0 && (
        <>
          <h5 className="section-title mt-5 mb-3">Payment history</h5>
          <div className="table-responsive bg-white rounded border">
            <table className="table align-middle mb-0">
              <thead><tr><th>Ref</th><th>Amount</th><th>Status</th><th>Date</th></tr></thead>
              <tbody>
                {payments.map((pay) => (
                  <tr key={pay.id}>
                    <td className="small">{pay.gateway_ref}</td>
                    <td>₹{Number(pay.amount).toLocaleString('en-IN')}</td>
                    <td><span className={`badge ${pay.status === 'paid' ? 'bg-success' : 'bg-secondary'}`}>{pay.status}</span></td>
                    <td className="small">{pay.paid_at ? new Date(pay.paid_at).toLocaleString('en-IN') : '—'}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </>
      )}
    </div>
  );
}
