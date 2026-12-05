(() => {
    const stage = document.getElementById('loginStage');
    const card = document.getElementById('loginScreen');
    const svg = document.getElementById('portalLampSvg');
    const cord = document.getElementById('portalLampCord');
    const bead = document.getElementById('portalLampBead');
    const bulb = document.getElementById('portalBulb');
    const hint = document.getElementById('lampHint');
    const status = document.getElementById('lampStatus');
    const canvas = document.getElementById('portalDust');
    const context = canvas?.getContext('2d');

    if (!stage || !card || !svg || !cord || !bead || !bulb || !hint || !status || !canvas) return;

    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const themes = [
        { name: 'amber', color: [245, 165, 36] },
        { name: 'magenta', color: [255, 67, 143] },
        { name: 'green', color: [46, 211, 137] }
    ];
    const motes = Array.from({ length: reducedMotion ? 0 : 58 }, () => ({
        x: Math.random(),
        y: Math.random(),
        radius: .6 + Math.random() * 1.5,
        vx: (Math.random() - .3) * .00005,
        vy: -.00002 - Math.random() * .00004,
        phase: Math.random() * 6.28,
        alpha: .14 + Math.random() * .4
    }));

    let themeIndex = -1;
    let light = 0;
    let lightTarget = 0;
    let color = [...themes[0].color];
    let targetColor = [...color];
    let width = 0;
    let height = 0;
    let pixelRatio = 1;
    let cordPull = 0;
    let cordVelocity = 0;
    let drag = null;
    let animationFrame = null;
    let lastFrame = performance.now();

    const setGlow = (nextColor) => {
        stage.style.setProperty('--lamp-glow', nextColor.map(Math.round).join(', '));
    };

    const updateLampState = () => {
        const isOn = themeIndex >= 0;
        card.inert = !isOn;
        hint.textContent = !isOn ? 'Pull to turn on' : themeIndex === themes.length - 1 ? 'Pull to turn off' : 'Pull to change colour';
        bead.setAttribute('aria-label', !isOn ? 'Pull the cord to turn the lamp on' : 'Pull the cord to change the lamp light');
        status.textContent = !isOn
            ? 'Lamp off. Pull the cord to show the sign-in form.'
            : `Lamp on, ${themes[themeIndex].name} light. The sign-in form is ready.`;
    };

    const pull = () => {
        themeIndex = themeIndex === themes.length - 1 ? -1 : themeIndex + 1;
        if (themeIndex < 0) {
            lightTarget = 0;
        } else {
            targetColor = [...themes[themeIndex].color];
            lightTarget = 1;
        }
        updateLampState();
    };

    const resizeCanvas = () => {
        const stageBounds = stage.getBoundingClientRect();
        width = stageBounds.width;
        height = stageBounds.height;
        pixelRatio = Math.min(2, window.devicePixelRatio || 1);
        canvas.width = Math.round(width * pixelRatio);
        canvas.height = Math.round(height * pixelRatio);
        if (context) context.setTransform(pixelRatio, 0, 0, pixelRatio, 0, 0);

        const bulbBounds = bulb.getBoundingClientRect();
        stage.style.setProperty('--lamp-x', `${bulbBounds.left - stageBounds.left + bulbBounds.width / 2}px`);
        stage.style.setProperty('--lamp-y', `${bulbBounds.top - stageBounds.top + bulbBounds.height / 2}px`);
    };

    const svgY = (event) => {
        const point = svg.createSVGPoint();
        point.x = event.clientX;
        point.y = event.clientY;
        return point.matrixTransform(svg.getScreenCTM().inverse()).y;
    };

    const drawCord = () => {
        const anchorX = 186;
        const anchorY = 152;
        const endY = anchorY + 62 + cordPull;
        const sway = reducedMotion ? 0 : -cordVelocity * 1.4;
        cord.setAttribute('d', `M${anchorX} ${anchorY} Q${anchorX + sway} ${(anchorY + endY) / 2} ${anchorX} ${endY}`);
        bead.setAttribute('transform', `translate(0 ${cordPull})`);
    };

    const drawDust = (delta) => {
        if (!context) return;
        context.clearRect(0, 0, width, height);
        if (light < .02 || !motes.length) return;

        const rgb = color.map(Math.round).join(',');
        for (const mote of motes) {
            mote.x += mote.vx * delta;
            mote.y += mote.vy * delta;
            mote.phase += .002 * delta;
            if (mote.y < -.02) {
                mote.y = 1.02;
                mote.x = Math.random();
            }
            if (mote.x < -.02 || mote.x > 1.02) mote.x = Math.random();

            const twinkle = .55 + .45 * Math.sin(mote.phase);
            context.fillStyle = `rgba(${rgb}, ${(mote.alpha * twinkle * light).toFixed(3)})`;
            context.beginPath();
            context.arc(mote.x * width, mote.y * height, mote.radius, 0, Math.PI * 2);
            context.fill();
        }
    };

    const animate = (now) => {
        animationFrame = null;
        if (stage.style.display === 'none' || !stage.isConnected) return;

        const delta = Math.min(48, now - lastFrame);
        lastFrame = now;
        const step = delta / 16.67;
        const lightEase = reducedMotion ? 1 : Math.min(1, (lightTarget > light ? .22 : .09) * step);
        light += (lightTarget - light) * lightEase;
        if (Math.abs(lightTarget - light) < .002) light = lightTarget;

        for (let index = 0; index < 3; index += 1) {
            color[index] += (targetColor[index] - color[index]) * (reducedMotion ? 1 : Math.min(1, .1 * step));
        }
        stage.style.setProperty('--lamp-lit', light.toFixed(3));
        setGlow(color);

        if (!drag && !reducedMotion) {
            cordVelocity += -cordPull * .2 * step;
            cordVelocity *= Math.pow(.78, step);
            cordPull += cordVelocity * step;
            if (cordPull < -5) cordPull = -5;
            if (Math.abs(cordPull) < .02 && Math.abs(cordVelocity) < .02) {
                cordPull = 0;
                cordVelocity = 0;
            }
        } else if (!drag) {
            cordPull = 0;
            cordVelocity = 0;
        }

        drawCord();
        drawDust(delta);
        if (reducedMotion) return;
        animationFrame = window.requestAnimationFrame(animate);
    };

    const startAnimation = () => {
        if (animationFrame !== null) return;
        resizeCanvas();
        lastFrame = performance.now();
        animationFrame = window.requestAnimationFrame(animate);
    };

    const stopAnimation = () => {
        if (animationFrame !== null) window.cancelAnimationFrame(animationFrame);
        animationFrame = null;
    };

    const releasePull = (shouldToggle) => {
        if (!drag) return;
        const wasQuickClick = drag.distance < 4;
        const shouldPullLamp = shouldToggle && (cordPull > 22 || wasQuickClick);
        drag = null;
        cordVelocity = 0;
        if (shouldPullLamp) {
            cordPull = reducedMotion ? 0 : 18;
            pull();
        }
        if (animationFrame === null) startAnimation();
    };

    bead.addEventListener('pointerdown', (event) => {
        bead.setPointerCapture(event.pointerId);
        drag = { startY: svgY(event), distance: 0 };
        cordVelocity = 0;
    });

    bead.addEventListener('pointermove', (event) => {
        if (!drag) return;
        const distance = svgY(event) - drag.startY;
        drag.distance = Math.max(drag.distance, Math.abs(distance));
        cordPull = Math.max(0, Math.min(56, distance));
        drawCord();
    });

    bead.addEventListener('pointerup', () => releasePull(true));
    bead.addEventListener('pointercancel', () => releasePull(false));
    bead.addEventListener('keydown', (event) => {
        if (event.key !== 'Enter' && event.key !== ' ') return;
        event.preventDefault();
        cordPull = reducedMotion ? 0 : 18;
        pull();
        if (animationFrame === null) startAnimation();
    });

    window.addEventListener('resize', resizeCanvas);
    window.startPortalLoginAnimation = startAnimation;
    window.stopPortalLoginAnimation = stopAnimation;
    updateLampState();
    setGlow(color);
    drawCord();
    startAnimation();
})();
