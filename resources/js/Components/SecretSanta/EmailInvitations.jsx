import PropTypes from "prop-types";
import { useForm } from "@inertiajs/react";
import { toast } from "sonner";
import PrimaryButton from "@/Components/Buttons/PrimaryButton";
import InitialsAvatar from "@/Components/Utils/InitialsAvatar";
import InputError from "@/Components/Utils/InputError";
import RemovableRow from "@/Components/Utils/RemovableRow";
import TextInput from "@/Components/Utils/TextInput";
import OutlineButton from "@/Components/Buttons/OutlineButton";
import useFieldProps from "@/hooks/useFieldProps";
import useRemoveRow from "@/hooks/useRemoveRow";

function InvitationRow({ secretSanta, invitation, titleId }) {
    const { remove: cancel, processing } = useRemoveRow(
        route("secret-santas.invitations.destroy", {
            secretSanta: secretSanta.id,
            invitation: invitation.id,
        }),
        {
            successMessage: `Invitation de ${invitation.name} annulée`,
            focusId: titleId,
        },
    );

    return (
        <RemovableRow
            avatar={<InitialsAvatar name={invitation.name} />}
            name={invitation.name}
            details={
                <span className="block break-all text-sm text-gray-500">
                    {invitation.email} ~ en attente
                </span>
            }
            onConfirm={cancel}
            processing={processing}
        />
    );
}

InvitationRow.propTypes = {
    secretSanta: PropTypes.shape({ id: PropTypes.number.isRequired })
        .isRequired,
    invitation: PropTypes.shape({
        id: PropTypes.number.isRequired,
        name: PropTypes.string.isRequired,
        email: PropTypes.string.isRequired,
    }).isRequired,
    titleId: PropTypes.string.isRequired,
};

// For people whose lists the organizer doesn't follow, with or without an account.
export default function EmailInvitations({
    secretSanta,
    invitations,
    shareInvite,
    titleId,
}) {
    const form = useForm({
        name: "",
        email: "",
    });
    const { data, post, processing, errors, reset } = form;
    const { field, errorId } = useFieldProps(form);

    const submit = (e) => {
        e.preventDefault();
        post(route("secret-santas.invitations.store", secretSanta.id), {
            preserveScroll: true,
            onSuccess: () => {
                toast.success(`Invitation envoyée à ${data.name}`);
                reset();
            },
        });
    };

    return (
        <div>
            {invitations.length > 0 && (
                <>
                    <h3 className="text-sm font-medium text-gray-800">
                        Invitations envoyées
                    </h3>
                    <ul className="mb-4 divide-y divide-gray-100">
                        {invitations.map((invitation) => (
                            <InvitationRow
                                key={invitation.id}
                                secretSanta={secretSanta}
                                invitation={invitation}
                                titleId={titleId}
                            />
                        ))}
                    </ul>
                </>
            )}

            <form onSubmit={submit}>
                <fieldset>
                    <legend className="text-sm font-medium text-gray-800">
                        Inviter par e-mail
                    </legend>
                    <div className="mt-2 grid gap-3 sm:grid-cols-2">
                        <div>
                            <TextInput
                                {...field("email")}
                                required
                                // The placeholder alone is not a label.
                                aria-label="E-mail"
                                type="email"
                                maxLength={255}
                                autoComplete="off"
                                placeholder="E-mail"
                            />
                            <InputError
                                id={errorId("email")}
                                message={errors.email}
                                className="mt-1"
                            />
                        </div>
                        <div>
                            <TextInput
                                {...field("name")}
                                required
                                aria-label="Prénom"
                                maxLength={255}
                                autoComplete="off"
                                placeholder="Prénom"
                            />
                            <InputError
                                id={errorId("name")}
                                message={errors.name}
                                className="mt-1"
                            />
                        </div>
                    </div>
                </fieldset>
                <div className="flex justify-center sm:justify-start items-center gap-3 mt-4">
                    <PrimaryButton
                        size="small"
                        type="submit"
                        disabled={processing}
                    >
                        Envoyer l&apos;invitation
                    </PrimaryButton>
                    <p className="text-sm text-gray-600">Ou</p>
                    <OutlineButton
                        size="small"
                        color="orange"
                        onClick={shareInvite}
                    >
                        Partager le lien d&apos;invitation
                    </OutlineButton>
                </div>
            </form>
        </div>
    );
}

EmailInvitations.propTypes = {
    secretSanta: PropTypes.shape({ id: PropTypes.number.isRequired })
        .isRequired,
    invitations: PropTypes.arrayOf(PropTypes.object).isRequired,
    shareInvite: PropTypes.func.isRequired,
    // Where the focus lands once an invitation is cancelled.
    titleId: PropTypes.string.isRequired,
};
