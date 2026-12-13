import { createContext, useContext, useEffect, useRef, useState } from 'react';
import { router } from '@inertiajs/react';
import '../../css/thao-tac.css';

const XacNhanContext = createContext(null);
export const useXacNhan = () => useContext(XacNhanContext);

export default function XacNhanThaoTac({ children }) {
    const [options, setOptions] = useState(null);
    const dialog = useRef(null);
    const pending = useRef(null);

    function ask(title, message, label, danger = false) {
        if (pending.current) return Promise.resolve(false);
        return new Promise(resolve => {
            pending.current = resolve;
            setOptions({ title, message, label, danger });
            dialog.current.showModal();
        });
    }
    function finish(accepted) {
        dialog.current.close();
        pending.current?.(accepted);
        pending.current = null;
        setOptions(null);
    }
    useEffect(() => router.on('navigate', () => {
        if (pending.current) finish(false);
    }), []);
    return <XacNhanContext.Provider value={ask}>
        {children}
        <dialog ref={dialog} className="action-dialog" aria-labelledby="xac-nhan-title" aria-describedby="xac-nhan-body"
            onCancel={event => { event.preventDefault(); finish(false); }}>
            <div className="action-dialog-content">
                <h2 id="xac-nhan-title" className="h4">{options?.title}</h2>
                <p id="xac-nhan-body" className="text-secondary">{options?.message}</p>
                <div className="d-flex justify-content-end flex-wrap gap-2 mt-4">
                    <button type="button" className="btn btn-light border" onClick={() => finish(false)}>Quay lại</button>
                    <button type="button" className={options?.danger ? 'btn btn-danger' : 'btn btn-success'} onClick={() => finish(true)}>{options?.label}</button>
                </div>
            </div>
        </dialog>
    </XacNhanContext.Provider>;
}
