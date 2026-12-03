import { useState } from 'react';

export default function TruongNhap({ name, label, error, type = 'text', ...inputProps }) {
    const [visible, setVisible] = useState(false);
    const isPassword = type === 'password';
    return (
        <div className="mb-3">
            <label htmlFor={name} className="form-label">{label}</label>
            <div className={isPassword ? 'password-field' : undefined}>
                <input id={name} name={name} className={`form-control${error ? ' is-invalid' : ''}`}
                    type={isPassword && visible ? 'text' : type}
                    aria-invalid={Boolean(error)} aria-describedby={error ? `${name}-error` : undefined}
                    {...inputProps} />
                {isPassword && <button className="password-toggle" type="button" disabled={inputProps.disabled}
                    aria-label={visible ? 'Ẩn ' + label.toLowerCase() : 'Hiện ' + label.toLowerCase()}
                    aria-controls={name} aria-pressed={visible} onClick={() => setVisible(!visible)}>{visible ? 'Ẩn' : 'Hiện'}</button>}
            </div>
            {error && <div id={`${name}-error`} className="invalid-feedback d-block" role="alert">{error}</div>}
        </div>
    );
}
