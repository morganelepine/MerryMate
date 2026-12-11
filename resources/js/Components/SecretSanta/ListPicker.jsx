import PropTypes from "prop-types";
import { Link } from "@inertiajs/react";
import Checkbox from "@/Components/Utils/Checkbox";
import InputError from "@/Components/Utils/InputError";
import PrimaryButton from "@/Components/Buttons/PrimaryButton";

// Which of my shared lists the person who draws me will see.
export default function ListPicker({
    lists,
    value,
    onChange,
    error,
    processing,
}) {
    const toggle = (id) =>
        onChange(
            value.includes(id)
                ? value.filter((listId) => listId !== id)
                : [...value, id],
        );

    return (
        <fieldset>
            {lists.length > 0 ? (
                <>
                    <legend className="pt-2 text-sm font-medium text-gray-800">
                        {lists.length > 1
                            ? "Listes visibles "
                            : "Liste visible "}
                        par la personne qui devra t'offrir un cadeau
                    </legend>
                    <ul className="mt-2 space-y-2">
                        {lists.map((list) => (
                            <li key={list.id}>
                                <label className="inline-flex items-center text-gray-900">
                                    <Checkbox
                                        checked={value.includes(list.id)}
                                        onChange={() => toggle(list.id)}
                                    />
                                    {list.name}
                                </label>
                            </li>
                        ))}
                    </ul>
                    <PrimaryButton
                        size="small"
                        type="submit"
                        disabled={processing}
                        className="mt-4"
                    >
                        Enregistrer
                    </PrimaryButton>
                </>
            ) : (
                <p className="mt-2 text-sm text-gray-600">
                    Tu n&apos;as pas encore de liste partagée. N'hésite pas à{" "}
                    <Link
                        href={route("lists.create")}
                        className="text-orange-700 underline underline-offset-2 hover:text-orange-900 rounded focus:outline-none focus-visible:ring-2 focus-visible:ring-orange-300"
                    >
                        en créer une
                    </Link>{" "}
                    pour aider ton SecretMate !
                </p>
            )}
            <InputError message={error} className="mt-1" />
        </fieldset>
    );
}

ListPicker.propTypes = {
    lists: PropTypes.arrayOf(
        PropTypes.shape({
            id: PropTypes.number.isRequired,
            name: PropTypes.string.isRequired,
        }),
    ).isRequired,
    value: PropTypes.arrayOf(PropTypes.number).isRequired,
    onChange: PropTypes.func.isRequired,
    error: PropTypes.string,
    processing: PropTypes.bool.isRequired,
};
