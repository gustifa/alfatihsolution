// resources/js/Components/Animations.jsx

export const DEFAULT_VIEWPORT = {
    once: true,
    amount: 0.2,
};

export const fadeInUp = {
    hidden: { opacity: 0, y: 40 },
    visible: {
        opacity: 1,
        y: 0,
        transition: { duration: 0.6, ease: "easeOut" },
    },
};

export const staggerContainer = {
    hidden: { opacity: 0 },
    visible: {
        opacity: 1,
        transition: { staggerChildren: 0.2 },
    },
};

export const getMotionVariants = (prefersReducedMotion = false) => {
    if (prefersReducedMotion) {
        return {
            fadeInUp: {
                hidden: { opacity: 1, y: 0 },
                visible: { opacity: 1, y: 0, transition: { duration: 0 } },
            },
            staggerContainer: {
                hidden: { opacity: 1 },
                visible: { opacity: 1, transition: { staggerChildren: 0 } },
            },
        };
    }

    return { fadeInUp, staggerContainer };
};