import PropTypes from "prop-types";
import { useForm } from "@inertiajs/react";
import { toast } from "sonner";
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
            <form onSubmit={submit} className="mt-2">
                <ListPicker
                    lists={myLists}
                    value={data.list_ids}
                    onChange={(ids) => setData("list_ids", ids)}
                    error={errors.list_ids ?? errors["list_ids.0"]}
                    processing={processing}
                />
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
