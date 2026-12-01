import { Head, useForm } from "@inertiajs/react";
import PropTypes from "prop-types";
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout";
import PrimaryButton from "@/Components/Buttons/PrimaryButton";
import ListPicker from "@/Components/SecretSanta/ListPicker";
import { PANEL } from "@/Components/Utils/surfaces";
import { formatDetails } from "@/Components/SecretSanta/secretSantaHelpers";
import { PAGE_BODY } from "@/Layouts/Partials/pageContainer";

export default function Join({ auth, secretSanta, code, myLists }) {
    const { data, setData, post, processing, errors } = useForm({
        list_ids: [],
    });
    const subtitle = [
        `Organisé par ${secretSanta.organizer}`,
        formatDetails(secretSanta),
    ]
        .filter(Boolean)
        .join(" ~ ");

    const submit = (e) => {
        e.preventDefault();
        post(route("secret-santas.join.store", code));
    };

    return (
        <AuthenticatedLayout
            user={auth.user}
            title={secretSanta.name}
            subtitle={subtitle}
        >
            <Head title={`Secret Mate ~ ${secretSanta.name}`} />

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
                            <p className="mt-1 mb-4 text-sm text-gray-500">
                                {secretSanta.organizer} t&apos;invite à
                                participer. Personne ne saura qui t&apos;a tiré.
                            </p>
                            <ListPicker
                                lists={myLists}
                                value={data.list_ids}
                                onChange={(ids) => setData("list_ids", ids)}
                                error={errors.list_ids ?? errors["list_ids.0"]}
                            />
                            <PrimaryButton
                                size="small"
                                type="submit"
                                disabled={processing}
                                className="mt-4"
                            >
                                Participer
                            </PrimaryButton>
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
    myLists: PropTypes.array.isRequired,
};
