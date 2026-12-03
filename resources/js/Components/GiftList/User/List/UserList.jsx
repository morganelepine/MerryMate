import { useState } from "react";
import PropTypes from "prop-types";
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout";
import UserListHeader from "@/Components/GiftList/User/List/UserListHeader";
import { DEFAULT_GUEST_NAME } from "@/Components/GiftList/Guest/GuestListHeader";
import IdeasToReserve from "@/Components/GiftList/IdeasToReserve";
import { LIST_HEADER_BAND, LIST_WIDTH } from "@/Layouts/Partials/pageContainer";

export default function UserList({
    auth,
    list,
    ideas_available,
    ideas_reserved,
    ideas_purchased,
    brandNotes,
    isSecretSanta = false,
}) {
    const [userName, setUserName] = useState(
        isSecretSanta ? DEFAULT_GUEST_NAME : auth.user.name,
    );

    return (
        <AuthenticatedLayout
            user={auth.user}
            headerWidth={LIST_WIDTH}
            // Continues into the tabs rendered by IdeasToReserve.
            headerClassName={LIST_HEADER_BAND}
            // Lets the active tab panel stretch to the bottom of the screen.
            mainClassName="flex flex-col"
            header={
                <UserListHeader
                    auth={auth}
                    list={list}
                    setUserName={setUserName}
                    isSecretSanta={isSecretSanta}
                />
            }
        >
            <IdeasToReserve
                list={list}
                ideas_available={ideas_available}
                ideas_reserved={ideas_reserved}
                ideas_purchased={ideas_purchased}
                brandNotes={brandNotes}
                userName={userName}
            />
        </AuthenticatedLayout>
    );
}

UserList.propTypes = {
    auth: PropTypes.object.isRequired,
    list: PropTypes.object,
    ideas_available: PropTypes.array,
    ideas_reserved: PropTypes.array,
    ideas_purchased: PropTypes.array,
    brandNotes: PropTypes.objectOf(PropTypes.string),
    isSecretSanta: PropTypes.bool,
};
