import PropTypes from "prop-types";
import { useForm } from "@inertiajs/react";
import { toast } from "sonner";
import InitialsAvatar from "@/Components/Utils/InitialsAvatar";
import RemovableRow from "@/Components/Utils/RemovableRow";

export default function FollowerRow({ list, follower, onRemoved }) {
    const { delete: destroy, processing } = useForm();
    const fullName = [follower.name, follower.last_name]
        .filter(Boolean)
        .join(" ");

    const removeFollower = () =>
        destroy(
            route("lists.removeFollower", {
                list: list.id,
                follower: follower.id,
            }),
            {
                only: ["followers"],
                preserveScroll: true,
                onSuccess: () => {
                    toast.success(`${fullName} ne suit plus ta liste`);
                    onRemoved();
                },
                onError: () => toast.error("Oops, une erreur est survenue."),
            },
        );

    return (
        <RemovableRow
            avatar={
                <InitialsAvatar
                    name={follower.name}
                    lastName={follower.last_name}
                />
            }
            name={fullName}
            onConfirm={removeFollower}
            processing={processing}
        />
    );
}

FollowerRow.propTypes = {
    list: PropTypes.shape({
        id: PropTypes.number.isRequired,
    }).isRequired,
    follower: PropTypes.shape({
        id: PropTypes.number.isRequired,
        name: PropTypes.string.isRequired,
        last_name: PropTypes.string,
    }).isRequired,
    // Called once the row is gone, to move the focus somewhere else.
    onRemoved: PropTypes.func.isRequired,
};
