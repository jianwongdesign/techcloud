document.querySelectorAll('.tc-brands').forEach(section => {
  const track = section.querySelector('.tc-brands-track');
  const list = track.querySelector('ul');
  const motion = window.matchMedia('(prefers-reduced-motion: no-preference)');
  let copy;

  function syncMotion() {
    if (motion.matches && !copy) {
      list.querySelectorAll('img').forEach(img => { img.loading = 'eager'; });
      copy = list.cloneNode(true);
      copy.setAttribute('aria-hidden', 'true');
      track.append(copy);
    } else if (!motion.matches && copy) {
      copy.remove();
      copy = null;
    }
    section.classList.toggle('has-marquee', motion.matches);
  }

  motion.addEventListener('change', syncMotion);
  syncMotion();
});
