import { CARD_SURFACE } from "@/Components/Utils/surfaces";

const CARD = `flex gap-3 p-4 ${CARD_SURFACE}`;
// Two constants rather than an override: `items-start` added after `items-center` loses to it in the CSS.
export const LIST_CARD = `${CARD} items-center`;
export const LIST_CARD_TOP = `${CARD} items-start`;
export const LIST_CARD_HOVER = "transition hover:border-gray-300 hover:shadow";

export const formatListDate = (list) =>
    list.isEmpty
        ? `Créée le ${list.formatted_created_at}`
        : `Mise à jour le ${list.formatted_updated_at}`;

export const formatOwner = (list) =>
    [list.user_name, list.user_lastname].filter(Boolean).join(" ");
