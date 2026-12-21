import { router } from '@inertiajs/vue3';
import type { App, DirectiveBinding } from 'vue';

export interface StudySyncMotionOptions {
    contentSelector?: string;
    barColor?: string;
    enterDurationMs?: number;
}

export const studySyncMotionPlugin = {
    install(app: App, options: StudySyncMotionOptions = {}) {
        if (typeof window === 'undefined' || typeof document === 'undefined') {
            return;
        }

        const contentSelector =
            options.contentSelector ??
            '[data-inertia-page], main, [data-slot="sidebar-inset"]';
        const barColor = options.barColor ?? '#D4A843';
        const enterDurationMs = options.enterDurationMs ?? 380;

        const styleId = 'studysync-motion-styles';
        if (!document.getElementById(styleId)) {
            const style = document.createElement('style');
            style.id = styleId;
            style.textContent = `
                @keyframes ssBarSlide {
                    0% { transform: translateX(-100%); }
                    100% { transform: translateX(350%); }
                }
                @keyframes ssPageEnter {
                    0% { opacity: 0; transform: translateY(10px); }
                    100% { opacity: 1; transform: translateY(0); }
                }
                @keyframes ssRevealIn {
                    0% { opacity: 0; transform: translateY(16px); }
                    100% { opacity: 1; transform: translateY(0); }
                }
                #ss-top-progress {
                    position: fixed;
                    inset: 0 0 auto 0;
                    height: 3px;
                    z-index: 9999;
                    pointer-events: none;
                    background: rgba(15, 31, 66, 0.18);
                    opacity: 0;
                    transition: opacity 160ms ease;
                    overflow: hidden;
                }
                #ss-top-progress.is-active {
                    opacity: 1;
                }
                #ss-top-progress::after {
                    content: "";
                    display: block;
                    height: 100%;
                    width: 35%;
                    background: linear-gradient(90deg, transparent, ${barColor}, #E0B756);
                    animation: ssBarSlide 0.9s cubic-bezier(0.4, 0, 0.2, 1) infinite;
                }
                .ss-page-enter {
                    animation: ssPageEnter ${enterDurationMs}ms cubic-bezier(0.22, 1, 0.36, 1) both;
                }
                .reveal-item {
                    opacity: 0;
                    transform: translateY(16px);
                }
                .reveal-item.is-visible {
                    animation: ssRevealIn 0.52s cubic-bezier(0.22, 1, 0.36, 1) both;
                    animation-delay: var(--stagger-delay, 0ms);
                }
                [data-no-motion],
                [data-no-motion] * {
                    animation: none !important;
                }
                @media (prefers-reduced-motion: reduce) {
                    #ss-top-progress::after,
                    .ss-page-enter,
                    .reveal-item,
                    .reveal-item.is-visible {
                        animation: none !important;
                        opacity: 1 !important;
                        transform: none !important;
                    }
                }
            `;
            document.head.appendChild(style);
        }

        let barEl = document.getElementById('ss-top-progress');
        if (!barEl) {
            barEl = document.createElement('div');
            barEl.id = 'ss-top-progress';
            document.body.appendChild(barEl);
        }

        const revealItems = new Set<HTMLElement>();
        let observer: IntersectionObserver | null = null;
        let lastEnterTarget: HTMLElement | null = null;

        const isMotionIgnored = (el: HTMLElement) =>
            Boolean(el.closest('[data-no-motion], header'));

        const isNearViewport = (el: HTMLElement) => {
            const rect = el.getBoundingClientRect();
            const vh =
                window.innerHeight || document.documentElement.clientHeight;
            return rect.top < vh + 40 && rect.bottom > -40;
        };

        const playReveal = (el: HTMLElement) => {
            el.classList.remove('is-visible');
            void el.offsetWidth;
            el.classList.add('is-visible');
        };

        const ensureObserver = () => {
            if (observer) return observer;
            observer = new IntersectionObserver(
                (entries) => {
                    for (const entry of entries) {
                        if (entry.isIntersecting) {
                            const el = entry.target as HTMLElement;
                            playReveal(el);
                            observer?.unobserve(el);
                        }
                    }
                },
                { threshold: 0.05, rootMargin: '0px 0px -10px 0px' },
            );
            return observer;
        };

        const pruneDisconnectedReveals = () => {
            revealItems.forEach((el) => {
                if (!el.isConnected) {
                    observer?.unobserve(el);
                    revealItems.delete(el);
                }
            });
        };

        const replayAllReveals = () => {
            pruneDisconnectedReveals();
            const obs = ensureObserver();
            revealItems.forEach((el) => {
                el.classList.remove('is-visible');
                obs.unobserve(el);
            });

            requestAnimationFrame(() => {
                pruneDisconnectedReveals();
                revealItems.forEach((el) => {
                    if (isNearViewport(el)) {
                        playReveal(el);
                    } else {
                        obs.observe(el);
                    }
                });
            });
        };

        const pickEnterTarget = (): HTMLElement | null => {
            const candidates = Array.from(
                document.querySelectorAll<HTMLElement>(contentSelector),
            );
            const directContent = candidates.find((el) => !isMotionIgnored(el));
            if (!directContent) return null;

            if (directContent.matches('[data-slot="sidebar-inset"]')) {
                const inner = Array.from(
                    directContent.querySelectorAll<HTMLElement>(
                        '[data-motion-content], main',
                    ),
                ).find((el) => !isMotionIgnored(el));

                // Jangan pernah menganimasikan sidebar-inset langsung kalau ada header di dalamnya
                const hasHeaderInside = Boolean(
                    directContent.querySelector('header, [data-no-motion]'),
                );
                if (inner) return inner;
                return hasHeaderInside ? null : directContent;
            }

            return directContent;
        };

        const clearEnterTarget = () => {
            if (lastEnterTarget) {
                lastEnterTarget.classList.remove('ss-page-enter');
                lastEnterTarget = null;
            }
        };

        const triggerPageEnter = () => {
            requestAnimationFrame(() => {
                clearEnterTarget();
                const target = pickEnterTarget();
                if (target) {
                    lastEnterTarget = target;
                    target.classList.remove('ss-page-enter');
                    void target.offsetWidth;
                    target.classList.add('ss-page-enter');
                }
                replayAllReveals();
            });
        };

        router.on('start', (event) => {
            const url = event.detail.visit.url;
            if (url.pathname === window.location.pathname && url.hash) {
                return;
            }
            clearEnterTarget();
            barEl?.classList.add('is-active');
        });

        router.on('finish', () => {
            barEl?.classList.remove('is-active');
            triggerPageEnter();
        });

        router.on('error', () => {
            clearEnterTarget();
            barEl?.classList.remove('is-active');
        });

        router.on('invalid', () => {
            clearEnterTarget();
            barEl?.classList.remove('is-active');
        });

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', triggerPageEnter, {
                once: true,
            });
        } else {
            triggerPageEnter();
        }

        app.directive('reveal', {
            mounted(
                el: HTMLElement,
                binding: DirectiveBinding<number | undefined>,
            ) {
                if (isMotionIgnored(el)) return;

                const delayMs = binding.value ?? 0;
                el.style.setProperty('--stagger-delay', `${delayMs}ms`);
                el.classList.add('reveal-item');
                revealItems.add(el);

                const obs = ensureObserver();
                obs.observe(el);

                requestAnimationFrame(() => {
                    if (!el.isConnected) return;
                    if (isNearViewport(el)) {
                        window.setTimeout(() => {
                            if (!el.isConnected) return;
                            el.classList.add('is-visible');
                            obs.unobserve(el);
                        }, delayMs);
                    }
                });
            },
            unmounted(el: HTMLElement) {
                observer?.unobserve(el);
                revealItems.delete(el);
            },
        });
    },
};