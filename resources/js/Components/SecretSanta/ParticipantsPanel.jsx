import PropTypes from "prop-types";
import { useForm } from "@inertiajs/react";
import { toast } from "sonner";
import PrimaryButton from "@/Components/Buttons/PrimaryButton";
import OutlineButton from "@/Components/Buttons/OutlineButton";
import Checkbox from "@/Components/Utils/Checkbox";
import InputError from "@/Components/Utils/InputError";
import RemovableRow from "@/Components/Utils/RemovableRow";
import ParticipantAvatar from "@/Components/SecretSanta/ParticipantAvatar";
import SectionHeader from "@/Components/Utils/SectionHeader";
import { PANEL } from "@/Components/Utils/surfaces";
import { shareText } from "@/Components/GiftList/shareList";
import { fullName } from "@/Components/SecretSanta/secretSantaHelpers";

function AddParticipantsForm({ secretSanta, invitableUsers }) {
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
                toast.success("Participant·e·s ajouté·e·s");
            },
        });
    };

    return (
        <form onSubmit={submit}>
            <fieldset>
                <legend className="text-sm font-medium text-gray-800">
                    Ajouter des proches dont tu suis une liste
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
                Ajouter
            </PrimaryButton>
        </form>
    );
}

AddParticipantsForm.propTypes = {
    secretSanta: PropTypes.shape({ id: PropTypes.number.isRequired })
        .isRequired,
    invitableUsers: PropTypes.array.isRequired,
};

const TITLE_ID = "participants-title";

function RevealStatus({ revealed }) {
    return (
        !revealed && (
            <span className="block text-sm text-gray-500">
                N&apos;a pas encore découvert son tirage
            </span>
        )
    );
}

RevealStatus.propTypes = {
    revealed: PropTypes.bool.isRequired,
};

function ParticipantRow({ secretSanta, participant }) {
    const { delete: destroy, processing } = useForm();
    const name = fullName(participant);

    const remove = () =>
        destroy(
            route("secret-santas.participants.destroy", {
                secretSanta: secretSanta.id,
                participant: participant.id,
            }),
            {
                preserveScroll: true,
                onSuccess: () => {
                    toast.success(`${name} a été retiré·e`);
                    // The row is gone: land on the section title.
                    document.getElementById(TITLE_ID)?.focus();
                },
                onError: () => toast.error("Oops, une erreur est survenue."),
            },
        );

    return (
        <RemovableRow
            avatar={<ParticipantAvatar icon={participant.icon} />}
            name={participant.isMe ? `${name} (toi)` : name}
            details={
                participant.revealed !== null && (
                    <RevealStatus revealed={participant.revealed} />
                )
            }
            canRemove={secretSanta.canManage && !participant.isMe}
            onConfirm={remove}
            processing={processing}
        />
    );
}

ParticipantRow.propTypes = {
    secretSanta: PropTypes.shape({
        id: PropTypes.number.isRequired,
        canManage: PropTypes.bool.isRequired,
    }).isRequired,
    participant: PropTypes.shape({
        id: PropTypes.number.isRequired,
        icon: PropTypes.string.isRequired,
        isMe: PropTypes.bool.isRequired,
        // Null before the draw.
        revealed: PropTypes.bool,
    }).isRequired,
};

export default function ParticipantsPanel({
    secretSanta,
    participants,
    invitableUsers,
    inviteUrl,
}) {
    const shareInvite = () =>
        shareText(
            `Rejoins le tirage « ${secretSanta.name} » sur MerryMate : ${inviteUrl}`,
            "Lien d'invitation copié !",
        );

    return (
        <section className={PANEL}>
            <SectionHeader
                titleId={TITLE_ID}
                title="Participant·e·s"
                count={participants.length}
            />
            <ul className="divide-y divide-gray-100">
                {participants.map((participant) => (
                    <ParticipantRow
                        key={participant.id}
                        secretSanta={secretSanta}
                        participant={participant}
                    />
                ))}
            </ul>

            {secretSanta.canManage && (
                <div className="mt-4 space-y-5 border-t border-gray-200 pt-4">
                    {invitableUsers.length > 0 && (
                        <AddParticipantsForm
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
        canManage: PropTypes.bool.isRequired,
    }).isRequired,
    participants: PropTypes.arrayOf(
        PropTypes.shape({
            id: PropTypes.number.isRequired,
            name: PropTypes.string.isRequired,
            last_name: PropTypes.string,
            icon: PropTypes.string.isRequired,
            isMe: PropTypes.bool.isRequired,
            revealed: PropTypes.bool,
        }),
    ).isRequired,
    invitableUsers: PropTypes.array.isRequired,
    inviteUrl: PropTypes.string,
};
