import { formatPrice } from "@/Components/Ideas/ideaHelpers";

export const fullName = (person) =>
    [person.name, person.last_name].filter(Boolean).join(" ");

const DATE_FORMAT = new Intl.DateTimeFormat("fr-FR", {
    day: "numeric",
    month: "long",
    year: "numeric",
});

// "Budget 30 € ~ Échange le 24 décembre 2026", or an empty string.
export const formatDetails = ({ budget, exchangeDate }) =>
    [
        budget !== null && `Budget ${formatPrice(Number(budget))}`,
        // Noon avoids a timezone shift to the day before.
        exchangeDate &&
            `Échange le ${DATE_FORMAT.format(new Date(exchangeDate + "T12:00:00"))}`,
    ]
        .filter(Boolean)
        .join(" ~ ");

export const STATUS_LABELS = {
    invited: "Invitation en attente",
    accepted: "Participe",
};

// Small inline action next to a row ("Retirer", "Supprimer").
export const ROW_ACTION =
    "shrink-0 px-1 py-1 text-sm text-orange-700 hover:text-orange-900 hover:underline underline-offset-2 rounded focus:outline-none focus-visible:ring-2 focus-visible:ring-orange-300";
