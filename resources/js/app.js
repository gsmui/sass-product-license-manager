import './bootstrap';
import { gsap } from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';

gsap.registerPlugin(ScrollTrigger);

window.gsap = gsap;

document.addEventListener('livewire:navigated', () => {
    // Reveal Glass cards
    gsap.from('.glass', {
        opacity: 0,
        y: 40,
        duration: 1,
        ease: 'power4.out',
        stagger: 0.1
    });

    // Animate neon borders
    gsap.from('.neon-border', {
        borderColor: 'rgba(255, 0, 60, 0)',
        boxShadow: '0 0 0px rgba(255, 0, 60, 0)',
        duration: 1.5,
        delay: 0.5,
        ease: 'power2.out'
    });

    // Parallax background effect hint
    document.addEventListener('mousemove', (e) => {
        const mouseX = e.clientX / window.innerWidth - 0.5;
        const mouseY = e.clientY / window.innerHeight - 0.5;

        gsap.to('.parallax-bg', {
            x: mouseX * 20,
            y: mouseY * 20,
            duration: 1,
            ease: 'power2.out'
        });
    });
});
