import { useState } from "react";
import PropTypes from "prop-types";
import { router, useForm } from "@inertiajs/react";
import PrimaryButton from "@/Components/Buttons/PrimaryButton";
import CancelButton from "@/Components/Buttons/CancelButton";
import DeleteButton from "@/Components/Buttons/DeleteButton";
import InputError from "@/Components/Utils/InputError";
import Modal from "@/Components/Utils/Modal";
import { PANEL } from "@/Components/Utils/surfaces";

// Invitees who haven't joined yet would be left out of the draw.
function PendingInvitations({ count }) {
    return (
        <p className="mt-3 rounded-xl bg-orange-50 p-3 text-sm text-orange-900">
            {count > 1
                ? `${count} invitations sont encore en attente : ces personnes ne feront pas partie du tirage.`
                : "Une invitation est encore en attente : cette personne ne fera pas partie du tirage."}
        </p>
    );
}

PendingInvitations.propTypes = {
    count: PropTypes.number.isRequired,
};

export default function DrawPanel({
    secretSanta,
    participantCount,
    invitationCount,
    minParticipants,
}) {
    const [confirming, setConfirming] = useState(false);
    const { post, processing, errors } = useForm();
    const tooFew = participantCount < minParticipants;

    const draw = () =>
        post(route("secret-santas.draw", secretSanta.id), {
            preserveScroll: true,
            onFinish: () => setConfirming(false),
        });

    const destroy = (close) =>
        router.delete(route("secret-santas.destroy", secretSanta.id), {
            onError: close,
        });

    return (
        <section aria-labelledby="draw-title" className={PANEL}>
            <h2 id="draw-title" className="font-yeseva text-xl text-gray-900">
                Lancer le tirage
            </h2>
            <p className="mt-1 text-sm text-gray-500">
                Une fois lancé, le tirage est définitif.
            </p>
            {invitationCount > 0 && (
                <PendingInvitations count={invitationCount} />
            )}
            <InputError message={errors.draw} className="mt-2" />
            <div className="mt-4 flex flex-wrap items-center gap-3">
                <PrimaryButton
                    size="medium"
                    onClick={() => setConfirming(true)}
                    disabled={tooFew}
                    aria-describedby={
                        tooFew ? "draw-min-participants" : undefined
                    }
                >
                    Lancer le tirage
                </PrimaryButton>
                {tooFew && (
                    <p
                        id="draw-min-participants"
                        className="text-sm text-gray-600"
                    >
                        Il faut au moins {minParticipants} participant·e·s.
                    </p>
                )}
                <DeleteButton
                    label="Supprimer le tirage"
                    question={`Supprimer le tirage « ${secretSanta.name} » ?`}
                    onConfirm={destroy}
                    className="ml-auto"
                />
            </div>

            <Modal
                show={confirming}
                onClose={() => setConfirming(false)}
                maxWidth="md"
            >
                <div className="p-6">
                    <Modal.Title as="h2" className="text-lg font-medium">
                        Lancer le tirage entre {participantCount}{" "}
                        participant·e·s ?
                    </Modal.Title>
                    {invitationCount > 0 && (
                        <PendingInvitations count={invitationCount} />
                    )}
                    <div className="mt-4 flex items-center">
                        <PrimaryButton
                            size="small"
                            onClick={draw}
                            disabled={processing}
                        >
                            Lancer
                        </PrimaryButton>
                        <CancelButton onClick={() => setConfirming(false)} />
                    </div>
                </div>
            </Modal>
        </section>
    );
}

DrawPanel.propTypes = {
    secretSanta: PropTypes.shape({
        id: PropTypes.number.isRequired,
        name: PropTypes.string.isRequired,
    }).isRequired,
    participantCount: PropTypes.number.isRequired,
    invitationCount: PropTypes.number.isRequired,
    minParticipants: PropTypes.number.isRequired,
};
