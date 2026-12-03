import { formatPrice } from "@/Components/Ideas/ideaHelpers";

export const fullName = (person) =>
    [person.name, person.last_name].filter(Boolean).join(" ");

const DATE_FORMAT = new Intl.DateTimeFormat("fr-FR", {
    day: "numeric",
    month: "long",
    year: "numeric",
});

// ["Budget 30 €", "Échange le 24 décembre 2026"], without the missing ones.
export const detailLines = ({ budget, exchangeDate }) =>
    [
        budget !== null && `Budget ${formatPrice(Number(budget))}`,
        // Noon avoids a timezone shift to the day before.
        exchangeDate &&
            `Échange le ${DATE_FORMAT.format(new Date(exchangeDate + "T12:00:00"))}`,
    ].filter(Boolean);

export const subtitleOf = (secretSanta) =>
    [`Organisé par ${secretSanta.organizer}`, ...detailLines(secretSanta)].join(
        " ~ ",
    );

export const formatParticipantCount = (count) =>
    count > 1 ? `${count} participant·e·s` : `${count} participant·e`;

// Reveals then skip their animation and happen on the first tap.
export const prefersReducedMotion = () =>
    globalThis.matchMedia?.("(prefers-reduced-motion: reduce)").matches;
