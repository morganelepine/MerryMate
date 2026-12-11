import { Head } from "@inertiajs/react";
import PropTypes from "prop-types";
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout";
import DrawPanel from "@/Components/SecretSanta/DrawPanel";
import ExclusionsPanel from "@/Components/SecretSanta/ExclusionsPanel";
import ParticipantsPanel from "@/Components/SecretSanta/ParticipantsPanel";
import ParticipationPanel from "@/Components/SecretSanta/ParticipationPanel";
import ReceiverPanel from "@/Components/SecretSanta/ReceiverPanel";
import { subtitleOf } from "@/Components/SecretSanta/secretSantaHelpers";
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
    invitations,
    inviteUrl,
    minParticipants,
}) {
    return (
        <AuthenticatedLayout
            user={auth.user}
            title={secretSanta.name}
            subtitle={subtitleOf(secretSanta)}
        >
            <Head title={`SecretMate ~ ${secretSanta.name}`} />

            <div className={`${PAGE_BODY} space-y-6`}>
                {receiver && (
                    <ReceiverPanel
                        secretSanta={secretSanta}
                        receiver={receiver}
                        participants={participants}
                    />
                )}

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
                    invitations={invitations}
                    inviteUrl={inviteUrl}
                />

                {secretSanta.canManage && (
                    <>
                        <ExclusionsPanel
                            secretSanta={secretSanta}
                            participants={participants}
                            exclusions={exclusions}
                        />
                        <DrawPanel
                            secretSanta={secretSanta}
                            participantCount={participants.length}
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
        id: PropTypes.number.isRequired,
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
    invitations: PropTypes.array.isRequired,
    inviteUrl: PropTypes.string,
    minParticipants: PropTypes.number.isRequired,
};
