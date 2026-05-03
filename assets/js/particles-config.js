/* 
   NB Secure Bank - Centralized Particle Configuration
   Standardizing the premium interactive background across all modules.
*/

function initParticles(theme = 'user') {
    const colors = theme === 'admin' 
        ? ["#00c3ff", "#0099ff", "#4de0ff"] // Cyan/Blue for Admin
        : ["#3b82f6", "#2563eb", "#60a5fa"]; // Blue/Royal for User

    tsParticles.load("tsparticles", {
        background: {
            color: { value: "transparent" } // Allow CSS backgrounds to show through
        },
        fpsLimit: 60,
        interactivity: {
            events: {
                onHover: {
                    enable: true,
                    mode: "grab",
                },
                resize: true,
            },
            modes: {
                grab: {
                    distance: 180,
                    links: {
                        opacity: 0.35,
                    },
                },
            },
        },
        particles: {
            color: {
                value: colors,
            },
            links: {
                color: colors[0],
                distance: 150,
                enable: true,
                opacity: 0.2,
                width: 1,
            },
            move: {
                direction: "none",
                enable: true,
                outModes: {
                    default: "bounce",
                },
                random: false,
                speed: 1,
                straight: false,
            },
            number: {
                density: {
                    enable: true,
                    area: 800,
                },
                value: 80,
            },
            opacity: {
                value: 0.4,
            },
            shape: {
                type: "circle",
            },
            size: {
                value: { min: 1, max: 3 },
            },
        },
        detectRetina: true,
    });
}
