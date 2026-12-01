import PropTypes from "prop-types";
import { router, useForm } from "@inertiajs/react";
import { toast } from "sonner";
import PrimaryButton from "@/Components/Buttons/PrimaryButton";
import OutlineButton from "@/Components/Buttons/OutlineButton";
import Checkbox from "@/Components/Utils/Checkbox";
import InitialsAvatar from "@/Components/Utils/InitialsAvatar";
import InputError from "@/Components/Utils/InputError";
import SectionHeader from "@/Components/Utils/SectionHeader";
import { PANEL } from "@/Components/Utils/surfaces";
import { shareText } from "@/Components/GiftList/shareList";
import {
    ROW_ACTION,
    STATUS_LABELS,
    fullName,
} from "@/Components/SecretSanta/secretSantaHelpers";

function InviteForm({ secretSanta, invitableUsers }) {
    const { data, setData, post, processing, errors, reset } = useForm({
        user_ids: [],
    });

    const toggle = (id) =>
        setData(
            "user_ids",
            data.user_ids.includes(id)
                ? data.user_ids.filter((userId) => userId !== id)
                : [...data.user_ids, id],
        );

    const submit = (e) => {
        e.preventDefault();
        post(route("secret-santas.participants.store", secretSanta.id), {
            preserveScroll: true,
            onSuccess: () => {
                reset();
                toast.success("Invitations envoyées");
            },
        });
    };

    return (
        <form onSubmit={submit}>
            <fieldset>
                <legend className="text-sm font-medium text-gray-800">
                    Inviter des proches dont tu suis une liste
                </legend>
                <ul className="mt-2 grid gap-2 sm:grid-cols-2">
                    {invitableUsers.map((user) => (
                        <li key={user.id}>
                            <label className="inline-flex items-center text-gray-900">
                                <Checkbox
                                    checked={data.user_ids.includes(user.id)}
                                    onChange={() => toggle(user.id)}
                                />
                                {fullName(user)}
                            </label>
                        </li>
                    ))}
                </ul>
            </fieldset>
            <InputError
                message={errors.user_ids ?? errors["user_ids.0"]}
                className="mt-1"
            />
            <PrimaryButton
                size="small"
                type="submit"
                disabled={processing || data.user_ids.length === 0}
                className="mt-3"
            >
                Inviter
            </PrimaryButton>
        </form>
    );
}

InviteForm.propTypes = {
    secretSanta: PropTypes.shape({ id: PropTypes.number.isRequired })
        .isRequired,
    invitableUsers: PropTypes.array.isRequired,
};

export default function ParticipantsPanel({
    secretSanta,
    participants,
    invitableUsers,
    inviteUrl,
}) {
    const remove = (participant) =>
        router.delete(
            route("secret-santas.participants.destroy", {
                secretSanta: secretSanta.id,
                participant: participant.id,
            }),
            {
                preserveScroll: true,
                onSuccess: () =>
                    toast.success(`${fullName(participant)} a été retiré·e`),
            },
        );

    const shareInvite = () =>
        shareText(
            `Rejoins le tirage « ${secretSanta.name} » sur MerryMate : ${inviteUrl}`,
            "Lien d'invitation copié !",
        );

    return (
        <section className={PANEL}>
            <SectionHeader
                title="Participant·e·s"
                count={participants.length}
            />
            <ul className="divide-y divide-gray-100">
                {participants.map((participant) => (
                    <li
                        key={participant.id}
                        className="flex flex-wrap items-center gap-x-3 gap-y-1 py-3"
                    >
                        <InitialsAvatar
                            name={participant.name}
                            lastName={participant.last_name}
                        />
                        <span className="min-w-0 flex-1">
                            <span className="block break-words text-gray-900">
                                {fullName(participant)}
                                {participant.isMe && " (toi)"}
                            </span>
                            {!secretSanta.isDrawn && (
                                <span className="block text-sm text-gray-500">
                                    {STATUS_LABELS[participant.status]}
                                </span>
                            )}
                        </span>
                        {secretSanta.canManage && !participant.isMe && (
                            <button
                                type="button"
                                onClick={() => remove(participant)}
                                aria-label={`Retirer ${fullName(participant)}`}
                                className={ROW_ACTION}
                            >
                                Retirer
                            </button>
                        )}
                    </li>
                ))}
            </ul>

            {secretSanta.canManage && (
                <div className="mt-4 space-y-5 border-t border-gray-200 pt-4">
                    {invitableUsers.length > 0 && (
                        <InviteForm
                            secretSanta={secretSanta}
                            invitableUsers={invitableUsers}
                        />
                    )}
                    <div>
                        <p className="text-sm text-gray-600">
                            Pour quelqu&apos;un dont tu ne suis pas de liste,
                            envoie-lui le lien d&apos;invitation.
                        </p>
                        <OutlineButton
                            size="small"
                            color="orange"
                            onClick={shareInvite}
                            className="mt-2"
                        >
                            Partager le lien d&apos;invitation
                        </OutlineButton>
                    </div>
                </div>
            )}
        </section>
    );
}

ParticipantsPanel.propTypes = {
    secretSanta: PropTypes.shape({
        id: PropTypes.number.isRequired,
        name: PropTypes.string.isRequired,
        isDrawn: PropTypes.bool.isRequired,
        canManage: PropTypes.bool.isRequired,
    }).isRequired,
    participants: PropTypes.arrayOf(
        PropTypes.shape({
            id: PropTypes.number.isRequired,
            name: PropTypes.string.isRequired,
            last_name: PropTypes.string,
            status: PropTypes.string.isRequired,
            isMe: PropTypes.bool.isRequired,
        }),
    ).isRequired,
    invitableUsers: PropTypes.array.isRequired,
    inviteUrl: PropTypes.string,
};
