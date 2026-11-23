export const inputClass =
    'w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-slate-100 placeholder-slate-500 focus:border-emerald-400 focus:outline-none'

// A labelled form control. `as` picks the element: input (default), textarea or select.
export default function Field({ label, hint, as: Control = 'input', className = '', ...props }) {
    return (
        <label className="block space-y-1 text-sm text-slate-300">
            {label && <span>{label}</span>}
            <Control className={`${inputClass} ${className}`} {...props} />
            {hint && <span className="block text-xs text-slate-500">{hint}</span>}
        </label>
    )
}
