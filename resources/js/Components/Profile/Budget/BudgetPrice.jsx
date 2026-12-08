import PropTypes from "prop-types";
import { formatPrice } from "@/Components/Ideas/ideaHelpers";
import {
    BUDGET_ROW_PRICE,
    myShare,
} from "@/Components/Profile/Budget/budgetHelpers";

// The user's part, with the full price below when the gift is shared.
export default function BudgetPrice({ price, shareCount = 1, className = "" }) {
    if (price <= 0) return null;

    if (shareCount <= 1) {
        return (
            <span className={`${BUDGET_ROW_PRICE} ${className}`}>
                {formatPrice(price)}
            </span>
        );
    }

    return (
        <span className={`${BUDGET_ROW_PRICE} text-right ${className}`}>
            {formatPrice(myShare(price, shareCount))}
            <span className="block text-xs font-normal text-gray-500">
                sur {formatPrice(price)}
            </span>
        </span>
    );
}

BudgetPrice.propTypes = {
    price: PropTypes.number,
    shareCount: PropTypes.number,
    className: PropTypes.string,
};
