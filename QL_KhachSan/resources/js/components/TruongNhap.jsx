export default function TruongNhap({ name, label, error, ...inputProps }) {
    return (
        <div className="mb-3">
            <label htmlFor={name} className="form-label">{label}</label>
            <input id={name} name={name} className={`form-control${error ? ' is-invalid' : ''}`}
                aria-invalid={Boolean(error)} aria-describedby={error ? `${name}-error` : undefined}
                {...inputProps} />
            {error && <div id={`${name}-error`} className="invalid-feedback" role="alert">{error}</div>}
        </div>
    );
}
