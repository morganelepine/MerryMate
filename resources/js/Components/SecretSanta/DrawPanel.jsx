import { useState } from "react";
import PropTypes from "prop-types";
import { router, useForm } from "@inertiajs/react";
import PrimaryButton from "@/Components/Buttons/PrimaryButton";
import CancelButton from "@/Components/Buttons/CancelButton";
import DeleteButton from "@/Components/Buttons/DeleteButton";
import InputError from "@/Components/Utils/InputError";
import Modal from "@/Components/Utils/Modal";
import { PANEL } from "@/Components/Utils/surfaces";

export default function DrawPanel({
    secretSanta,
    participants,
    minParticipants,
}) {
    const [confirming, setConfirming] = useState(false);
    const { post, processing, errors } = useForm();
    const acceptedCount = participants.filter(
        (participant) => participant.status === "accepted",
    ).length;
    const pendingCount = participants.length - acceptedCount;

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
            <InputError message={errors.draw} className="mt-2" />
            <div className="mt-4 flex flex-wrap items-center gap-3">
                <PrimaryButton
                    size="medium"
                    onClick={() => setConfirming(true)}
                    disabled={acceptedCount < minParticipants}
                    aria-describedby={
                        acceptedCount < minParticipants
                            ? "draw-min-participants"
                            : undefined
                    }
                >
                    Lancer le tirage
                </PrimaryButton>
                {acceptedCount < minParticipants && (
                    <p
                        id="draw-min-participants"
                        className="text-sm text-gray-600"
                    >
                        Il faut au moins {minParticipants} participant·e·s ayant
                        accepté.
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
                        Lancer le tirage entre {acceptedCount} participant·e·s ?
                    </Modal.Title>
                    {pendingCount > 0 && (
                        <p className="mt-2 text-sm text-gray-600">
                            {pendingCount > 1
                                ? `${pendingCount} invitations n'ont pas reçu de réponse : elles seront annulées.`
                                : "Une invitation n'a pas reçu de réponse : elle sera annulée."}
                        </p>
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
    participants: PropTypes.arrayOf(
        PropTypes.shape({ status: PropTypes.string.isRequired }),
    ).isRequired,
    minParticipants: PropTypes.number.isRequired,
};
