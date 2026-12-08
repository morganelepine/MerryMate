import { useId, useRef } from "react";
import PropTypes from "prop-types";
import { useForm } from "@inertiajs/react";
import TextInput from "@/Components/Utils/TextInput";
import InputLabel from "@/Components/Utils/InputLabel";
import InputError from "@/Components/Utils/InputError";
import BudgetFormActions from "@/Components/Profile/Budget/BudgetFormActions";
import OccasionField from "@/Components/Profile/Budget/OccasionField";
import ShareFields from "@/Components/Profile/Budget/ShareFields";
import { priceToInput } from "@/Components/Ideas/ideaHelpers";
import {
    BUDGET_CARDS_TITLE_ID,
    BUDGET_FORM,
    focusById,
    matchesOccasion,
} from "@/Components/Profile/Budget/budgetHelpers";
import useEscapeToClose from "@/hooks/useEscapeToClose";

// The buyer's budget settings of a MerryMate purchase: the rest belongs to the list.
export default function MerryMatePurchaseForm({
    idea,
    title,
    occasionFilter,
    onClose,
}) {
    const id = useId();
    const formRef = useRef(null);
    const { data, setData, patch, processing, errors } = useForm({
        // Empty: falls back on the list's price.
        paid_price: priceToInput(idea.paid_price),
        occasion: idea.occasion,
        share_count: idea.share_count,
        shared_with: idea.shared_with ?? "",
    });

    useEscapeToClose(formRef, onClose);

    const submit = (e) => {
        e.preventDefault();
        patch(idea.budget_url, {
            preserveScroll: true,
            onSuccess: () => {
                onClose();
                // Moved to an occasion filtered out: its row is gone.
                if (!matchesOccasion(data.occasion, occasionFilter)) {
                    focusById(BUDGET_CARDS_TITLE_ID);
                }
            },
        });
    };

    const errorId = `${id}-price-error`;

    return (
        <form
            ref={formRef}
            onSubmit={submit}
            className={BUDGET_FORM}
            aria-label={`Modifier l'achat ${title}`}
        >
            <p className="text-sm font-bold text-orange-600 break-words">
                {title}
            </p>

            <div className="grid grid-cols-2 gap-x-4 gap-y-3">
                <div>
                    <InputLabel htmlFor={`${id}-price`} value="Prix payé (€)" />
                    <TextInput
                        id={`${id}-price`}
                        aria-invalid={Boolean(errors.paid_price)}
                        aria-describedby={
                            errors.paid_price ? errorId : undefined
                        }
                        value={data.paid_price}
                        onChange={(e) => setData("paid_price", e.target.value)}
                        inputMode="decimal"
                        placeholder={priceToInput(idea.price) || "34,99"}
                        isFocused
                        className="text-sm"
                    />
                    <InputError
                        id={errorId}
                        message={errors.paid_price}
                        className="mt-1"
                    />
                </div>

                <ShareFields
                    id={id}
                    data={data}
                    setData={setData}
                    errors={errors}
                />
            </div>

            <OccasionField
                id={`${id}-occasion`}
                value={data.occasion}
                onChange={(occasion) => setData("occasion", occasion)}
                error={errors.occasion}
            />

            <BudgetFormActions
                isEditing
                processing={processing}
                onClose={onClose}
                className="pt-4"
            />
        </form>
    );
}

MerryMatePurchaseForm.propTypes = {
    idea: PropTypes.shape({
        price: PropTypes.number,
        paid_price: PropTypes.number,
        occasion: PropTypes.string.isRequired,
        share_count: PropTypes.number.isRequired,
        shared_with: PropTypes.string,
        budget_url: PropTypes.string.isRequired,
    }).isRequired,
    title: PropTypes.string.isRequired,
    occasionFilter: PropTypes.string.isRequired,
    onClose: PropTypes.func.isRequired,
};
