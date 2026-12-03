import { useEffect, useRef, useState } from "react";
import PropTypes from "prop-types";
import { Link, router } from "@inertiajs/react";
import Confetti from "@/Components/SecretSanta/Confetti";
import RevealSlot from "@/Components/SecretSanta/RevealSlot";
import CardArrow from "@/Components/GiftList/CardArrow";
import ParticipantAvatar from "@/Components/SecretSanta/ParticipantAvatar";
import { LIST_CARD, LIST_CARD_HOVER } from "@/Components/GiftList/listCard";
import { PANEL } from "@/Components/Utils/surfaces";
import { fullName } from "@/Components/SecretSanta/secretSantaHelpers";

export default function ReceiverPanel({ secretSanta, receiver, participants }) {
    const name = fullName(receiver);
    const [revealed, setRevealed] = useState(receiver.revealed);
    // Set only by the reveal animation, not on later visits.
    const [justRevealed, setJustRevealed] = useState(false);
    const nameRef = useRef(null);

    useEffect(() => {
        if (justRevealed) {
            nameRef.current?.focus();
        }
    }, [justRevealed]);

    const reveal = () => {
        setRevealed(true);
        setJustRevealed(true);
        router.post(
            route("secret-santas.reveal", secretSanta.id),
            {},
            { preserveScroll: true, preserveState: true },
        );
    };

    if (!revealed) {
        return (
            <section
                aria-labelledby="receiver-title"
                className={`${PANEL} border-t-4 border-t-orange-500`}
            >
                <h2
                    id="receiver-title"
                    className="font-yeseva text-xl text-gray-900"
                >
                    Le tirage a eu lieu !
                </h2>
                <RevealSlot
                    icon={receiver.icon}
                    icons={participants
                        .filter((participant) => !participant.isMe)
                        .map((participant) => participant.icon)}
                    onReveal={reveal}
                />
            </section>
        );
    }

    return (
        <section
            aria-labelledby="receiver-title"
            className={`${PANEL} border-t-4 border-t-orange-500`}
        >
            <h2
                id="receiver-title"
                className="font-yeseva text-xl text-gray-900"
            >
                Tu as tiré…
            </h2>
            <p
                ref={nameRef}
                tabIndex={-1}
                className={`mt-3 flex items-center gap-3 text-lg font-semibold text-gray-900 focus:outline-none ${justRevealed ? "animate-slide-up motion-reduce:animate-none" : ""}`}
            >
                {/* The confetti burst from the cat the machine landed on. */}
                <span className="relative shrink-0">
                    <ParticipantAvatar icon={receiver.icon} size="lg" />
                    {justRevealed && <Confetti />}
                </span>
                {name}
            </p>

            {receiver.lists.length > 0 ? (
                <ul className="mt-4 space-y-2">
                    {receiver.lists.map((list) => (
                        <li key={list.id}>
                            <Link
                                href={route("lists.show", list.id)}
                                className={`${LIST_CARD} ${LIST_CARD_HOVER} focus:outline-none focus-visible:ring-2 focus-visible:ring-orange-300`}
                            >
                                <span className="min-w-0 flex-1 break-words font-medium text-gray-900">
                                    Voir sa liste "{list.name}"
                                </span>
                                <CardArrow />
                            </Link>
                        </li>
                    ))}
                </ul>
            ) : (
                <p className="mt-4 rounded-xl bg-orange-50 p-3 text-sm text-orange-900">
                    {receiver.name} n&apos;a pas encore partagé de liste. Elle
                    apparaîtra ici dès que ce sera fait.
                </p>
            )}
        </section>
    );
}

ReceiverPanel.propTypes = {
    participants: PropTypes.arrayOf(
        PropTypes.shape({
            icon: PropTypes.string.isRequired,
            isMe: PropTypes.bool.isRequired,
        }),
    ).isRequired,
    secretSanta: PropTypes.shape({
        id: PropTypes.number.isRequired,
    }).isRequired,
    receiver: PropTypes.shape({
        name: PropTypes.string.isRequired,
        last_name: PropTypes.string,
        icon: PropTypes.string.isRequired,
        revealed: PropTypes.bool.isRequired,
        lists: PropTypes.arrayOf(
            PropTypes.shape({
                id: PropTypes.number.isRequired,
                name: PropTypes.string.isRequired,
            }),
        ).isRequired,
    }).isRequired,
};
