import { useState } from "react";
import PropTypes from "prop-types";
import { prefersReducedMotion } from "@/Components/SecretSanta/secretSantaHelpers";

// Enough cats to feel like a spin, even in a small draw.
const MIN_ITEMS = 24;

const pick = (items) => items[Math.floor(Math.random() * items.length)];

// The other participants' cats go by, the reel stopping on the drawn one.
// Built backwards from it, never twice the same cat in a row.
const buildReel = (icon, icons) => {
    const length = Math.max(MIN_ITEMS, icons.length * 2);
    const reel = [icon];
    while (reel.length < length) {
        const others = icons.filter((cat) => cat !== reel[0]);
        reel.unshift(others.length > 0 ? pick(others) : reel[0]);
    }
    return reel;
};

export default function RevealSlot({ icon, icons, onReveal }) {
    const [reel] = useState(() => buildReel(icon, icons));
    const [spinning, setSpinning] = useState(false);

    const spin = () => {
        if (prefersReducedMotion()) {
            onReveal();
            return;
        }
        setSpinning(true);
    };

    // The question comes first on the reel, then the cats. Percent of the reel's
    // own height, so it doesn't depend on the item size.
    const offset = spinning ? (reel.length / (reel.length + 1)) * 100 : 0;

    return (
        <div className="mt-4 flex justify-center">
            <button
                type="button"
                onClick={spin}
                disabled={spinning}
                // Starts with the visible text, as speech users will say it.
                aria-label="Ho! Ho! Ho! Découvrir qui j'ai tiré"
                // Breathes gently until clicked, to show it is the thing to press.
                className={`h-32 w-32 overflow-hidden rounded-full bg-orange-600 shadow-md transition hover:bg-orange-700 motion-safe:hover:scale-105 disabled:hover:scale-100 disabled:hover:bg-orange-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-orange-300 focus-visible:ring-offset-2 ${spinning ? "" : "motion-safe:animate-nudge hover:animate-none"}`}
            >
                <span
                    className="block"
                    onTransitionEnd={onReveal}
                    style={{
                        transform: `translateY(-${offset}%)`,
                        transition: spinning
                            ? "transform 3s cubic-bezier(0.15, 0.6, 0.2, 1)"
                            : "none",
                    }}
                >
                    <span className="flex h-32 w-32 items-center justify-center p-4 text-center font-yeseva text-lg leading-tight text-white">
                        Ho!
                        <br />
                        Ho!
                        <br />
                        Ho!
                    </span>
                    {reel.map((cat, index) => (
                        <img
                            // Cats repeat along the reel: the position tells them apart.
                            key={index}
                            src={`/images/secret-mate/${cat}.svg`}
                            alt=""
                            decoding="async"
                            className="h-32 w-32 object-contain p-2"
                        />
                    ))}
                </span>
            </button>
            <p aria-live="polite" className="sr-only">
                {spinning ? "Ça tourne…" : ""}
            </p>
        </div>
    );
}

RevealSlot.propTypes = {
    icon: PropTypes.string.isRequired,
    icons: PropTypes.arrayOf(PropTypes.string).isRequired,
    onReveal: PropTypes.func.isRequired,
};
