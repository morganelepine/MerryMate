import PropTypes from "prop-types";

const SIZES = {
    md: "h-14 w-14",
    lg: "h-24 w-24",
};

// Decorative: the participant's name is always written next to it.
// The cats are tall portraits: shown whole, shrunk to the circle's height.
export default function ParticipantAvatar({ icon, size = "md" }) {
    return (
        <span
            aria-hidden="true"
            className={`${SIZES[size]} block shrink-0 overflow-hidden rounded-full bg-orange-50 ring-1 ring-orange-200`}
        >
            <img
                src={`/images/secret-mate/${icon}.svg`}
                alt=""
                loading="lazy"
                decoding="async"
                className="h-full w-full object-contain py-1.5"
            />
        </span>
    );
}

ParticipantAvatar.propTypes = {
    icon: PropTypes.string.isRequired,
    size: PropTypes.oneOf(Object.keys(SIZES)),
};
