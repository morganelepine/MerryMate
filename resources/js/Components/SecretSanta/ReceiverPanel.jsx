import PropTypes from "prop-types";
import { Link } from "@inertiajs/react";
import CardArrow from "@/Components/GiftList/CardArrow";
import InitialsAvatar from "@/Components/Utils/InitialsAvatar";
import { LIST_CARD, LIST_CARD_HOVER } from "@/Components/GiftList/listCard";
import { PANEL } from "@/Components/Utils/surfaces";
import { fullName } from "@/Components/SecretSanta/secretSantaHelpers";

export default function ReceiverPanel({ receiver }) {
    const name = fullName(receiver);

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
            <p className="mt-3 flex items-center gap-3 text-lg font-semibold text-gray-900">
                <InitialsAvatar
                    name={receiver.name}
                    lastName={receiver.last_name}
                />
                {name}
            </p>
            <p className="mt-2 text-sm text-gray-500">
                Chut ! {receiver.name} ne sait pas que c&apos;est toi qui lui
                offre un cadeau.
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
    receiver: PropTypes.shape({
        name: PropTypes.string.isRequired,
        last_name: PropTypes.string,
        lists: PropTypes.arrayOf(
            PropTypes.shape({
                id: PropTypes.number.isRequired,
                name: PropTypes.string.isRequired,
            }),
        ).isRequired,
    }).isRequired,
};
