export default function TruongChon({ name, label, error, children, ...props }) {
    return (
        <div className="mb-3">
            <label htmlFor={name} className="form-label">{label}</label>
            <select id={name} name={name} className={`form-select${error ? ' is-invalid' : ''}`}
                aria-invalid={Boolean(error)} aria-describedby={error ? `${name}-error` : undefined} {...props}>{children}</select>
            {error && <div id={`${name}-error`} className="invalid-feedback" role="alert">{error}</div>}
        </div>
    );
}
