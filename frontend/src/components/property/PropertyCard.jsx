import { Link } from 'react-router-dom';
import { fmtPrice, fmtArea, inr } from '../../utils/formatters';

// Media URLs from the API are absolute (asset()); only legacy relative paths fall through.
export default function PropertyCard({ property, saved, onSave, showSave = true }) {
  const coverImage = typeof property.cover_image === 'string' ? property.cover_image : property.cover_image?.url;
  const img = typeof coverImage === 'string' && coverImage
    ? (coverImage.startsWith('http') ? coverImage : `/${coverImage.replace(/^\//, '')}`)
    : null;

  return (
    <div className="prop-card">
      <div className="position-relative">
      {img
          ? <img className="card-img" src={img} alt={property.title} loading="lazy" />
          : <div className="card-img d-flex align-items-center justify-content-center text-muted">No photo</div>}
        {property.is_featured && <span className="position-absolute top-0 start-0 m-2 badge bg-warning text-dark">Featured</span>}
        {property.is_verified && <span className="position-absolute top-0 end-0 m-2 badge bg-success">✔ Verified</span>}
        {showSave && onSave && (
          <button
            className="btn position-absolute bottom-0 end-0 m-2 p-1 bg-white rounded-circle"
            style={{ width: 34, height: 34 }}
            onClick={() => onSave(property)}
            aria-label={saved ? 'Remove from saved' : 'Save property'}
          >
            {saved ? '❤️' : '🤍'}
          </button>
        )}
      </div>
      <div className="p-3">
        <div className="d-flex justify-content-between">
          <span className="prop-price">{fmtPrice(property.price, property.transaction_type)}</span>
          <span className="badge badge-soft align-self-start">{property.category?.name}</span>
        </div>
        <Link to={property.seo_url || `/property/${property.city?.slug}/${property.slug}-${property.id}`} className="d-block fw-semibold text-truncate mt-1">
          {property.title}
        </Link>
        <p className="prop-specs mb-2 text-truncate">
          📍 {property.locality?.name}, {property.city?.name}
        </p>
        <p className="prop-specs mb-0 d-flex gap-3">
          {property.bhk && <span>🛏 {property.bhk} BHK</span>}
          {property.bathrooms && <span>🚿 {property.bathrooms}</span>}
          {fmtArea(property) && <span>📐 {fmtArea(property)}</span>}
        </p>
        <hr className="my-2" />
        <div className="d-flex justify-content-between small text-muted">
          <span>Posted by <span className="text-capitalize">{property.posted_by || 'owner'}</span></span>
          <span>👁 {inr(property.views_count || 0)}</span>
        </div>
      </div>
    </div>
  );
}
