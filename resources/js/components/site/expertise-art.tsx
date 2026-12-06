const art: Record<string, { bg: string; body: React.ReactNode }> = {
    audit: {
        bg: '#32407A',
        body: (
            <>
                <rect x="58" y="12" width="64" height="88" rx="4" fill="#fff" />
                <path
                    d="M68 30h30M68 46h40M68 62h34M68 78h26"
                    stroke="#B9C3E6"
                    strokeWidth="4"
                    strokeLinecap="round"
                />
                <path
                    className="art-draw"
                    pathLength={1}
                    d="M104 28l5 5 9-10"
                    stroke="#32407A"
                    strokeWidth="4"
                    fill="none"
                />
                <g className="art-sweep">
                    <circle
                        cx="128"
                        cy="62"
                        r="22"
                        fill="#fff"
                        fillOpacity=".3"
                        stroke="#E8AD90"
                        strokeWidth="6"
                    />
                    <path
                        d="M144 78l20 20"
                        stroke="#E8AD90"
                        strokeWidth="8"
                        strokeLinecap="round"
                    />
                </g>
            </>
        ),
    },
    tax: {
        bg: '#232C52',
        body: (
            <>
                <rect x="68" y="10" width="64" height="92" rx="7" fill="#fff" />
                <rect
                    x="76"
                    y="18"
                    width="48"
                    height="18"
                    rx="3"
                    fill="#32407A"
                />
                <text
                    x="118"
                    y="32"
                    fontSize="13"
                    fill="#fff"
                    textAnchor="end"
                    fontFamily="Georgia,serif"
                >
                    12.5%
                </text>
                <g fill="#DFE3F3">
                    {[44, 62, 80].flatMap((y) =>
                        [76, 94, 112].map((x) => (
                            <rect
                                key={`${x}-${y}`}
                                x={x}
                                y={y}
                                width="12"
                                height="12"
                                rx="2"
                                className={
                                    x === 112 && y === 80
                                        ? 'art-pop'
                                        : undefined
                                }
                                fill={
                                    x === 112 && y === 80
                                        ? '#E8AD90'
                                        : undefined
                                }
                            />
                        )),
                    )}
                </g>
            </>
        ),
    },
    advisory: {
        bg: '#32407A',
        body: (
            <>
                <g fill="#DFE3F3" className="art-bars">
                    <rect x="46" y="72" width="20" height="28" rx="2" />
                    <rect x="78" y="56" width="20" height="44" rx="2" />
                    <rect x="110" y="40" width="20" height="60" rx="2" />
                    <rect x="142" y="24" width="20" height="76" rx="2" />
                </g>
                <path
                    className="art-draw"
                    pathLength={1}
                    d="M42 62l38-16 30-14 40-20"
                    stroke="#E8AD90"
                    strokeWidth="5"
                    fill="none"
                    strokeLinecap="round"
                />
                <path d="M150 8l18 4-8 16z" fill="#E8AD90" />
            </>
        ),
    },
    risk: {
        bg: '#232C52',
        body: (
            <>
                <path
                    d="M100 10l42 14v30c0 24-18 38-42 46-24-8-42-22-42-46V24z"
                    fill="#32407A"
                    stroke="#E8AD90"
                    strokeWidth="4"
                    strokeLinejoin="round"
                />
                <rect x="86" y="52" width="28" height="22" rx="3" fill="#fff" />
                <path
                    className="art-shackle"
                    d="M92 52v-8a8 8 0 0116 0v8"
                    stroke="#fff"
                    strokeWidth="4"
                    fill="none"
                />
                <circle cx="100" cy="62" r="3.5" fill="#232C52" />
            </>
        ),
    },
};

export function ExpertiseArt({ slug }: { slug: string }) {
    const a = art[slug] ?? art.risk;

    return (
        <svg
            viewBox="0 0 200 110"
            preserveAspectRatio="xMidYMid slice"
            aria-hidden="true"
            className="block size-full"
        >
            <rect width="200" height="110" fill={a.bg} />
            {a.body}
        </svg>
    );
}
