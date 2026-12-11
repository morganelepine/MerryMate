import { Head, Link } from "@inertiajs/react";
import PropTypes from "prop-types";
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout";
import PrimaryButton from "@/Components/Buttons/PrimaryButton";
import Modal from "@/Components/Utils/Modal";
import CardArrow from "@/Components/GiftList/CardArrow";
import SecretSantaForm from "@/Components/SecretSanta/SecretSantaForm";
import { LIST_CARD_TOP, LIST_CARD_HOVER } from "@/Components/GiftList/listCard";
import {
    detailLines,
    formatParticipantCount,
} from "@/Components/SecretSanta/secretSantaHelpers";
import { PAGE_BODY } from "@/Layouts/Partials/pageContainer";
import useDisclosure from "@/hooks/useDisclosure";

function stateOf({ isDrawn, revealed }) {
    if (!isDrawn) {
        return {
            label: "En attente du tirage",
            className: "font-bold text-gray-600",
        };
    }
    return revealed
        ? { label: "Tu as découvert ton tirage", className: "text-gray-500" }
        : {
              label: "Tirage fait : découvre qui tu as tiré",
              className: "text-orange-600",
          };
}

function SecretSantaList({ secretSantas }) {
    return (
        <ul className="grid grid-cols-1 gap-3 sm:grid-cols-2">
            {secretSantas.map((secretSanta) => {
                const lines = [
                    ...detailLines(secretSanta),
                    formatParticipantCount(secretSanta.participantCount),
                ];
                const state = stateOf(secretSanta);

                return (
                    <li key={secretSanta.id}>
                        <Link
                            href={route("secret-santas.show", secretSanta.id)}
                            className={`${LIST_CARD_TOP} ${LIST_CARD_HOVER} h-full focus:outline-none focus-visible:ring-2 focus-visible:ring-orange-300`}
                        >
                            <span className="min-w-0 flex-1">
                                <span className="block font-semibold text-gray-900 break-words">
                                    {secretSanta.name}
                                </span>
                                {lines.map((line) => (
                                    <span
                                        key={line}
                                        className="block text-sm text-gray-500"
                                    >
                                        {line}
                                    </span>
                                ))}
                                <span
                                    className={`block mt-0.5 text-sm ${state.className}`}
                                >
                                    {state.label}
                                </span>
                            </span>
                            <CardArrow />
                        </Link>
                    </li>
                );
            })}
        </ul>
    );
}

const SECRET_SANTA = PropTypes.shape({
    id: PropTypes.number.isRequired,
    name: PropTypes.string.isRequired,
    isDrawn: PropTypes.bool.isRequired,
    revealed: PropTypes.bool.isRequired,
    isPast: PropTypes.bool.isRequired,
    participantCount: PropTypes.number.isRequired,
});

SecretSantaList.propTypes = {
    secretSantas: PropTypes.arrayOf(SECRET_SANTA).isRequired,
};

export default function Index({ auth, secretSantas }) {
    const create = useDisclosure();
    const current = secretSantas.filter((secretSanta) => !secretSanta.isPast);
    const past = secretSantas.filter((secretSanta) => secretSanta.isPast);

    return (
        <AuthenticatedLayout
            user={auth.user}
            title="SecretMate"
            subtitle="Tire au sort à qui chacun offre un cadeau, sans que personne ne sache qui l'a tiré."
            actions={
                <PrimaryButton
                    size="medium"
                    onClick={create.open}
                    className="gap-2"
                >
                    <svg
                        xmlns="http://www.w3.org/2000/svg"
                        fill="none"
                        viewBox="0 0 24 24"
                        strokeWidth="2"
                        stroke="currentColor"
                        className="w-4 h-4 -ml-0.5"
                        aria-hidden="true"
                    >
                        <path d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>{" "}
                    Organiser un tirage
                </PrimaryButton>
            }
        >
            <Head title="SecretMate" />

            <div className={PAGE_BODY}>
                {secretSantas.length > 0 ? (
                    <>
                        <SecretSantaList secretSantas={current} />
                        {past.length > 0 && (
                            <section
                                aria-labelledby="past-title"
                                className="mt-8"
                            >
                                <h2
                                    id="past-title"
                                    className="mb-3 font-yeseva text-lg text-gray-900"
                                >
                                    Tirages passés
                                </h2>
                                <SecretSantaList secretSantas={past} />
                            </section>
                        )}
                    </>
                ) : (
                    <p className="text-gray-600">
                        Tu ne participes à aucun tirage pour le moment.
                    </p>
                )}
            </div>

            <Modal show={create.isOpen} onClose={create.close} maxWidth="lg">
                <div className="p-6">
                    <Modal.Title
                        as="h2"
                        className="font-yeseva text-xl text-gray-900"
                    >
                        Organiser un tirage
                    </Modal.Title>
                    <p className="mt-1 text-sm text-gray-500">
                        Tu pourras ensuite ajouter les participant·e·s.
                    </p>
                    <SecretSantaForm onClose={create.close} />
                </div>
            </Modal>
        </AuthenticatedLayout>
    );
}

Index.propTypes = {
    auth: PropTypes.object.isRequired,
    secretSantas: PropTypes.arrayOf(SECRET_SANTA).isRequired,
};
