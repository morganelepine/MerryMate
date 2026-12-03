const COLORS = [
    "bg-orange-600",
    "bg-orange-500",
    "bg-orange-400",
    "bg-orange-300",
    "bg-orange-200",
];
const COUNT = 28;
// How far a piece flies from the cat, in pixels.
const MIN_DISTANCE = 40;
const MAX_DISTANCE = 110;

const between = (min, max) => min + Math.random() * (max - min);

// Drawn once per page load: each piece gets its own direction, distance and spin.
const PIECES = Array.from({ length: COUNT }, (_, i) => {
    const angle = between(0, 2 * Math.PI);
    const distance = between(MIN_DISTANCE, MAX_DISTANCE);
    return {
        id: i,
        color: COLORS[i % COLORS.length],
        x: `${Math.round(Math.cos(angle) * distance)}px`,
        y: `${Math.round(Math.sin(angle) * distance)}px`,
        spin: `${Math.round(between(-720, 720))}deg`,
    };
});

export default function Confetti() {
    return (
        <span
            aria-hidden="true"
            className="pointer-events-none absolute left-1/2 top-1/2 motion-reduce:hidden"
        >
            {PIECES.map((piece) => (
                <span
                    key={piece.id}
                    className={`absolute h-3 w-1.5 rounded animate-confetti ${piece.color}`}
                    style={{
                        "--x": piece.x,
                        "--y": piece.y,
                        "--spin": piece.spin,
                    }}
                />
            ))}
        </span>
    );
}
