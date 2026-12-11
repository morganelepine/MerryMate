import { Head } from "@inertiajs/react";
import PropTypes from "prop-types";
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout";
import DrawPanel from "@/Components/SecretSanta/DrawPanel";
import ExclusionsPanel from "@/Components/SecretSanta/ExclusionsPanel";
import ParticipantsPanel from "@/Components/SecretSanta/ParticipantsPanel";
import ParticipationPanel from "@/Components/SecretSanta/ParticipationPanel";
import ReceiverPanel from "@/Components/SecretSanta/ReceiverPanel";
import SecretSantaForm from "@/Components/SecretSanta/SecretSantaForm";
import OutlineButton from "@/Components/Buttons/OutlineButton";
import Modal from "@/Components/Utils/Modal";
import useDisclosure from "@/hooks/useDisclosure";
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
    const edit = useDisclosure();

    return (
        <AuthenticatedLayout
            user={auth.user}
            title={secretSanta.name}
            subtitle={subtitleOf(secretSanta)}
            actions={
                secretSanta.canEdit && (
                    <OutlineButton size="medium" onClick={edit.open}>
                        Modifier
                    </OutlineButton>
                )
            }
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
                            invitationCount={invitations.length}
                            minParticipants={minParticipants}
                        />
                    </>
                )}
            </div>

            <Modal show={edit.isOpen} onClose={edit.close} maxWidth="lg">
                <div className="p-6">
                    <Modal.Title
                        as="h2"
                        className="font-yeseva text-xl text-gray-900"
                    >
                        Modifier le tirage
                    </Modal.Title>
                    <SecretSantaForm
                        secretSanta={secretSanta}
                        onClose={edit.close}
                    />
                </div>
            </Modal>
        </AuthenticatedLayout>
    );
}

Show.propTypes = {
    auth: PropTypes.object.isRequired,
    secretSanta: PropTypes.shape({
        id: PropTypes.number.isRequired,
        name: PropTypes.string.isRequired,
        organizer: PropTypes.string.isRequired,
        canEdit: PropTypes.bool.isRequired,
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
