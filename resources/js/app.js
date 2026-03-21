import './bootstrap';
import { gsap } from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';

gsap.registerPlugin(ScrollTrigger);

window.gsap = gsap;

document.addEventListener('livewire:navigated', () => {
    gsap.from('.glass', {
        opacity: 0,
        y: 20,
        duration: 0.8,
        ease: 'power4.out',
        stagger: 0.1
    });
});
