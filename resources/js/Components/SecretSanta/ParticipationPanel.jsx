import PropTypes from "prop-types";
import { useForm } from "@inertiajs/react";
import { toast } from "sonner";
import PrimaryButton from "@/Components/Buttons/PrimaryButton";
import ListPicker from "@/Components/SecretSanta/ListPicker";
import { PANEL } from "@/Components/Utils/surfaces";

// The lists I share with my Secret Santa: none until I pick some.
export default function ParticipationPanel({ secretSanta, me, myLists }) {
    const { data, setData, put, processing, errors } = useForm({
        list_ids: me.listIds,
    });

    const submit = (e) => {
        e.preventDefault();
        put(route("secret-santas.lists.update", secretSanta.id), {
            preserveScroll: true,
            onSuccess: () => toast.success("Listes enregistrées"),
        });
    };

    return (
        <section aria-labelledby="participation-title" className={PANEL}>
            <h2
                id="participation-title"
                className="font-yeseva text-xl text-gray-900"
            >
                Mes listes partagées
            </h2>
            <p className="mt-1 text-sm text-gray-500">
                Tu pourras les changer à tout moment, même après le tirage.
            </p>
            <form onSubmit={submit} className="mt-4">
                <ListPicker
                    lists={myLists}
                    value={data.list_ids}
                    onChange={(ids) => setData("list_ids", ids)}
                    error={errors.list_ids ?? errors["list_ids.0"]}
                />
                <PrimaryButton
                    size="small"
                    type="submit"
                    disabled={processing}
                    className="mt-4"
                >
                    Enregistrer
                </PrimaryButton>
            </form>
        </section>
    );
}

ParticipationPanel.propTypes = {
    secretSanta: PropTypes.shape({
        id: PropTypes.number.isRequired,
    }).isRequired,
    me: PropTypes.shape({
        listIds: PropTypes.arrayOf(PropTypes.number).isRequired,
    }).isRequired,
    myLists: PropTypes.array.isRequired,
};
