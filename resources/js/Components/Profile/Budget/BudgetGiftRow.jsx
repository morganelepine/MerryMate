import { useState } from "react";
import PropTypes from "prop-types";
import { router } from "@inertiajs/react";
import GiftStatusBadge from "@/Components/Profile/Budget/GiftStatusBadge";
import BudgetGiftForm from "@/Components/Profile/Budget/BudgetGiftForm";
import BudgetPrice from "@/Components/Profile/Budget/BudgetPrice";
import useDisclosure from "@/hooks/useDisclosure";
import {
    BUDGET_ROW,
    BUDGET_ROW_BUTTON,
    BUDGET_ROW_CLICKABLE,
    BUDGET_ROW_LAYOUT,
    BUDGET_ROW_TEXT,
    GIFT_STATUSES,
    shareLabel,
} from "@/Components/Profile/Budget/budgetHelpers";

export default function BudgetGiftRow({
    gift,
    recipient,
    year,
    occasionFilter,
}) {
    const { isOpen, open, close, triggerRef } = useDisclosure();
    const [toggling, setToggling] = useState(false);

    const toggleStatus = () =>
        router.patch(
            route("budget-gifts.status", gift.id),
            {},
            {
                preserveScroll: true,
                onStart: () => setToggling(true),
                onFinish: () => setToggling(false),
            },
        );

    if (isOpen) {
        return (
            <li className={BUDGET_ROW}>
                <BudgetGiftForm
                    recipient={recipient}
                    year={year}
                    gift={gift}
                    occasionFilter={occasionFilter}
                    onClose={close}
                />
            </li>
        );
    }

    return (
        <li className={`${BUDGET_ROW} ${BUDGET_ROW_CLICKABLE}`}>
            <div className={BUDGET_ROW_LAYOUT}>
                <GiftStatusBadge
                    status={gift.status}
                    giftTitle={gift.title}
                    onToggle={toggleStatus}
                    disabled={toggling}
                />
                <div className={BUDGET_ROW_TEXT}>
                    <button
                        ref={triggerRef}
                        type="button"
                        onClick={open}
                        aria-label={`Modifier le cadeau ${gift.title}`}
                        className={BUDGET_ROW_BUTTON}
                    >
                        {gift.title}
                    </button>
                    {gift.share_count > 1 && (
                        <p className="text-xs text-gray-500">
                            {shareLabel(gift)}
                        </p>
                    )}
                </div>
                <BudgetPrice
                    price={gift.price}
                    shareCount={gift.share_count}
                    className={gift.status === "idea" ? "text-orange-700" : ""}
                />
            </div>
        </li>
    );
}

BudgetGiftRow.propTypes = {
    gift: PropTypes.shape({
        id: PropTypes.number.isRequired,
        title: PropTypes.string.isRequired,
        price: PropTypes.number,
        status: PropTypes.oneOf(GIFT_STATUSES).isRequired,
        share_count: PropTypes.number.isRequired,
        shared_with: PropTypes.string,
    }).isRequired,
    recipient: PropTypes.shape({
        id: PropTypes.number.isRequired,
        name: PropTypes.string.isRequired,
    }).isRequired,
    year: PropTypes.number.isRequired,
    occasionFilter: PropTypes.string.isRequired,
};
