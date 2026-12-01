import PropTypes from "prop-types";
import { useForm } from "@inertiajs/react";
import { toast } from "sonner";
import PrimaryButton from "@/Components/Buttons/PrimaryButton";
import OutlineButton from "@/Components/Buttons/OutlineButton";
import ListPicker from "@/Components/SecretSanta/ListPicker";
import { PANEL } from "@/Components/Utils/surfaces";

// An invitation to answer, or, once in, the lists I share with my Secret Santa.
export default function ParticipationPanel({ secretSanta, me, myLists }) {
    const isInvited = me.status === "invited";
    const { data, setData, post, put, transform, processing, errors } = useForm(
        { list_ids: me.listIds },
    );

    const respond = (accept) => {
        transform((form) => ({ ...form, accept }));
        post(route("secret-santas.respond", secretSanta.id), {
            preserveScroll: true,
        });
    };

    const submit = (e) => {
        e.preventDefault();
        if (isInvited) {
            respond(true);
            return;
        }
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
                {isInvited ? "Ton invitation" : "Mes listes partagées"}
            </h2>
            <p className="mt-1 text-sm text-gray-500">
                {isInvited
                    ? `${secretSanta.organizer} t'invite à ce tirage.`
                    : "Tu pourras les changer à tout moment, même après le tirage."}{" "}
            </p>
            <form onSubmit={submit} className="mt-4">
                <ListPicker
                    lists={myLists}
                    value={data.list_ids}
                    onChange={(ids) => setData("list_ids", ids)}
                    error={errors.list_ids ?? errors["list_ids.0"]}
                />
                <div className="mt-4 flex flex-wrap items-center gap-2">
                    <PrimaryButton
                        size="small"
                        type="submit"
                        disabled={processing}
                    >
                        {isInvited ? "Participer" : "Enregistrer"}
                    </PrimaryButton>
                    {isInvited && (
                        <OutlineButton
                            size="small"
                            onClick={() => respond(false)}
                            disabled={processing}
                        >
                            Refuser
                        </OutlineButton>
                    )}
                </div>
            </form>
        </section>
    );
}

ParticipationPanel.propTypes = {
    secretSanta: PropTypes.shape({
        id: PropTypes.number.isRequired,
        organizer: PropTypes.string.isRequired,
    }).isRequired,
    me: PropTypes.shape({
        status: PropTypes.string.isRequired,
        listIds: PropTypes.arrayOf(PropTypes.number).isRequired,
    }).isRequired,
    myLists: PropTypes.array.isRequired,
};
