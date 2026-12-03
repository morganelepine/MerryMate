import PropTypes from "prop-types";
import { Link } from "@inertiajs/react";
import NotificationItem from "@/Components/Profile/Notifications/Utils/NotificationItem";

export default function SecretSantaNotification({ notification }) {
    const { secretSanta, secretSantaId } = notification.data;

    return (
        <NotificationItem
            notification={notification}
            icon="gift"
            tone="sage"
            footer={
                <Link
                    href={route("secret-santas.show", secretSantaId)}
                    className="mt-2 inline-block text-sm text-orange-700 underline underline-offset-2 hover:text-orange-900 rounded focus:outline-none focus-visible:ring-2 focus-visible:ring-orange-300"
                >
                    Découvrir qui j&apos;ai tiré
                    <span className="sr-only"> : {secretSanta}</span>
                </Link>
            }
        >
            Le tirage a eu lieu pour{" "}
            <span className="font-medium">{secretSanta}</span>
        </NotificationItem>
    );
}

SecretSantaNotification.propTypes = {
    notification: PropTypes.shape({
        data: PropTypes.shape({
            secretSanta: PropTypes.string.isRequired,
            secretSantaId: PropTypes.number.isRequired,
        }).isRequired,
    }).isRequired,
};
