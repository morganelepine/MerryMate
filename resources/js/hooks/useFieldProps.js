import { useId } from "react";

// Props wiring an input to an Inertia form, its error included, so that
// screen readers announce it. Pair with <InputLabel htmlFor={inputId(name)} />
// and <InputError id={errorId(name)} />.
export default function useFieldProps({ data, setData, errors }) {
    const id = useId();
    const inputId = (name) => `${id}-${name}`;
    const errorId = (name) => `${id}-${name}-error`;

    const field = (name) => ({
        id: inputId(name),
        value: data[name],
        onChange: (e) => setData(name, e.target.value),
        "aria-invalid": Boolean(errors[name]),
        "aria-describedby": errors[name] ? errorId(name) : undefined,
    });

    return { field, inputId, errorId };
}
