const starPath = 'M12 2.6c.4 0 .8.2 1 .6l2.5 5c.1.3.4.5.7.5l5.5.8c.9.1 1.2 1.2.6 1.8l-4 3.9c-.2.2-.3.5-.3.8l.9 5.5c.2.9-.8 1.5-1.5 1.1l-4.9-2.6a1.1 1.1 0 0 0-1 0L6.6 22.6c-.8.4-1.7-.3-1.5-1.1l.9-5.5c.1-.3 0-.6-.3-.8l-4-3.9c-.6-.6-.3-1.7.6-1.8l5.5-.8c.3 0 .6-.2.7-.5l2.5-5c.2-.4.6-.6 1-.6Z';
export function ratingStars(value) {
        const group = document.createElement('span'); group.className = 'cp-rating-stars'; group.setAttribute('aria-label', `${value}/5 sao`);
        for (let i = 0; i < 5; i++) {
            const slot = document.createElement('span'); slot.className = 'cp-rating-star';
            slot.innerHTML = `<svg viewBox="0 0 24 24" aria-hidden="true"><path d="${starPath}"/></svg><svg viewBox="0 0 24 24" aria-hidden="true"><path d="${starPath}"/></svg>`;
            slot.lastElementChild.style.clipPath = `inset(0 ${100 - Math.max(0, Math.min(1, value - i)) * 100}% 0 0)`;
            group.append(slot);
        }
        return group;
    }
