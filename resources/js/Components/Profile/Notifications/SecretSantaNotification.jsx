import PropTypes from "prop-types";
import { Link } from "@inertiajs/react";
import NotificationItem from "@/Components/Profile/Notifications/Utils/NotificationItem";

// Invitation to a Secret Santa, or its draw being done: both lead to its page.
export default function SecretSantaNotification({ notification }) {
    const { organizer, secretSanta, secretSantaId } = notification.data;
    const isInvitation = notification.type === "secret-santa-invitation";

    return (
        <NotificationItem
            notification={notification}
            icon="gift"
            tone={isInvitation ? "orange" : "sage"}
            footer={
                <Link
                    href={route("secret-santas.show", secretSantaId)}
                    className="mt-2 inline-block text-sm text-orange-700 underline underline-offset-2 hover:text-orange-900 rounded focus:outline-none focus-visible:ring-2 focus-visible:ring-orange-300"
                >
                    {isInvitation ? "Répondre" : "Découvrir qui j'ai tiré"}
                    <span className="sr-only"> : {secretSanta}</span>
                </Link>
            }
        >
            {isInvitation ? (
                <>
                    <span className="font-medium">{organizer}</span>{" "}
                    t&apos;invite au tirage{" "}
                </>
            ) : (
                "Le tirage a eu lieu pour "
            )}
            <span className="font-medium">{secretSanta}</span>
        </NotificationItem>
    );
}

SecretSantaNotification.propTypes = {
    notification: PropTypes.shape({
        type: PropTypes.string.isRequired,
        data: PropTypes.shape({
            organizer: PropTypes.string,
            secretSanta: PropTypes.string.isRequired,
            secretSantaId: PropTypes.number.isRequired,
        }).isRequired,
    }).isRequired,
};
