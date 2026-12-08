import PropTypes from "prop-types";
import { INPUT_CLASSES } from "@/Components/Utils/TextInput";
import InputLabel from "@/Components/Utils/InputLabel";
import InputError from "@/Components/Utils/InputError";
import { OCCASION_OPTIONS } from "@/Components/Profile/Budget/budgetHelpers";

export default function OccasionField({ id, value, onChange, error }) {
    return (
        <div>
            <InputLabel htmlFor={id} value="Occasion" />
            <select
                id={id}
                value={value}
                onChange={(e) => onChange(e.target.value)}
                className={`${INPUT_CLASSES} text-sm`}
            >
                {OCCASION_OPTIONS.map((option) => (
                    <option key={option.value} value={option.value}>
                        {option.label}
                    </option>
                ))}
            </select>
            <InputError message={error} className="mt-1" />
        </div>
    );
}

OccasionField.propTypes = {
    id: PropTypes.string.isRequired,
    value: PropTypes.string.isRequired,
    onChange: PropTypes.func.isRequired,
    error: PropTypes.string,
};
