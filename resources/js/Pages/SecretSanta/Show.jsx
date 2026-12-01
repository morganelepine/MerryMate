import { Head } from "@inertiajs/react";
import PropTypes from "prop-types";
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout";
import DrawPanel from "@/Components/SecretSanta/DrawPanel";
import ExclusionsPanel from "@/Components/SecretSanta/ExclusionsPanel";
import ParticipantsPanel from "@/Components/SecretSanta/ParticipantsPanel";
import ParticipationPanel from "@/Components/SecretSanta/ParticipationPanel";
import ReceiverPanel from "@/Components/SecretSanta/ReceiverPanel";
import { formatDetails } from "@/Components/SecretSanta/secretSantaHelpers";
import { PAGE_BODY } from "@/Layouts/Partials/pageContainer";

export default function Show({
    auth,
    secretSanta,
    participants,
    me,
    myLists,
    receiver,
    exclusions,
    invitableUsers,
    inviteUrl,
    minParticipants,
}) {
    const details = formatDetails(secretSanta);
    const subtitle = [`Organisé par ${secretSanta.organizer}`, details]
        .filter(Boolean)
        .join(" ~ ");
    // Only the accepted participants can take part in exclusions and the draw.
    const accepted = participants.filter(
        (participant) => participant.status === "accepted",
    );

    return (
        <AuthenticatedLayout
            user={auth.user}
            title={secretSanta.name}
            subtitle={subtitle}
        >
            <Head title={`Secret Mate ~ ${secretSanta.name}`} />

            <div className={`${PAGE_BODY} space-y-6`}>
                {receiver && <ReceiverPanel receiver={receiver} />}

                {me && (
                    <ParticipationPanel
                        secretSanta={secretSanta}
                        me={me}
                        myLists={myLists}
                    />
                )}

                <ParticipantsPanel
                    secretSanta={secretSanta}
                    participants={participants}
                    invitableUsers={invitableUsers}
                    inviteUrl={inviteUrl}
                />

                {secretSanta.canManage && (
                    <>
                        <ExclusionsPanel
                            secretSanta={secretSanta}
                            participants={accepted}
                            exclusions={exclusions}
                        />
                        <DrawPanel
                            secretSanta={secretSanta}
                            participants={participants}
                            minParticipants={minParticipants}
                        />
                    </>
                )}
            </div>
        </AuthenticatedLayout>
    );
}

Show.propTypes = {
    auth: PropTypes.object.isRequired,
    secretSanta: PropTypes.shape({
        name: PropTypes.string.isRequired,
        organizer: PropTypes.string.isRequired,
        canManage: PropTypes.bool.isRequired,
    }).isRequired,
    participants: PropTypes.array.isRequired,
    me: PropTypes.object,
    myLists: PropTypes.array.isRequired,
    receiver: PropTypes.object,
    exclusions: PropTypes.array.isRequired,
    invitableUsers: PropTypes.array.isRequired,
    inviteUrl: PropTypes.string,
    minParticipants: PropTypes.number.isRequired,
};
