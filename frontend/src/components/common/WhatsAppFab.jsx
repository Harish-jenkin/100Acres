/**
 * Floating WhatsApp chat button, pinned bottom-right on every page.
 * Renders only on screens ≥ 768px if hideOnMobile (default) to avoid
 * covering bottom navigation on small devices.
 */
const PHONE = '919999999999'; // international format, no '+'
const MESSAGE = encodeURIComponent("Hi 100Acres! I'd like to know more about your services.");

export default function WhatsAppFab({ hideOnMobile = false }) {
  return (
    <a
      className={`wa-fab ${hideOnMobile ? ' d-md-flex' : ''}`}
      href={`https://wa.me/${PHONE}?text=${MESSAGE}`}
      target="_blank"
      rel="noopener noreferrer"
      aria-label="Chat with 100Acres on WhatsApp"
      title="Chat with us on WhatsApp"
    >
      {/* Official WhatsApp glyph */}
      <svg viewBox="0 0 32 32" width="30" height="30" fill="currentColor" aria-hidden="true">
        <path d="M16.002 3.2c-7.06 0-12.8 5.738-12.8 12.797 0 2.256.59 4.465 1.712 6.41L3.2 28.8l6.566-1.723a12.77 12.77 0 0 0 6.235 1.592h.001c7.059 0 12.798-5.739 12.798-12.798S23.06 3.2 16.002 3.2Zm0 23.272h-.001a10.6 10.6 0 0 1-5.404-1.477l-.388-.23-3.897 1.022 1.04-3.797-.253-.393a10.6 10.6 0 0 1-1.628-5.66c0-5.868 4.774-10.638 10.646-10.638 2.842 0 5.512 1.108 7.52 3.121a10.56 10.56 0 0 1 3.118 7.522c-.003 5.87-4.777 10.63-10.753 10.53Zm5.832-7.962c-.32-.16-1.89-.932-2.182-1.039-.292-.107-.504-.16-.716.16-.212.318-.823 1.038-1.009 1.25-.185.211-.371.238-.69.08a8.74 8.74 0 0 1-2.569-1.585 9.7 9.7 0 0 1-1.777-2.21c-.185-.318-.02-.49.14-.649.143-.142.318-.371.478-.557.159-.185.212-.318.318-.53.106-.212.053-.397-.027-.557-.08-.16-.716-1.726-.981-2.364-.258-.62-.52-.536-.716-.546l-.61-.01a1.17 1.17 0 0 0-.85.398c-.291.318-1.114 1.09-1.114 2.658s1.14 3.083 1.3 3.296c.159.211 2.246 3.43 5.44 4.812.76.328 1.353.524 1.815.67.763.243 1.457.209 2.005.127.612-.092 1.89-.772 2.156-1.519.265-.747.265-1.386.186-1.52-.08-.132-.292-.211-.612-.371Z" />
      </svg>
    </a>
  );
}
