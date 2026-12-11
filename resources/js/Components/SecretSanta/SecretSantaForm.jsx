import PropTypes from "prop-types";
import { useForm } from "@inertiajs/react";
import TextInput from "@/Components/Utils/TextInput";
import InputLabel from "@/Components/Utils/InputLabel";
import InputError from "@/Components/Utils/InputError";
import PrimaryButton from "@/Components/Buttons/PrimaryButton";
import CancelButton from "@/Components/Buttons/CancelButton";
import useFieldProps from "@/hooks/useFieldProps";

// Creates a draw, or edits the one given. Budget and date are optional.
export default function SecretSantaForm({ secretSanta, onClose }) {
    const form = useForm({
        name: secretSanta?.name ?? "",
        budget: secretSanta?.budget ?? "",
        exchange_date: secretSanta?.exchangeDate ?? "",
    });
    const { post, put, processing, errors } = form;
    const { field, inputId, errorId } = useFieldProps(form);

    const submit = (e) => {
        e.preventDefault();
        if (secretSanta) {
            put(route("secret-santas.update", secretSanta.id), {
                preserveScroll: true,
                onSuccess: onClose,
            });
        } else {
            post(route("secret-santas.store"));
        }
    };

    return (
        <form onSubmit={submit} className="mt-4 space-y-4">
            <div>
                <InputLabel htmlFor={inputId("name")} value="Nom du tirage" />
                <TextInput
                    {...field("name")}
                    maxLength={255}
                    placeholder="Noël en famille"
                    required
                    isFocused
                />
                <InputError
                    id={errorId("name")}
                    message={errors.name}
                    className="mt-1"
                />
            </div>
            <div className="grid gap-4 sm:grid-cols-2">
                <div>
                    <InputLabel
                        htmlFor={inputId("budget")}
                        value="Budget en € (facultatif)"
                    />
                    <TextInput
                        {...field("budget")}
                        inputMode="decimal"
                        placeholder="15"
                    />
                    <InputError
                        id={errorId("budget")}
                        message={errors.budget}
                        className="mt-1"
                    />
                </div>
                <div>
                    <InputLabel
                        htmlFor={inputId("exchange_date")}
                        value="Date d'échange (facultative)"
                    />
                    <TextInput {...field("exchange_date")} type="date" />
                    <InputError
                        id={errorId("exchange_date")}
                        message={errors.exchange_date}
                        className="mt-1"
                    />
                </div>
            </div>
            <div className="flex items-center justify-end pt-4">
                <PrimaryButton size="small" type="submit" disabled={processing}>
                    {secretSanta ? "Enregistrer" : "Créer"}
                </PrimaryButton>
                <CancelButton onClick={onClose} />
            </div>
        </form>
    );
}

SecretSantaForm.propTypes = {
    secretSanta: PropTypes.shape({
        id: PropTypes.number.isRequired,
        name: PropTypes.string.isRequired,
        budget: PropTypes.string,
        exchangeDate: PropTypes.string,
    }),
    onClose: PropTypes.func.isRequired,
};
