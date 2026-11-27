import api from './client';

const POLL_INTERVAL_MS = 1500;
const POLL_TIMEOUT_MS = 30000;

export async function waitForEmailDelivery(deliveryId) {
  const deadline = Date.now() + POLL_TIMEOUT_MS;

  while (Date.now() < deadline) {
    const response = await api.get(`/email-deliveries/${deliveryId}`);
    const status = response.data.status;

    if (status === 'sent') return 'sent';
    if (status === 'failed') throw new Error(response.data.message);

    await new Promise((resolve) => setTimeout(resolve, POLL_INTERVAL_MS));
  }

  return 'pending';
}
