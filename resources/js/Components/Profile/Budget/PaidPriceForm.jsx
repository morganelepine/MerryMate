import { useId, useRef } from "react";
import PropTypes from "prop-types";
import { useForm } from "@inertiajs/react";
import TextInput from "@/Components/Utils/TextInput";
import InputLabel from "@/Components/Utils/InputLabel";
import InputError from "@/Components/Utils/InputError";
import BudgetFormActions from "@/Components/Profile/Budget/BudgetFormActions";
import { priceToInput } from "@/Components/Ideas/ideaHelpers";
import { BUDGET_FORM } from "@/Components/Profile/Budget/budgetHelpers";
import useEscapeToClose from "@/hooks/useEscapeToClose";

// Price actually paid for a MerryMate purchase: missing from the list, or shipping on top.
export default function PaidPriceForm({ idea, title, onClose }) {
    const id = useId();
    const formRef = useRef(null);
    const { data, setData, patch, processing, errors } = useForm({
        paid_price: priceToInput(idea.paid_price),
    });

    useEscapeToClose(formRef, onClose);

    const submit = (e) => {
        e.preventDefault();
        patch(idea.budget_url, { preserveScroll: true, onSuccess: onClose });
    };

    const hintId = `${id}-hint`;
    const errorId = `${id}-error`;

    return (
        <form
            ref={formRef}
            onSubmit={submit}
            className={`${BUDGET_FORM} mt-3`}
            aria-label={`Prix payé pour ${title}`}
        >
            <div>
                <InputLabel htmlFor={id} value="Prix payé (€)" />
                <TextInput
                    id={id}
                    aria-invalid={Boolean(errors.paid_price)}
                    aria-describedby={
                        errors.paid_price ? `${hintId} ${errorId}` : hintId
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

            <BudgetFormActions
                isEditing
                processing={processing}
                onClose={onClose}
            />
        </form>
    );
}

PaidPriceForm.propTypes = {
    idea: PropTypes.shape({
        price: PropTypes.number,
        paid_price: PropTypes.number,
        budget_url: PropTypes.string.isRequired,
    }).isRequired,
    title: PropTypes.string.isRequired,
    onClose: PropTypes.func.isRequired,
};
