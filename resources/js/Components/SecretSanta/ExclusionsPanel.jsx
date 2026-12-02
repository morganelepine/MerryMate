import { useId } from "react";
import PropTypes from "prop-types";
import { router, useForm } from "@inertiajs/react";
import PrimaryButton from "@/Components/Buttons/PrimaryButton";
import InputError from "@/Components/Utils/InputError";
import InputLabel from "@/Components/Utils/InputLabel";
import SectionHeader from "@/Components/Utils/SectionHeader";
import { INPUT_CLASSES } from "@/Components/Utils/TextInput";
import { PANEL } from "@/Components/Utils/surfaces";
import { ROW_ACTION } from "@/Components/Utils/rowAction";
import { fullName } from "@/Components/SecretSanta/secretSantaHelpers";

const TITLE_ID = "exclusions-title";

// One way only: "A ne tire pas B" still lets B draw A.
export default function ExclusionsPanel({
    secretSanta,
    participants,
    exclusions,
}) {
    const id = useId();
    const { data, setData, post, processing, errors, reset } = useForm({
        giver_id: "",
        receiver_id: "",
    });
    const nameById = Object.fromEntries(
        participants.map((participant) => [
            participant.id,
            fullName(participant),
        ]),
    );

    const submit = (e) => {
        e.preventDefault();
        post(route("secret-santas.exclusions.store", secretSanta.id), {
            preserveScroll: true,
            onSuccess: () => reset(),
        });
    };

    const remove = (exclusion) =>
        router.delete(
            route("secret-santas.exclusions.destroy", {
                secretSanta: secretSanta.id,
                exclusion: exclusion.id,
            }),
            {
                preserveScroll: true,
                // The row is gone: land on the section title.
                onSuccess: () => document.getElementById(TITLE_ID)?.focus(),
            },
        );

    const select = (name, label) => (
        <div className="flex-1">
            <InputLabel htmlFor={`${id}-${name}`} value={label} />
            <select
                id={`${id}-${name}`}
                value={data[name]}
                onChange={(e) => setData(name, e.target.value)}
                required
                aria-invalid={Boolean(errors[name])}
                aria-describedby={
                    errors[name] ? `${id}-${name}-error` : undefined
                }
                className={INPUT_CLASSES}
            >
                <option value="">Choisir…</option>
                {participants.map((participant) => (
                    <option key={participant.id} value={participant.id}>
                        {fullName(participant)}
                    </option>
                ))}
            </select>
            <InputError
                id={`${id}-${name}-error`}
                message={errors[name]}
                className="mt-1"
            />
        </div>
    );

    return (
        <section className={PANEL}>
            <SectionHeader
                titleId={TITLE_ID}
                title="Exclusions"
                count={exclusions.length}
            />
            <p className="mt-3 text-sm text-gray-500">
                Pour éviter, par exemple, qu&apos;une personne tire son
                conjoint. Une exclusion ne vaut que dans un sens.
            </p>

            {exclusions.length > 0 && (
                <ul className="mt-3 divide-y divide-gray-100">
                    {exclusions.map((exclusion) => {
                        const label = `${nameById[exclusion.giver_id]} ne tire pas ${nameById[exclusion.receiver_id]}`;

                        return (
                            <li
                                key={exclusion.id}
                                className="flex items-center gap-3 py-2"
                            >
                                <span className="min-w-0 flex-1 break-words text-gray-900">
                                    {label}
                                </span>
                                <button
                                    type="button"
                                    onClick={() => remove(exclusion)}
                                    aria-label={`Supprimer l'exclusion : ${label}`}
                                    className={ROW_ACTION}
                                >
                                    Supprimer
                                </button>
                            </li>
                        );
                    })}
                </ul>
            )}

            <form
                onSubmit={submit}
                className="mt-4 flex flex-col gap-3 sm:flex-row"
            >
                {select("giver_id", "Cette personne")}
                {select("receiver_id", "ne doit pas tirer")}
                <PrimaryButton
                    size="small"
                    type="submit"
                    disabled={processing}
                    className="sm:mb-1"
                >
                    Ajouter
                </PrimaryButton>
            </form>
        </section>
    );
}

ExclusionsPanel.propTypes = {
    secretSanta: PropTypes.shape({ id: PropTypes.number.isRequired })
        .isRequired,
    participants: PropTypes.array.isRequired,
    exclusions: PropTypes.arrayOf(
        PropTypes.shape({
            id: PropTypes.number.isRequired,
            giver_id: PropTypes.number.isRequired,
            receiver_id: PropTypes.number.isRequired,
        }),
    ).isRequired,
};
