import { Head, useForm } from "@inertiajs/react";
import PropTypes from "prop-types";
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout";
import PrimaryButton from "@/Components/Buttons/PrimaryButton";
import InputError from "@/Components/Utils/InputError";
import { PANEL } from "@/Components/Utils/surfaces";
import { subtitleOf } from "@/Components/SecretSanta/secretSantaHelpers";
import { PAGE_BODY } from "@/Layouts/Partials/pageContainer";

export default function Join({ auth, secretSanta, code }) {
    const { post, processing, errors } = useForm();

    const submit = (e) => {
        e.preventDefault();
        post(route("secret-santas.join.store", code));
    };

    return (
        <AuthenticatedLayout
            user={auth.user}
            title={secretSanta.name}
            subtitle={subtitleOf(secretSanta)}
        >
            <Head title={`SecretMate ~ ${secretSanta.name}`} />

            <div className={PAGE_BODY}>
                <section className={PANEL}>
                    {secretSanta.isDrawn ? (
                        <p className="text-gray-700">
                            Le tirage a déjà eu lieu : il n&apos;est plus
                            possible de le rejoindre.
                        </p>
                    ) : (
                        <form onSubmit={submit}>
                            <h2 className="font-yeseva text-xl text-gray-900">
                                Rejoindre le tirage
                            </h2>
                            <p className="mt-2 text-sm text-gray-500">
                                {secretSanta.organizer} t'invite à participer au
                                SecretMate « {secretSanta.name} ».
                            </p>
                            <p className="mt-1 text-sm text-gray-500">
                                Tu pourras ensuite sélectionner les listes à
                                partager et voir les autres participant·e·s.
                            </p>
                            <PrimaryButton
                                size="small"
                                type="submit"
                                disabled={processing}
                                className="mt-4"
                            >
                                Participer
                            </PrimaryButton>
                            <InputError
                                message={errors.join}
                                className="mt-2"
                            />
                        </form>
                    )}
                </section>
            </div>
        </AuthenticatedLayout>
    );
}

Join.propTypes = {
    auth: PropTypes.object.isRequired,
    secretSanta: PropTypes.shape({
        name: PropTypes.string.isRequired,
        organizer: PropTypes.string.isRequired,
        isDrawn: PropTypes.bool.isRequired,
    }).isRequired,
    code: PropTypes.string.isRequired,
};
