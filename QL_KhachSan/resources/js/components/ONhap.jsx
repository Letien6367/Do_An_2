import { useEffect, useId, useRef, useState } from 'react';

function thongBao(field, label, patternError, currency) {
    const { validity, type, min, max, minLength, maxLength } = field;
    const date = type === 'date';
    const name = label.replace(/\s*\([^)]+\)$/, '');
    const limit = value => date ? value.split('-').reverse().join('/')
        : Number(value).toLocaleString('vi-VN') + (currency ? ' ₫' : '');

    if (validity.badInput) return date ? 'Vui lòng nhập đủ ngày, tháng và năm hợp lệ.' : 'Vui lòng nhập một số hợp lệ.';
    if (validity.valueMissing) return `Vui lòng ${date ? 'chọn' : 'nhập'} ${name.charAt(0).toLowerCase() + name.slice(1)}.`;
    if (validity.patternMismatch) return patternError || 'Vui lòng kiểm tra lại định dạng đã nhập.';
    if (validity.rangeUnderflow) return date ? `Vui lòng chọn ngày từ ${limit(min)} trở đi.` : `${name} phải từ ${limit(min)} trở lên.`;
    if (validity.rangeOverflow) return date ? `Vui lòng chọn ngày không muộn hơn ${limit(max)}.` : `${name} không được vượt quá ${limit(max)}.`;
    if (validity.stepMismatch) return `${name} phải là số nguyên.`;
    if (validity.tooShort) return `${name} cần ít nhất ${minLength} ký tự.`;
    if (validity.tooLong) return `${name} chỉ được nhập tối đa ${maxLength} ký tự.`;
    return 'Vui lòng kiểm tra lại thông tin đã nhập.';
}

// Vẫn để trình duyệt chặn gửi dữ liệu sai, chỉ thay cách hiển thị lỗi.
export default function ONhap({ as: Field = 'input', label, error, patternError, currency = false, ...props }) {
    const ref = useRef(null);
    const errorId = useId();
    const [message, setMessage] = useState('');
    const feedback = message || error;
    const description = [props['aria-describedby'], feedback && errorId].filter(Boolean).join(' ');

    function validate(field) {
        setMessage(field.validity.valid ? '' : thongBao(field, label, patternError, currency));
    }

    // Ngày trả có thể tự đổi khi khách chọn lại ngày nhận.
    useEffect(() => {
        if (message) validate(ref.current);
    }, [props.value, props.min, props.max]);

    return <>
        <Field {...props} ref={ref}
            aria-invalid={Boolean(feedback)} aria-describedby={description || undefined}
            onInvalid={event => {
                event.preventDefault();
                const field = event.currentTarget;
                validate(field);
                if (field.form?.querySelector('input:invalid, textarea:invalid') === field) field.focus();
            }}
            onInput={event => { if (message) validate(event.currentTarget); }}
        />
        {feedback && <span id={errorId} role="alert" className="invalid-feedback d-block">{feedback}</span>}
    </>;
}
