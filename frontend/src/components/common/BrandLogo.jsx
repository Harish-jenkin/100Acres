export default function BrandLogo({ className = '' }) {
  const src = import.meta.env.PROD ? '/spa/100_Acres.png' : '/100_Acres.png';

  return <img src={src} alt="100 Acres" className={`brand-logo ${className}`} />;
}
