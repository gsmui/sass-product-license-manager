import './bootstrap';
import { gsap } from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import ApexCharts from 'apexcharts';

gsap.registerPlugin(ScrollTrigger);

window.ApexCharts = ApexCharts;

const initAnimations = () => {
    // Reveal Glass cards - use fromTo to ensure visibility
    gsap.fromTo('.glass',
        { opacity: 0, y: 30 },
        { opacity: 1, y: 0, duration: 0.8, ease: 'power2.out', stagger: 0.05 }
    );

    // Scroll reveal elements
    gsap.utils.toArray('.scroll-reveal').forEach((el) => {
        gsap.fromTo(el,
            { opacity: 0, y: 30 },
            {
                scrollTrigger: {
                    trigger: el,
                    start: "top bottom-=50",
                },
                opacity: 1,
                y: 0,
                duration: 0.8,
                ease: "power2.out"
            }
        );
    });
};

const initCharts = () => {
    const chartEl = document.querySelector("#integrityChart");
    if (chartEl && !chartEl.hasChildNodes()) {
        const active = parseInt(chartEl.dataset.active || 0);
        const suspended = parseInt(chartEl.dataset.suspended || 0);

        const options = {
            series: [active, suspended],
            chart: {
                type: 'donut',
                height: 250,
                background: 'transparent',
                foreColor: '#9ca3af'
            },
            labels: ['Active', 'Suspended'],
            colors: ['#FF003C', '#f97316'],
            stroke: { show: false },
            legend: { position: 'bottom' },
            plotOptions: {
                pie: {
                    donut: {
                        size: '75%',
                        labels: {
                            show: true,
                            total: {
                                show: true,
                                label: 'Integrity',
                                color: '#ffffff'
                            }
                        }
                    }
                }
            }
        };

        const chart = new ApexCharts(chartEl, options);
        chart.render();
    }
};

document.addEventListener('livewire:navigated', () => {
    initAnimations();
    initCharts();
});

document.addEventListener('DOMContentLoaded', () => {
    initAnimations();
    initCharts();
});
