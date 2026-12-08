import PropTypes from "prop-types";
import TextInput, { INPUT_CLASSES } from "@/Components/Utils/TextInput";
import InputLabel from "@/Components/Utils/InputLabel";
import InputError from "@/Components/Utils/InputError";
import { SHARE_OPTIONS } from "@/Components/Profile/Budget/budgetHelpers";

// "Partagé" + "Avec qui ?", bound to a useForm with share_count and shared_with.
export default function ShareFields({ id, data, setData, errors }) {
    return (
        <>
            <div>
                <InputLabel htmlFor={`${id}-share`} value="Partagé" />
                <select
                    id={`${id}-share`}
                    value={data.share_count}
                    onChange={(e) =>
                        setData("share_count", Number(e.target.value))
                    }
                    className={`${INPUT_CLASSES} text-sm`}
                >
                    {SHARE_OPTIONS.map(({ value, label }) => (
                        <option key={value} value={value}>
                            {label}
                        </option>
                    ))}
                </select>
                <InputError message={errors.share_count} className="mt-1" />
            </div>
            {data.share_count > 1 && (
                <div className="col-span-full">
                    <InputLabel
                        htmlFor={`${id}-shared-with`}
                        value="Avec qui ?"
                    />
                    <TextInput
                        id={`${id}-shared-with`}
                        value={data.shared_with}
                        onChange={(e) => setData("shared_with", e.target.value)}
                        maxLength={255}
                        placeholder="Papa, Julien…"
                        className="text-sm"
                    />
                    <InputError message={errors.shared_with} className="mt-1" />
                </div>
            )}
        </>
    );
}

ShareFields.propTypes = {
    id: PropTypes.string.isRequired,
    data: PropTypes.shape({
        share_count: PropTypes.number.isRequired,
        shared_with: PropTypes.string.isRequired,
    }).isRequired,
    setData: PropTypes.func.isRequired,
    errors: PropTypes.object.isRequired,
};
